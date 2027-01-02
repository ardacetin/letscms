<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Varsayılanı olduğu için eski sürüm de bu tabloya yazabilir.
        Schema::hasColumn('pages', 'hide_title') || Schema::table('pages', fn (Blueprint $table) => $table->boolean('hide_title')->default(false));
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('hide_title'));
    }
};
