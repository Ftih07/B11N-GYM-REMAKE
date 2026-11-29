<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** SEC-07 + INT-10: endpoint rekap OCR. */
class OcrSyncApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/sync/daily-recap';

    public function test_ditolak_bila_secret_server_kosong(): void
    {
        config(['services.ocr.secret' => null]);

        // Header kosong vs secret kosong tidak boleh dianggap cocok.
        $this->postJson(self::URL, [], ['X-API-KEY' => ''])->assertUnauthorized();
    }

    public function test_ditolak_bila_kunci_salah(): void
    {
        config(['services.ocr.secret' => 'rahasia-ocr']);

        $this->postJson(self::URL, [], ['X-API-KEY' => 'salah'])->assertUnauthorized();
    }

    public function test_validasi_menolak_status_dan_relasi_tidak_valid(): void
    {
        config(['services.ocr.secret' => 'rahasia-ocr']);

        $this->postJson(self::URL, [
            'trainer_id' => 999,
            'gymkos_id' => 999,
            'customer_name' => 'Rekap',
            'payment_method' => 'cash',
            'status' => 'lunas-kok',
            'total_amount' => 1000,
            'created_at' => 'bukan-tanggal',
            'items' => [['product_id' => 'x', 'product_name' => 'x', 'quantity' => 1, 'price' => 1, 'subtotal' => 1]],
            'expense' => ['amount' => 5000],
        ], ['X-API-KEY' => 'rahasia-ocr'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'validation_error')
            ->assertJsonStructure(['errors' => [
                'trainer_id', 'gymkos_id', 'status', 'created_at', 'items.0.product_id', 'expense.description',
            ]]);
    }

    /** @return array{0: array, 1: string} payload rekap + product id */
    private function recap(): array
    {
        config(['services.ocr.secret' => 'rahasia-ocr']);
        DB::table('gymkos')->insert(['id' => 2, 'name' => 'K1NG Gym', 'created_at' => now(), 'updated_at' => now()]);
        $trainer = DB::table('trainers')->insertGetId(['name' => 'Kasir', 'description' => '-', 'urls' => '[]', 'image' => 'x.jpg', 'gymkos_id' => 2, 'created_at' => now(), 'updated_at' => now()]);
        $store = DB::table('stores')->insertGetId(['title' => 'Toko', 'description' => '-', 'created_at' => now(), 'updated_at' => now()]);
        $product = (string) Str::uuid();
        DB::table('products')->insert(['id' => $product, 'name' => 'Air Mineral', 'description' => '-', 'price' => 5000, 'status' => 'ready', 'stores_id' => $store, 'created_at' => now(), 'updated_at' => now()]);

        return [[
            'trainer_id' => $trainer, 'gymkos_id' => 2, 'customer_name' => 'Rekap', 'payment_method' => 'cash',
            'status' => 'paid', 'total_amount' => 10000, 'created_at' => '2026-11-29 10:09:05',
            'items' => [['product_id' => $product, 'product_name' => 'Air Mineral', 'quantity' => 2, 'price' => 5000, 'subtotal' => 10000]],
            'expense' => ['amount' => 2000, 'description' => 'Es batu'],
        ], $product];
    }

    public function test_kiriman_ulang_tidak_membuat_transaksi_dan_finance_ganda(): void
    {
        [$payload] = $this->recap();
        $headers = ['X-API-KEY' => 'rahasia-ocr'];

        $first = $this->postJson(self::URL, $payload, $headers)->assertCreated()->json('code');

        // Dikirim ulang (angka sebagai string, urutan sama) → tetap sukses, tidak disimpan lagi.
        $again = $payload;
        $again['total_amount'] = '10000.00';
        $this->postJson(self::URL, $again, $headers)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('code', $first);

        $this->assertSame(1, DB::table('transactions')->count());
        $this->assertSame(1, DB::table('transaction_items')->count());
        $this->assertSame(1, DB::table('finances')->where('type', 'income')->count());
        $this->assertSame(1, DB::table('finances')->where('type', 'expense')->count());
    }

    public function test_rekap_berbeda_tetap_tersimpan(): void
    {
        [$payload, $product] = $this->recap();
        $headers = ['X-API-KEY' => 'rahasia-ocr'];

        $this->postJson(self::URL, $payload, $headers)->assertCreated();

        $otherTime = array_merge($payload, ['created_at' => '2026-11-29 10:09:06']);
        $this->postJson(self::URL, $otherTime, $headers)->assertCreated();

        $otherItems = array_merge($payload, ['items' => [['product_id' => $product, 'product_name' => 'Air Mineral', 'quantity' => 1, 'price' => 5000, 'subtotal' => 5000]], 'total_amount' => 5000]);
        $this->postJson(self::URL, $otherItems, $headers)->assertCreated();

        $this->assertSame(3, DB::table('transactions')->count());
    }
}
