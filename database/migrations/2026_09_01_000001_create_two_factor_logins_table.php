<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('two_factor_logins') || Schema::create('two_factor_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            // Şifreli anahtar ve özetlenmiş yedek kodlar.
            $table->text('secret');
            $table->text('recovery_codes')->nullable();
            // Aynı kod ikinci kez kullanılamasın diye son kabul edilen zaman adımı.
            $table->unsignedBigInteger('last_step')->default(0);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('two_factor_logins');
    }
};
