<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasColumn('forms', 'options') || Schema::table('forms', function (Blueprint $table) {
            // Süre, sınır, otomatik yanıt ve teşekkür sayfası.
            $table->json('options')->nullable();
            // Yalnızca sayı; yanıtların kendisi hiçbir yerde saklanmaz.
            $table->unsignedInteger('submissions')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('forms', fn (Blueprint $table) => $table->dropColumn(['options', 'submissions']));
    }
};
