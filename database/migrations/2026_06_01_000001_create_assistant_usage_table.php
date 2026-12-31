<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('assistant_usage') || Schema::create('assistant_usage', function (Blueprint $table) {
            // "2026-06" biçiminde, sitenin saat dilimine göre.
            $table->char('month', 7)->primary();
            $table->unsignedInteger('requests')->default(0);
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_usage');
    }
};
