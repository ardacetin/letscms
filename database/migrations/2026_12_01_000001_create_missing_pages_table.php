<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ziyaretçiyi tanıtan bilgi (IP, tarayıcı, sorgu) tutulmaz.
        Schema::hasTable('missing_pages') || Schema::create('missing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500)->unique();
            $table->string('referrer', 255)->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missing_pages');
    }
};
