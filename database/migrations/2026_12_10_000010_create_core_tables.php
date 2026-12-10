<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 32)->nullable();
            $t->string('role', 24)->default('customer')->index(); // customer|b2b_buyer|b2b_admin|agent|accountant|admin
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('locale', 5)->default('ro');
            $t->boolean('is_active')->default(true);
            $t->text('app_authentication_secret')->nullable();          // MFA (TOTP), criptat
            $t->text('app_authentication_recovery_codes')->nullable();  // MFA, criptat
            $t->timestamp('last_login_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 120)->primary();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('action', 64)->index();
            $t->string('entity_type', 64)->nullable();
            $t->string('entity_id', 64)->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['entity_type', 'entity_id']);
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 191)->unique();
            $t->string('locale', 5)->default('ro');
            $t->string('title');
            $t->longText('body')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->boolean('is_published')->default(false);
            $t->boolean('needs_review')->default(false); // text comercial importat, de verificat înainte de lansare
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('menu', 32)->index(); // header|footer
            $t->string('label');
            $t->string('url', 500);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('home_blocks', function (Blueprint $t) {
            $t->id();
            $t->string('type', 32); // hero|categories|own_brand|brands|partner_cta|text
            $t->string('title')->nullable();
            $t->json('data')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 500);
            $t->string('from_hash', 64)->unique();
            $t->string('to_path', 500);
            $t->unsignedSmallInteger('code')->default(301);
            $t->string('source', 32)->default('manual'); // manual|migration
            $t->unsignedBigInteger('hits')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 64);
            $t->string('locale', 5)->default('ro');
            $t->string('subject');
            $t->longText('body');
            $t->timestamps();
            $t->unique(['key', 'locale']);
        });

        Schema::create('translations', function (Blueprint $t) {
            $t->id();
            $t->string('locale', 5);
            $t->string('key', 191);
            $t->text('value');
            $t->timestamps();
            $t->unique(['locale', 'key']);
        });
    }

    public function down(): void
    {
        foreach (['translations', 'notification_templates', 'redirects', 'home_blocks', 'menu_items', 'pages', 'audit_logs', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
