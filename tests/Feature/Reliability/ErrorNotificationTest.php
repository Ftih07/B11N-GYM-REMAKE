<?php

namespace Tests\Feature\Reliability;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PDOException;
use RuntimeException;
use Tests\TestCase;

/** REL-02: notifikasi error ke Telegram + health check /up untuk UptimeRobot. */
class ErrorNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::store('file')->flush(); // penanda "sudah dikirim" (dedupe) dari run sebelumnya
        config([
            'logging.channels.telegram.handler_with.token' => 'TOKEN-UJI',
            'logging.channels.telegram.handler_with.chatId' => '12345',
        ]);
    }

    private function queryError(): QueryException
    {
        return new QueryException('mysql', 'select * from members where phone = ?', ['081299998888'], new PDOException('gagal'));
    }

    public function test_error_dikirim_sekali_per_jam_tanpa_isi_query(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        Log::channel('telegram')->error('boom', ['exception' => $this->queryError()]);
        Log::channel('telegram')->error('boom', ['exception' => $this->queryError()]); // error sama → tidak dikirim lagi

        Http::assertSentCount(1);
        Http::assertSent(function (Request $r): bool {
            return str_contains($r->url(), 'api.telegram.org/botTOKEN-UJI/sendMessage')
                && $r['chat_id'] === '12345'
                && str_contains($r['text'], 'Query database gagal')
                && ! str_contains($r['text'], '081299998888')
                && ! str_contains($r['text'], 'select');
        });
    }

    public function test_pesan_yang_membungkus_query_juga_disensor(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        Log::channel('telegram')->error('view', ['exception' => new RuntimeException('SQLSTATE: phone = 081299998888 (View: x)', 0, $this->queryError())]);

        Http::assertSent(fn (Request $r): bool => ! str_contains($r['text'], '081299998888'));
    }

    public function test_warning_tidak_dikirim_dan_tanpa_token_diam(): void
    {
        Http::fake();
        Log::channel('telegram')->warning('2FA terkunci');
        Http::assertNothingSent();

        config(['logging.channels.telegram.handler_with.token' => null]);
        app('log')->forgetChannel('telegram');
        Log::channel('telegram')->error('x', ['exception' => new RuntimeException('tanpa token')]);
        Http::assertNothingSent();
    }

    public function test_telegram_gagal_tidak_membuat_error_baru(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        Log::channel('telegram')->error('x', ['exception' => new RuntimeException('telegram mati')]);

        $this->assertTrue(true, 'tidak ada exception yang lolos');
    }

    public function test_health_check_ikut_cek_database(): void
    {
        $this->assertTrue(Event::hasListeners(DiagnosingHealth::class));
        $this->get('/up')->assertOk();
    }

    public function test_perintah_uji_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::sequence()->push(['ok' => true])->push(['ok' => false], 401)]);
        config(['logging.channels.stack.channels' => ['daily']]);

        $this->artisan('pantau:tes-telegram')
            ->expectsOutputToContain('Terkirim')
            ->expectsOutputToContain('LOG_STACK belum memuat "telegram"')
            ->assertSuccessful();

        // Token salah → gagal, dan token tidak pernah ditampilkan
        $this->artisan('pantau:tes-telegram')->doesntExpectOutputToContain('TOKEN-UJI')->assertFailed();

        config(['logging.channels.telegram.handler_with.token' => '']);
        $this->artisan('pantau:tes-telegram')->expectsOutputToContain('belum diisi')->assertFailed();
    }
}
