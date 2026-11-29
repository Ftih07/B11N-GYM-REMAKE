<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SEC-18: 2FA panel admin (TOTP) + perangkat yang diingat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');            // terenkripsi (APP_KEY)
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret'); // sha256, sekali pakai
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->unsignedBigInteger('two_factor_last_timestep')->nullable()->after('two_factor_confirmed_at'); // cegah kode dipakai ulang
            $table->unsignedSmallInteger('trusted_device_days')->default(30)->after('two_factor_last_timestep');
        });

        Schema::create('trusted_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('label', 100);
            $table->timestamp('renewed_at'); // awal masa berlaku; berlaku s.d. renewed_at + users.trusted_device_days
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_timestep', 'trusted_device_days']);
        });
    }
};
