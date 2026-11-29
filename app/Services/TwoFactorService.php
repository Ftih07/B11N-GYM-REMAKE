<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * 2FA panel admin (SEC-18): kode 6 digit dari aplikasi authenticator (TOTP).
 *
 * - super_admin: wajib; dipasang sendiri lewat /admin/2fa/pasang (dapat kode cadangan).
 * - admin: wajib setelah super_admin memasang 2FA-nya di Akun Pengguna (QR hanya tampil ke super_admin).
 * - "Ingat perangkat": cookie berisi token acak, masa berlaku diatur per akun (users.trusted_device_days).
 */
class TwoFactorService
{
    public const SESSION_KEY = 'two_factor_passed';

    private const SETUP_SESSION_KEY = 'two_factor_setup_secret';

    private const COOKIE_PREFIX = 'b1ng_2fa_';

    public function __construct(private Google2FA $google2fa) {}

    public static function enabled(): bool
    {
        return (bool) config('b1ng.two_factor.enabled');
    }

    public static function isPanelUser(?User $user): bool
    {
        return $user !== null && in_array($user->role, ['admin', 'super_admin'], true);
    }

    /** super_admin tanpa 2FA harus memasang dulu sebelum boleh memakai panel. */
    public function needsSetup(User $user): bool
    {
        return self::enabled() && $user->role === 'super_admin' && ! $user->hasTwoFactor();
    }

    public function needsChallenge(Request $request, User $user): bool
    {
        return self::enabled() && self::isPanelUser($user) && $user->hasTwoFactor() && ! $this->hasPassed($request, $user);
    }

    // ------------------------------------------------------------------
    // Pemasangan

    public function newSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('b1ng.two_factor.issuer'), $user->email, $secret);

        return (string) QrCode::format('svg')->size(200)->margin(1)->generate($url);
    }

    /** Secret sementara selama halaman pemasangan dibuka (terenkripsi di sesi). */
    public function setupSecret(Request $request): string
    {
        $stored = $request->session()->get(self::SETUP_SESSION_KEY);
        if ($stored) {
            return decrypt($stored);
        }

        $secret = $this->newSecret();
        $request->session()->put(self::SETUP_SESSION_KEY, encrypt($secret));

        return $secret;
    }

    public function forgetSetupSecret(Request $request): void
    {
        $request->session()->forget(self::SETUP_SESSION_KEY);
    }

    public function isValidCodeForSecret(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);

        return strlen($code) === 6 && $this->google2fa->verifyKey($secret, $code);
    }

    /**
     * Aktifkan 2FA. Mengembalikan kode cadangan (polos, tampil sekali) bila diminta.
     *
     * @return list<string>
     */
    public function enable(User $user, string $secret, bool $withRecoveryCodes): array
    {
        $codes = $withRecoveryCodes ? $this->makeRecoveryCodes() : [];

        DB::transaction(function () use ($user, $secret, $codes) {
            $user->trustedDevices()->delete();
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => array_map(fn ($c) => $this->hashRecoveryCode($c), $codes),
                'two_factor_confirmed_at' => now(),
                'two_factor_last_timestep' => null,
            ])->save();
        });

        return $codes;
    }

    /** Cabut 2FA: kembali login dengan password saja, semua perangkat yang diingat dilupakan. */
    public function disable(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->trustedDevices()->delete();
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_timestep' => null,
            ])->save();
        });
    }

    // ------------------------------------------------------------------
    // Verifikasi saat login

    /** Kode authenticator (tidak bisa dipakai ulang) atau kode cadangan (sekali pakai). */
    public function verify(User $user, string $input): bool
    {
        $code = preg_replace('/\D/', '', $input);

        if (strlen($code) === 6) {
            // Selalu kirim angka: dengan null library mengembalikan true (bukan nomor timestep) sehingga pencegahan pakai-ulang gagal.
            $timestep = $this->google2fa->verifyKeyNewer($user->two_factor_secret, $code, (int) $user->two_factor_last_timestep);
            if ($timestep !== false) {
                $user->forceFill(['two_factor_last_timestep' => $timestep])->save();

                return true;
            }

            return false;
        }

        return $this->useRecoveryCode($user, $input);
    }

    public function markPassed(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, $user->id);
    }

    public function hasPassed(Request $request, User $user): bool
    {
        return $request->session()->get(self::SESSION_KEY) === $user->id;
    }

    // ------------------------------------------------------------------
    // Ingat perangkat

    public function rememberDevice(Request $request, User $user): void
    {
        $token = Str::random(64);

        $user->trustedDevices()->create([
            'token_hash' => hash('sha256', $token),
            'label' => self::deviceLabel((string) $request->userAgent()),
            'renewed_at' => now(),
            'last_used_at' => now(),
        ]);

        // Cookie berumur panjang; masa berlaku sebenarnya diperiksa di server.
        Cookie::queue(self::COOKIE_PREFIX.$user->id, $token, 60 * 24 * 400, null, null, null, true, false, 'lax');
    }

    /** True bila browser ini perangkat yang diingat dan masih berlaku. */
    public function passWithTrustedDevice(Request $request, User $user): bool
    {
        $token = $request->cookie(self::COOKIE_PREFIX.$user->id);
        if (! is_string($token) || $token === '') {
            return false;
        }

        $device = $user->trustedDevices()->where('token_hash', hash('sha256', $token))->first();
        if (! $device || ! $device->isActive()) {
            return false;
        }

        $device->forceFill(['last_used_at' => now()])->save();
        $this->markPassed($request, $user);

        return true;
    }

    public static function deviceLabel(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser lain',
        };
        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'OS lain',
        };

        return "{$browser} – {$os}";
    }

    // ------------------------------------------------------------------
    // Kode cadangan

    /** @return list<string> */
    private function makeRecoveryCodes(): array
    {
        return array_map(
            fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)),
            range(1, (int) config('b1ng.two_factor.recovery_codes', 8))
        );
    }

    private function hashRecoveryCode(string $code): string
    {
        return hash('sha256', Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code)));
    }

    private function useRecoveryCode(User $user, string $input): bool
    {
        $hash = $this->hashRecoveryCode($input);
        $codes = $user->two_factor_recovery_codes ?? [];
        $index = array_search($hash, $codes, true);

        if ($index === false || strlen(preg_replace('/[^A-Za-z0-9]/', '', $input)) < 10) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }
}
