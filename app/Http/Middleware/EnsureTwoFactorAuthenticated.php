<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias `two-factor` (SEC-18). Untuk akun admin/super_admin:
 * - super_admin belum memasang 2FA → halaman pemasangan;
 * - akun ber-2FA yang belum memasukkan kode di sesi ini (dan perangkatnya tidak diingat) → halaman verifikasi.
 * Akun customer dan admin yang 2FA-nya belum dipasang dilewatkan.
 */
class EnsureTwoFactorAuthenticated
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! TwoFactorService::enabled() || ! TwoFactorService::isPanelUser($user)) {
            return $next($request);
        }

        if ($this->twoFactor->needsSetup($user)) {
            return $this->redirectTo($request, 'two-factor.setup');
        }

        if ($this->twoFactor->needsChallenge($request, $user) && ! $this->twoFactor->passWithTrustedDevice($request, $user)) {
            return $this->redirectTo($request, 'two-factor.challenge');
        }

        return $next($request);
    }

    private function redirectTo(Request $request, string $route): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->header('X-Livewire')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route($route);
    }
}
