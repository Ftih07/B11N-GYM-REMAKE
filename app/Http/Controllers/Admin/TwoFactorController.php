<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** Halaman verifikasi & pemasangan 2FA panel admin (SEC-18). Rute: /admin/2fa/* (middleware `admin`). */
class TwoFactorController extends Controller
{
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

    public function __construct(private TwoFactorService $twoFactor) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($this->twoFactor->needsSetup($user)) {
            return redirect()->route('two-factor.setup');
        }
        if (! $this->twoFactor->needsChallenge($request, $user)) {
            return redirect()->intended($this->panelUrl());
        }

        return view('admin.two-factor.challenge', [
            'user' => $user,
            'hasRecoveryCodes' => ! empty($user->two_factor_recovery_codes),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Masukkan kode dari aplikasi authenticator.']);

        if (! $this->twoFactor->needsChallenge($request, $user)) {
            return redirect()->intended($this->panelUrl());
        }

        $key = 'two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS_PER_MINUTE)) {
            Log::warning('2FA: terlalu banyak kode salah', ['user_id' => $user->id, 'ip' => $request->ip()]);

            return back()->withErrors(['code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }

        if (! $this->twoFactor->verify($user, (string) $request->input('code'))) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['code' => 'Kode salah atau sudah dipakai. Tunggu kode berikutnya di aplikasi lalu coba lagi.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $this->twoFactor->markPassed($request, $user);

        if ($request->boolean('remember_device')) {
            $this->twoFactor->rememberDevice($request, $user);
        }

        return redirect()->intended($this->panelUrl());
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $this->twoFactor->needsSetup($user)) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $this->twoFactor->setupSecret($request);

        return view('admin.two-factor.setup', [
            'user' => $user,
            'qr' => $this->twoFactor->qrSvg($user, $secret),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Masukkan kode 6 digit dari aplikasi authenticator.']);

        if (! $this->twoFactor->needsSetup($user)) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $this->twoFactor->setupSecret($request);
        if (! $this->twoFactor->isValidCodeForSecret($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Kode tidak cocok. Pastikan jam HP benar lalu masukkan kode yang sedang tampil.']);
        }

        $codes = $this->twoFactor->enable($user, $secret, withRecoveryCodes: true);
        $this->twoFactor->forgetSetupSecret($request);
        $request->session()->regenerate();
        $this->twoFactor->markPassed($request, $user);

        if ($request->boolean('remember_device')) {
            $this->twoFactor->rememberDevice($request, $user);
        }

        return redirect()->route('two-factor.recovery-codes')->with('two_factor_recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('two_factor_recovery_codes');

        if (! $codes) {
            return redirect()->intended($this->panelUrl());
        }

        return view('admin.two-factor.recovery-codes', ['codes' => $codes]);
    }

    private function panelUrl(): string
    {
        return Filament::getPanel('admin')->getUrl();
    }
}
