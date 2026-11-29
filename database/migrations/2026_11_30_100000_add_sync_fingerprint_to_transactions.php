<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INT-10: sidik jari rekap OCR (sha256 cabang+kasir+waktu+total+item+pengeluaran). UNIQUE, jadi kiriman ulang
 * isi yang sama tidak membuat transaksi kedua. Transaksi lama / dari form admin bernilai NULL (boleh banyak).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->char('sync_fingerprint', 64)->nullable()->unique()->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['sync_fingerprint']);
            $table->dropColumn('sync_fingerprint');
        });
    }
};
