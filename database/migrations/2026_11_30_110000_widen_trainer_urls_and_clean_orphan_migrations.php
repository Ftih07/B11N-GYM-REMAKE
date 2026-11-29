<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INT-11: trainers.urls berisi JSON (WhatsApp/Instagram/Facebook) — varchar(255) bisa terpotong/error, jadi TEXT.
 * INT-16: hapus 2 catatan di tabel migrations yang file-nya sudah tidak ada (create_logos_table, create_events_table).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->text('urls')->change();
        });

        DB::table('migrations')->whereIn('migration', [
            '2024_12_16_135603_create_logos_table',
            '2025_04_08_231756_create_events_table',
        ])->delete();
    }

    public function down(): void
    {
        // Tidak dikembalikan ke varchar(255): data URL panjang bisa terpotong. Catatan migration yatim tidak dipulihkan.
    }
};
