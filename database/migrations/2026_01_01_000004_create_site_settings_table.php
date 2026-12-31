<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('site_settings') || Schema::create('site_settings', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('name', 120);
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            foreach (['instagram', 'linkedin', 'facebook', 'x', 'youtube'] as $network) {
                $table->string($network.'_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
