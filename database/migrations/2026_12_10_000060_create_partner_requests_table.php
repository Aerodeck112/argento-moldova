<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 24)->unique();
            $t->string('locale', 5)->default('ro');
            $t->string('business_type', 32);
            $t->string('company_name');
            $t->string('legal_form', 32)->nullable();
            $t->string('fiscal_code', 20)->nullable()->index();
            $t->string('years_active', 32)->nullable();
            $t->string('district', 120);
            $t->string('locality', 160);
            $t->string('address', 255)->nullable();
            $t->unsignedSmallInteger('stores_count')->nullable();
            $t->string('website', 255)->nullable();
            $t->json('sales_channels')->nullable();
            $t->json('product_interests')->nullable();
            $t->string('partnership_type', 64);
            $t->string('monthly_volume', 64)->nullable();
            $t->boolean('needs_display')->default(false);
            $t->string('current_suppliers', 255)->nullable();
            $t->string('contact_name');
            $t->string('contact_role')->nullable();
            $t->string('phone', 32);
            $t->string('email');
            $t->text('message')->nullable();
            $t->string('source', 64)->nullable();
            $t->timestamp('consent_at');
            $t->string('status', 16)->default('new'); // new|contacted|converted|declined
            $t->foreignId('company_id')->nullable();
            $t->foreignId('assigned_to')->nullable();
            $t->text('internal_note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_requests');
    }
};
