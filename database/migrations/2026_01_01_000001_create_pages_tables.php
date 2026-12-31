<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('pages') || Schema::create('pages', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('template', 20)->default('standard')->index();
        });

        Schema::hasTable('page_translations') || Schema::create('page_translations', function (Blueprint $table) {
            createDefaultTranslationsTableFields($table, 'page');
            $table->string('title', 200)->nullable();
            $table->text('summary')->nullable();
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 320)->nullable();
        });

        Schema::hasTable('page_slugs') || Schema::create('page_slugs', function (Blueprint $table) {
            createDefaultSlugsTableFields($table, 'page');
            $table->index(['slug', 'locale']);
        });

        Schema::hasTable('page_revisions') || Schema::create('page_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'page');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_revisions');
        Schema::dropIfExists('page_slugs');
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('pages');
    }
};
