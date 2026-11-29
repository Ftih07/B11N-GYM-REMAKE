<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INT-13 + SEC-03 (fase 12b): hapus = masuk "tempat sampah" (bisa dipulihkan), bukan hapus permanen.
 * - products: produk yang pernah terjual bisa dihapus tanpa error FK.
 * - members: riwayat absensi/progres tidak ikut terhapus.
 * - transactions & finances: data uang tidak hilang tanpa jejak (deleted_by = siapa yang menghapus).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'members', 'transactions', 'finances'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }

        foreach (['transactions', 'finances'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'finances'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('deleted_by'));
        }

        foreach (['products', 'members', 'transactions', 'finances'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
