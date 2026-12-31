<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('title', 120);
            // Alanlar, metinler, alıcılar: hepsi dile göre JSON.
            $table->json('fields')->nullable();
            $table->json('texts')->nullable();
            $table->text('recipients')->nullable();
        });

        Schema::create('form_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'form');
        });

        Schema::create('redirect_revisions', function (Blueprint $table) {
            createDefaultRevisionsTableFields($table, 'redirect');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('form_id')->nullable();
            $table->boolean('noindex')->default(false);
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('noindex')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('noindex'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['form_id', 'noindex']));
        Schema::dropIfExists('redirect_revisions');
        Schema::dropIfExists('form_revisions');
        Schema::dropIfExists('forms');
    }
};
