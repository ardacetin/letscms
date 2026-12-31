<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('menus') || Schema::create('menus', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('key', 20)->unique();
            $table->string('title', 100);
            $table->json('items')->nullable();
        });

        // Menü yerleri sabittir; editör yalnızca içlerindeki bağlantıları yönetir.
        foreach (['header' => 'Üst menü', 'footer' => 'Alt menü'] as $key => $title) {
            DB::table('menus')->insert([
                'key' => $key,
                'title' => $title,
                'published' => true,
                'items' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
