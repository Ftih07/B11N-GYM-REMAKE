<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INT-12: samakan hasil migration dengan skema produksi. Setiap langkah dicek dulu, jadi di DB yang
 * sudah cocok (produksi) migration ini hanya menghapus default tanggal beku measured_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Kolom wajib dari migration awal yang di produksi sudah tidak ada (form kategori hanya mengisi nama/judul).
        $this->dropColumnWithForeignKey('category_products', 'stores_id');
        $this->dropColumnWithForeignKey('category_trainings', 'gymkos_id');

        // URL avatar Google/Facebook bisa lebih dari 255 karakter; produksi sudah TEXT.
        if (Schema::getColumnType('users', 'profile_picture') !== 'text') {
            Schema::table('users', function (Blueprint $table) {
                $table->text('profile_picture')->nullable()->change();
            });
        }

        // default(now()) di migration lama membeku jadi tanggal saat migrate (2026-01-29); kode selalu mengisi sendiri.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE member_measurements ALTER COLUMN measured_at DROP DEFAULT');
        }
    }

    /** Penyelarasan satu arah: kolom yang dihapus memang tidak dipakai kode. */
    public function down(): void {}

    private function dropColumnWithForeignKey(string $table, string $column): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        $hasForeignKey = collect(Schema::getForeignKeys($table))
            ->contains(fn (array $fk) => $fk['columns'] === [$column]);

        Schema::table($table, function (Blueprint $blueprint) use ($column, $hasForeignKey) {
            if ($hasForeignKey) {
                $blueprint->dropForeign([$column]);
            }
            $blueprint->dropColumn($column);
        });
    }
};
