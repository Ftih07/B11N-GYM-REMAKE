<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan migrate --seed` mengisi database KOSONG dengan data demo (lihat DemoSeeder).
     * Produksi dan database yang sudah berisi data ditolak oleh DemoSeeder.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
