<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('webhook_deliveries') || Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            // Alıcının tekrar gelen bildirimi ayırt ettiği kimlik; yeniden denemede değişmez.
            $table->uuid('message_id');
            $table->unsignedTinyInteger('slot');
            $table->string('event', 40);
            $table->string('host');
            $table->json('payload');
            $table->string('status', 12)->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
