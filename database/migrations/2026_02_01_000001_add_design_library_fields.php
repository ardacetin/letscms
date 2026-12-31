<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Yalnızca boş bırakılabilen alanlar ekler; önceki sürüm aynı veritabanıyla çalışır. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasColumn('articles', 'category') || Schema::table('articles', function (Blueprint $table) {
            $table->string('category', 60)->nullable()->index();
            $table->string('author_name', 120)->nullable();
        });

        Schema::hasColumn('article_translations', 'author_title') || Schema::table('article_translations', function (Blueprint $table) {
            $table->string('author_title', 120)->nullable();
        });

        Schema::hasColumn('pages', 'card_design') || Schema::table('pages', function (Blueprint $table) {
            $table->string('card_design', 60)->nullable();
        });

        Schema::hasColumn('site_settings', 'map_url') || Schema::table('site_settings', function (Blueprint $table) {
            $table->string('map_url', 500)->nullable();
            $table->json('texts')->nullable();
        });

        DB::table('menus')->insertOrIgnore([
            'key' => 'utility',
            'title' => 'Yardımcı menü',
            'published' => true,
            'items' => '[]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('key', 'utility')->delete();
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn(['map_url', 'texts']));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('card_design'));
        Schema::table('article_translations', fn (Blueprint $table) => $table->dropColumn('author_title'));
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn(['category', 'author_name']));
    }
};
