<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('form_entries') || Schema::create('form_entries', function (Blueprint $table) {
            $table->id();
            // Form silinse de yanıt, adıyla birlikte süresi dolana kadar kalır; bu yüzden yabancı anahtar yoktur.
            $table->unsignedBigInteger('form_id')->index();
            $table->string('form_title');
            $table->string('locale', 12);
            // Yanıtlar ve dosya adları; uygulama anahtarıyla şifrelidir.
            $table->longText('payload');
            $table->unsignedBigInteger('bytes')->default(0);
            $table->boolean('mailed')->default(false);
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_entries');
    }
};
