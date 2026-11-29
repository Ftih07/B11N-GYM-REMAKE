<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

/** Jalan darurat bila HP & kode cadangan Super Admin hilang (SEC-18). Jalankan dari terminal cPanel. */
class ResetAdminTwoFactor extends Command
{
    protected $signature = 'admin:reset-2fa {email : Email akun admin/super admin}';

    protected $description = 'Cabut 2FA satu akun panel admin (super admin akan diminta memasang ulang saat login)';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::where('email', $this->argument('email'))->whereIn('role', ['admin', 'super_admin'])->first();

        if (! $user) {
            $this->error('Akun admin/super admin dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $user->hasTwoFactor()) {
            $this->info("2FA {$user->email} memang belum aktif.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Cabut 2FA {$user->name} ({$user->email}) dan lupakan semua perangkatnya?")) {
            return self::FAILURE;
        }

        $twoFactor->disable($user);
        $this->info('2FA dicabut. Hapus entri lama akun ini dari aplikasi authenticator.');

        return self::SUCCESS;
    }
}
