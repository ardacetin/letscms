<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('wordpress_imports') || Schema::create('wordpress_imports', function (Blueprint $table) {
            $table->id();
            $table->string('site', 190);
            $table->string('status', 20)->index();
            $table->string('phase', 20)->nullable();
            // Aşamada en son ele alınan kayıt; yarıda kalan aktarım buradan sürer.
            $table->unsignedBigInteger('position')->default(0);
            $table->json('files');
            $table->json('info')->nullable();
            $table->json('options')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::hasTable('wordpress_records') || Schema::create('wordpress_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('import_id')->index();
            $table->string('site', 190);
            // Eski sitedeki numara ("wp:12") veya metinde geçen dosyanın özeti ("url:…"). Aynı kayıt ikinci kez aktarılmaz.
            $table->string('source', 60);
            $table->string('type', 60);
            $table->string('title', 255)->default('');
            $table->text('link')->nullable();
            $table->char('address', 40)->nullable();
            $table->string('locale', 12)->nullable();
            $table->string('translations', 100)->nullable();
            $table->string('status', 20);
            $table->string('target_type', 20)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('note')->nullable();
            // Eski içeriğin kendisi; aktarım bitince boşaltılır.
            $table->longText('data')->nullable();
            $table->unique(['site', 'source']);
            $table->index(['site', 'address']);
            $table->index(['import_id', 'status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wordpress_records');
        Schema::dropIfExists('wordpress_imports');
    }
};
