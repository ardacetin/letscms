<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('redirects') || Schema::create('redirects', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('from_path', 500)->index();
            $table->string('to_path', 500);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
