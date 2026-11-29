<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Jalan darurat bila password akun panel admin lupa (aplikasi tidak mengirim email reset).
 * Jalankan dari terminal cPanel. Semua sesi & "ingat saya" akun itu ikut diputus; 2FA tidak berubah.
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password {email : Email akun admin/super admin}
                            {--generate : Buat password acak (ditampilkan sekali) alih-alih mengetik sendiri}';

    protected $description = 'Ganti password satu akun panel admin dari terminal (darurat: lupa password)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->whereIn('role', ['admin', 'super_admin'])->first();

        if (! $user) {
            $this->error('Akun admin/super admin dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        if ($this->option('generate')) {
            $password = Str::password(16, symbols: false);
        } else {
            $password = (string) $this->secret('Password baru (min. 8 karakter, tidak tampil saat diketik)');
            if (mb_strlen($password) < 8) {
                $this->error('Password minimal 8 karakter.');

                return self::FAILURE;
            }
            if ($password !== (string) $this->secret('Ulangi password baru')) {
                $this->error('Password tidak sama.');

                return self::FAILURE;
            }
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60), // cookie "ingat saya" lama tidak berlaku
        ])->save();
        $sessions = DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->info("Password {$user->email} diganti; {$sessions} sesi aktif diputus. 2FA akun ini tidak berubah.");
        if ($this->option('generate')) {
            $this->line("Password baru: {$password}");
            $this->warn('Catat sekarang, password ini tidak ditampilkan lagi. Ganti lewat Akun Pengguna setelah login.');
        }

        return self::SUCCESS;
    }
}
