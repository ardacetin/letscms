<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panelden yönetilen ayarlar: bölümler, sürümler, gizli değerler ve değişiklik kaydı.
 * Eski ayar tabloları (site_settings, menus) silinmez; kod geri alınınca önceki sürüm onlarla çalışır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::hasTable('setting_sections') || Schema::create('setting_sections', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('live')->nullable();
            $table->json('draft')->nullable();
            // Yayındaki sürümün numarası; setting_versions.number ile eşleşir.
            $table->unsignedInteger('version')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            // Twill modeli bu sütunu her sorguda arar; bölüm kaydı silinmez.
            $table->softDeletes();
        });

        Schema::hasTable('setting_versions') || Schema::create('setting_versions', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40);
            $table->unsignedInteger('number');
            $table->json('content');
            // [{label, from, to}] Gizli değerler maskelidir.
            $table->json('changes');
            $table->string('note', 200)->nullable();
            $table->foreignId('user_id')->nullable();
            $table->string('user_name', 190)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['section', 'number']);
        });

        // Şifreli değerler değişmez satırlardır; ayar içeriği yalnızca satır kimliğini taşır.
        Schema::hasTable('setting_secrets') || Schema::create('setting_secrets', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40);
            $table->string('field', 60);
            $table->text('value');
            $table->timestamps();
        });

        Schema::hasTable('setting_logs') || Schema::create('setting_logs', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40)->index();
            $table->string('action', 30);
            $table->json('fields')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->string('user_name', 190)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Son kaydı kimin, hangi açık formdan yaptığı. Eşzamanlı düzenleme denetimi için.
        Schema::hasTable('edit_locks') || Schema::create('edit_locks', function (Blueprint $table) {
            $table->id();
            $table->string('record', 80)->unique();
            $table->unsignedInteger('version')->default(0);
            $table->string('token', 40)->nullable();
            $table->string('user_name', 190)->nullable();
            $table->timestamps();
        });

        Schema::hasTable('design_presets') || Schema::create('design_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->json('content');
            $table->string('user_name', 190)->nullable();
            $table->timestamps();
        });

        // Çerez tercihi kaydı. IP, tarayıcı bilgisi veya kullanıcı kimliği tutulmaz.
        Schema::hasTable('consent_records') || Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->index();
            $table->string('action', 20);
            $table->json('categories');
            $table->string('policy', 40);
            $table->string('locale', 10);
            // "timestamp" değil: MariaDB 10.9 ve öncesi boş bırakılamayan ikinci timestamp sütununu reddeder, ilkini her güncellemede değiştirir.
            $table->dateTime('decided_at')->index();
            $table->dateTime('expires_at');
        });
    }

    public function down(): void
    {
        foreach (['consent_records', 'design_presets', 'edit_locks', 'setting_logs', 'setting_secrets', 'setting_versions', 'setting_sections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
