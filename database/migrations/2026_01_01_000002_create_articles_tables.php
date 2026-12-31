<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('articles') || Schema::create('articles', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('type', 20)->default('news');
            // Yayın tarihi. İleri tarihli kayıt o ana kadar sitede görünmez.
            $table->timestamp('publish_start_date')->nullable();
            $table->index(['published', 'publish_start_date']);
        });

        Schema::hasTable('article_translations') || Schema::create('article_translations', function (Blueprint $table) {
            createDefaultTranslationsTableFields($table, 'article');
            $table->string('title', 200)->nullable();
            $table->text('summary')->nullable();
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 320)->nullable();
        });

        Schema::hasTable('article_slugs') || Schema::create('article_slugs', function (Blueprint $table) {
            createDefaultSlugsTableFields($table, 'article');
            $table->index(['slug', 'locale']);
        });

        Schema::hasTable('article_revisions') || Schema::create('article_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'article');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_revisions');
        Schema::dropIfExists('article_slugs');
        Schema::dropIfExists('article_translations');
        Schema::dropIfExists('articles');
    }
};
