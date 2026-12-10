<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->string('source_url', 700)->nullable();
            $t->string('source_hash', 64)->nullable()->unique(); // sha256(source_url)
            $t->string('path', 500)->nullable();   // relativ la public/media
            $t->string('mime', 64)->nullable();
            $t->unsignedInteger('bytes')->nullable();
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->string('sha256', 64)->nullable()->index();
            $t->string('alt', 500)->nullable();
            $t->json('renditions')->nullable(); // {"600": {"path":..., "source_url":..., "status":...}} dimensiuni generate de WooCommerce, copiate ca atare
            $t->string('status', 16)->default('pending'); // pending|ok|missing|invalid
            $t->string('error', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->string('name');
            $t->string('slug', 191)->unique();
            $t->boolean('is_own_range')->default(false); // gamă proprie Argento (ex. Maistor) — setat de administrator
            $t->foreignId('logo_media_id')->nullable();
            $t->text('description')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->foreignId('parent_id')->nullable()->index();
            $t->string('name');
            $t->string('slug', 191);
            $t->string('path', 500)->unique(); // parinte/copil, folosit în URL
            $t->unsignedInteger('depth')->default(0);
            $t->unsignedInteger('position')->default(0);
            $t->text('description')->nullable();
            $t->foreignId('image_media_id')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->string('type', 16)->default('simple'); // simple|variable
            $t->string('name');
            $t->string('slug', 191)->unique();
            $t->foreignId('brand_id')->nullable()->index();
            $t->foreignId('primary_category_id')->nullable()->index();
            $t->longText('description')->nullable();
            $t->text('short_description')->nullable();
            $t->json('spec_table')->nullable();      // tabelul tehnic extras din descriere (antet + rânduri)
            $t->text('keywords')->nullable();        // etichete/sinonime pentru căutare
            $t->text('search_text')->nullable();     // denumire + coduri + dimensiuni + etichete, normalizat fără diacritice
            $t->string('origin_country', 2)->nullable(); // completat numai din informație confirmată
            $t->boolean('origin_confirmed')->default(false);
            $t->string('status', 16)->default('published')->index(); // draft|published|archived
            $t->unsignedBigInteger('min_price_minor')->nullable();
            $t->unsignedBigInteger('max_price_minor')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->timestamp('wc_modified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('category_product', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['category_id', 'product_id']);
            $t->index('product_id');
        });

        Schema::create('product_media', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $t->unsignedInteger('position')->default(0);
            $t->primary(['product_id', 'media_id']);
        });

        // Orice articol vandabil este o variantă; produsul simplu are exact una.
        Schema::create('variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('wc_id')->nullable()->unique();
            $t->string('sku', 64)->nullable()->unique();
            $t->string('label')->nullable();           // ex. „125x2x22.23mm”
            $t->json('attributes')->nullable();        // {"Dimensiune":"125x2x22.23mm", ...}
            $t->string('unit', 16)->default('buc');    // unitatea comandată
            $t->string('packaging')->nullable();       // „mod ambalare” din sursă, text
            $t->unsignedInteger('pack_qty')->nullable(); // bucăți pe ambalaj, dacă sursa îl dă numeric
            $t->unsignedInteger('min_qty')->default(1);
            $t->unsignedInteger('qty_step')->default(1);
            $t->unsignedBigInteger('price_minor')->nullable();          // preț curent (bani); NULL = preț lipsă, nevandabil
            $t->unsignedBigInteger('regular_price_minor')->nullable();
            $t->unsignedBigInteger('sale_price_minor')->nullable();
            $t->foreignId('image_media_id')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('stock_status', 16)->default('in_stock'); // in_stock|out_of_stock|unknown — până la sincronizarea 1C vine din WooCommerce
            $t->string('onec_id', 64)->nullable()->unique();     // cheia externă din nomenclatorul 1C
            $t->string('onec_unit', 32)->nullable();
            $t->timestamp('price_synced_at')->nullable();
            $t->timestamp('stock_synced_at')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'position']);
        });

        Schema::create('variant_attributes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->index();
            $t->string('name', 120);
            $t->string('value', 191);
            $t->string('value_key', 191); // normalizat pentru filtre și căutare (40×40 -> 40x40)
            $t->index(['name', 'value_key']);
        });

        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('scope', 16)->default('category'); // category|brand|variant
            $t->unsignedBigInteger('scope_id');
            $t->unsignedInteger('percent_bp');
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('import_runs', function (Blueprint $t) {
            $t->id();
            $t->string('source', 64);
            $t->boolean('dry_run')->default(false);
            $t->string('status', 16)->default('running');
            $t->json('summary')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });

        Schema::create('import_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('import_run_id')->constrained()->cascadeOnDelete();
            $t->string('entity', 24);          // product|variant|category|brand|media|page|redirect
            $t->string('external_id', 64)->nullable();
            $t->string('sku', 64)->nullable();
            $t->string('action', 16);          // created|updated|unchanged|skipped|error
            $t->string('level', 8)->default('info'); // info|warn|error
            $t->json('diff')->nullable();      // înainte/după pe câmp
            $t->string('message', 1000)->nullable();
            $t->index(['import_run_id', 'entity', 'action']);
            $t->index(['import_run_id', 'level']);
        });
    }

    public function down(): void
    {
        foreach (['import_items', 'import_runs', 'promotions', 'variant_attributes', 'variants', 'product_media', 'category_product', 'products', 'categories', 'brands', 'media'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
