<?php

namespace Tests\Feature\Security;

use App\Filament\Resources\TrustedDeviceResource;
use App\Filament\Resources\TrustedDeviceResource\Pages\ListTrustedDevices;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Fase 10 — SEC-18: 2FA panel admin. */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['b1ng.two_factor.enabled' => true]);
    }

    private function otp(string $secret, int $offsetSteps = 0): string
    {
        $g = new Google2FA;

        return $g->oathTotp($secret, $g->getTimestamp() + $offsetSteps);
    }

    private function userWith2fa(string $role = 'super_admin', array $codes = []): User
    {
        $user = User::factory()->create(['role' => $role]);
        app(TwoFactorService::class)->enable($user, (new Google2FA)->generateSecretKey(32), withRecoveryCodes: false);
        if ($codes) {
            $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', str_replace('-', '', $c)), $codes)])->save();
        }

        return $user->refresh();
    }

    private function passedSession(User $user): array
    {
        return [TwoFactorService::SESSION_KEY => $user->id];
    }

    public function test_super_admin_tanpa_2fa_wajib_memasang_dan_mendapat_kode_cadangan(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($user);

        $this->get('/admin')->assertRedirect(route('two-factor.setup'));
        $this->get(route('two-factor.challenge'))->assertRedirect(route('two-factor.setup'));

        $this->get(route('two-factor.setup'))->assertOk()->assertSee('<svg', false)->assertSee('Aktifkan 2FA');
        $secret = decrypt(session('two_factor_setup_secret'));

        $this->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasTwoFactor());

        $this->post(route('two-factor.confirm'), ['code' => $this->otp($secret)])
            ->assertRedirect(route('two-factor.recovery-codes'));

        $user->refresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertCount(8, $user->two_factor_recovery_codes);
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'), 'secret harus terenkripsi di DB');

        $page = $this->get(route('two-factor.recovery-codes'))->assertOk()->getContent();
        $this->assertSame(8, preg_match_all('/[A-Z0-9]{5}-[A-Z0-9]{5}/', $page));

        $this->get('/admin')->assertOk();
    }

    public function test_akun_ber_2fa_harus_memasukkan_kode_dan_kode_tidak_bisa_dipakai_ulang(): void
    {
        $user = $this->userWith2fa();
        $this->actingAs($user);

        $this->get('/admin/members')->assertRedirect(route('two-factor.challenge'));
        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('Verifikasi');

        $this->post(route('two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');

        $code = $this->otp($user->two_factor_secret);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(url('/admin/members'));
        $this->get('/admin')->assertOk();

        // Sesi baru (mis. login ulang): kode yang sama ditolak.
        session()->flush();
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_kode_cadangan_hanya_bisa_dipakai_sekali(): void
    {
        $user = $this->userWith2fa('super_admin', ['ABCDE-12345', 'FGHIJ-67890']);
        $this->actingAs($user);

        $this->post(route('two-factor.verify'), ['code' => 'abcde-12345'])->assertRedirect(url('/admin'));
        $this->assertCount(1, $user->refresh()->two_factor_recovery_codes);

        session()->flush();
        $this->post(route('two-factor.verify'), ['code' => 'ABCDE-12345'])->assertSessionHasErrors('code');
    }

    public function test_percobaan_kode_dibatasi(): void
    {
        $this->actingAs($this->userWith2fa());

        foreach (range(1, 5) as $i) {
            $this->post(route('two-factor.verify'), ['code' => '000000']);
        }

        $this->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.']);
    }

    public function test_ingat_perangkat_mengikuti_masa_per_akun_dan_bisa_diperpanjang_atau_dilupakan(): void
    {
        $admin = $this->userWith2fa('admin');
        $this->actingAs($admin);

        $response = $this->post(route('two-factor.verify'), ['code' => $this->otp($admin->two_factor_secret), 'remember_device' => '1']);
        $token = $response->getCookie('b1ng_2fa_'.$admin->id)->getValue();
        $device = TrustedDevice::sole();
        $this->assertSame(hash('sha256', $token), $device->token_hash);

        $freshVisit = function () use ($token, $admin) {
            session()->flush();

            return $this->withCookie('b1ng_2fa_'.$admin->id, $token)->get('/admin');
        };

        $freshVisit()->assertOk(); // perangkat diingat → tanpa kode

        $this->travel(31)->days();
        $freshVisit()->assertRedirect(route('two-factor.challenge')); // default 30 hari habis

        $admin->update(['trusted_device_days' => 90]); // super admin mengubah masa → langsung berlaku
        $freshVisit()->assertOk();

        $this->travel(60)->days();
        $freshVisit()->assertRedirect(route('two-factor.challenge'));

        $device->update(['renewed_at' => now()]); // "Perpanjang" dari panel
        $freshVisit()->assertOk();

        $device->delete(); // "Lupakan"
        $freshVisit()->assertRedirect(route('two-factor.challenge'));
    }

    public function test_cookie_perangkat_akun_lain_tidak_berlaku(): void
    {
        $a = $this->userWith2fa('admin');
        $b = $this->userWith2fa('admin');
        $this->actingAs($a);
        $token = $this->post(route('two-factor.verify'), ['code' => $this->otp($a->two_factor_secret), 'remember_device' => '1'])
            ->getCookie('b1ng_2fa_'.$a->id)->getValue();

        session()->flush();
        $this->actingAs($b)->withCookie('b1ng_2fa_'.$b->id, $token)->get('/admin')->assertRedirect(route('two-factor.challenge'));
    }

    public function test_admin_tanpa_2fa_tetap_login_biasa_dan_tidak_bisa_memasang_sendiri(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->get('/admin')->assertOk();
        $this->get(route('two-factor.setup'))->assertRedirect(route('two-factor.challenge'));
        $this->get(route('two-factor.challenge'))->assertRedirect(url('/admin'));
    }

    public function test_super_admin_memasang_dan_mereset_2fa_admin_dari_akun_pengguna(): void
    {
        $owner = $this->userWith2fa();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($owner)->withSession($this->passedSession($owner));

        $page = Livewire::test(ListUsers::class)->mountTableAction('installTwoFactor', $admin);
        $secret = $page->get('mountedTableActionsData.0.secret');
        $this->assertNotEmpty($secret);

        $page->setTableActionData(['code' => '000000'])->callMountedTableAction()->assertHasTableActionErrors(['code']);
        $page->setTableActionData(['code' => $this->otp($secret)])->callMountedTableAction()->assertHasNoTableActionErrors();

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactor());
        $this->assertSame($secret, $admin->two_factor_secret);
        $this->assertEmpty($admin->two_factor_recovery_codes, 'admin tidak diberi kode cadangan; super admin yang me-reset');

        // Login berikutnya admin diminta kode
        $this->actingAs($admin);
        session()->flush();
        $this->get('/admin')->assertRedirect(route('two-factor.challenge'));

        // Reset dari Akun Pengguna
        TrustedDevice::create(['user_id' => $admin->id, 'token_hash' => str_repeat('a', 64), 'label' => 'Chrome – Windows', 'renewed_at' => now()]);
        $this->actingAs($owner)->withSession($this->passedSession($owner));
        Livewire::test(ListUsers::class)->callTableAction('resetTwoFactor', $admin)->assertHasNoTableActionErrors();

        $this->assertFalse($admin->refresh()->hasTwoFactor());
        $this->assertSame(0, $admin->trustedDevices()->count());
    }

    public function test_perangkat_diingat_hanya_untuk_super_admin_dan_bisa_diperpanjang(): void
    {
        $owner = $this->userWith2fa();
        $admin = $this->userWith2fa('admin');
        $device = TrustedDevice::create(['user_id' => $admin->id, 'token_hash' => str_repeat('b', 64), 'label' => 'Chrome – Windows', 'renewed_at' => now()->subDays(20)]);

        $this->actingAs($admin)->withSession($this->passedSession($admin))
            ->get(TrustedDeviceResource::getUrl('index'))->assertForbidden();

        $this->actingAs($owner)->withSession($this->passedSession($owner));
        $this->get(TrustedDeviceResource::getUrl('index'))->assertOk()->assertSee('Chrome – Windows');

        Livewire::test(ListTrustedDevices::class)->callTableAction('renew', $device);
        $this->assertTrue($device->refresh()->renewed_at->isToday());
        $this->assertSame(now()->addDays(30)->toDateString(), $device->expires_at->toDateString());
    }

    public function test_halaman_cetak_dan_berkas_privat_ikut_wajib_2fa(): void
    {
        $this->actingAs($this->userWith2fa());

        $this->get('/print/transaction/TRX-TIDAK-ADA')->assertRedirect(route('two-factor.challenge'));
    }

    public function test_perintah_darurat_mencabut_2fa(): void
    {
        $user = $this->userWith2fa();

        $this->artisan('admin:reset-2fa', ['email' => $user->email])
            ->expectsConfirmation("Cabut 2FA {$user->name} ({$user->email}) dan lupakan semua perangkatnya?", 'yes')
            ->assertSuccessful();

        $this->assertFalse($user->refresh()->hasTwoFactor());
        $this->artisan('admin:reset-2fa', ['email' => 'tidak-ada@example.test'])->assertFailed();
    }

    public function test_perintah_darurat_reset_password(): void
    {
        $user = $this->userWith2fa('admin');
        $oldRemember = $user->remember_token;

        $this->artisan('admin:reset-password', ['email' => $user->email])
            ->expectsQuestion('Password baru (min. 8 karakter, tidak tampil saat diketik)', 'Baru-12345')
            ->expectsQuestion('Ulangi password baru', 'Baru-12345')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue(Hash::check('Baru-12345', $user->password));
        $this->assertNotSame($oldRemember, $user->remember_token);
        $this->assertTrue($user->hasTwoFactor(), '2FA tidak ikut berubah');

        $this->artisan('admin:reset-password', ['email' => $user->email])
            ->expectsQuestion('Password baru (min. 8 karakter, tidak tampil saat diketik)', 'Baru-12345')
            ->expectsQuestion('Ulangi password baru', 'beda-12345')
            ->assertFailed();

        $this->artisan('admin:reset-password', ['email' => $user->email, '--generate' => true])
            ->expectsOutputToContain('Password baru:')
            ->assertSuccessful();
        $this->assertFalse(Hash::check('Baru-12345', $user->refresh()->password));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->artisan('admin:reset-password', ['email' => $customer->email])->assertFailed();
    }

    public function test_sakelar_darurat_mematikan_2fa(): void
    {
        config(['b1ng.two_factor.enabled' => false]);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/admin')->assertOk();
    }
}
