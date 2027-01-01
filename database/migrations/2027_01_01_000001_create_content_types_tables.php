<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panelden tanımlanan içerik türleri (ör. Portfolyo).
        Schema::hasTable('types') || Schema::create('types', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('title', 120);
            // Özel alanlar, sitedeki metinler ve seçenekler; form tanımındaki gibi dile göre JSON.
            $table->json('fields')->nullable();
            $table->json('texts')->nullable();
            $table->json('options')->nullable();
            // Değişen liste adresleri; eski bağlantı güncel adrese yönlenir.
            $table->json('old_bases')->nullable();
        });

        Schema::hasTable('type_revisions') || Schema::create('type_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'type');
        });

        Schema::hasTable('entries') || Schema::create('entries', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->unsignedBigInteger('type_id');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('publish_start_date')->nullable();
            $table->boolean('noindex')->default(false);
            // Özel alanların değerleri: alan_<satır kimliği> => değer.
            $table->json('data')->nullable();
            $table->json('terms')->nullable();
            $table->index(['type_id', 'published', 'publish_start_date']);
        });

        Schema::hasTable('entry_translations') || Schema::create('entry_translations', function (Blueprint $table) {
            createDefaultTranslationsTableFields($table, 'entry');
            $table->string('title', 200)->nullable();
            $table->text('summary')->nullable();
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 320)->nullable();
        });

        Schema::hasTable('entry_slugs') || Schema::create('entry_slugs', function (Blueprint $table) {
            createDefaultSlugsTableFields($table, 'entry');
            $table->unsignedBigInteger('type_id');
            $table->index(['type_id', 'locale', 'slug']);
        });

        Schema::hasTable('entry_revisions') || Schema::create('entry_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'entry');
        });

        // Türün kategorileri.
        Schema::hasTable('terms') || Schema::create('terms', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->unsignedBigInteger('type_id')->index();
            $table->unsignedInteger('position')->default(0);
        });

        Schema::hasTable('term_translations') || Schema::create('term_translations', function (Blueprint $table) {
            createDefaultTranslationsTableFields($table, 'term');
            $table->string('title', 120)->nullable();
        });

        Schema::hasTable('term_slugs') || Schema::create('term_slugs', function (Blueprint $table) {
            createDefaultSlugsTableFields($table, 'term');
            $table->unsignedBigInteger('type_id');
            $table->index(['type_id', 'locale', 'slug']);
        });
    }

    public function down(): void
    {
        foreach (['term_slugs', 'term_translations', 'terms', 'entry_revisions', 'entry_slugs', 'entry_translations', 'entries', 'type_revisions', 'types'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
