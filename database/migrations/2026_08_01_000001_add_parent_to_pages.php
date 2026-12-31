<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Boş bırakılabilen tek alan; önceki sürüm alt sayfayı ana düzeyde göstererek çalışır. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasColumn('pages', 'parent_id') || Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('parent_id'));
    }
};
