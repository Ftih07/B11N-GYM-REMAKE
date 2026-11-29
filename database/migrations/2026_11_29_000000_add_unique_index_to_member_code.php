<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INT-05: ID member wajib unik. Migration menolak berjalan (tanpa mengubah apa pun) bila masih ada
 * kode dobel, supaya duplikat dibereskan manual dulu. Kode kosong ('') dijadikan NULL (NULL boleh banyak).
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('members')
            ->whereNotNull('member_code')->where('member_code', '!=', '')
            ->groupBy('member_code')->havingRaw('COUNT(*) > 1')
            ->pluck('member_code');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Index unik member_code dibatalkan: ada '.$duplicates->count().' ID member dobel ('
                .$duplicates->take(30)->implode(', ').'). Ubah ID salah satu member lalu jalankan migrate lagi.'
            );
        }

        DB::table('members')->where('member_code', '')->update(['member_code' => null]);

        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['member_code']);
            $table->unique('member_code');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['member_code']);
            $table->index('member_code');
        });
    }
};
