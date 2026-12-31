<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Site içi aramanın okuduğu sade metinler. İçerikten yeniden üretilebilir; silinmesi veri kaybettirmez. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('search_texts') || Schema::create('search_texts', function (Blueprint $table) {
            $table->id();
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->string('locale', 7);
            // Küçük harfe çevrilmiş ve işaretlerinden arındırılmış metin; karşılaştırma harfi harfinedir.
            $table->text('title')->collation('utf8mb4_bin');
            $table->mediumText('body')->collation('utf8mb4_bin');
            $table->timestamp('item_updated_at')->nullable();
            $table->unique(['item_type', 'item_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_texts');
    }
};
