<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('idno', 13)->unique();
            $t->string('name');
            $t->string('legal_form', 32)->nullable();
            $t->string('onec_partner_id', 64)->nullable()->unique();
            $t->string('status', 16)->default('pending'); // pending|approved|rejected|suspended  (aprobarea clientului: decizie distinctă)
            $t->foreignId('agent_id')->nullable()->index();
            $t->boolean('pickup_wholesale')->default(false); // angro cu ridicare din depozit
            $t->string('billing_address', 500)->nullable();
            $t->string('contact_phone', 32)->nullable();
            $t->string('contact_email')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('decision_reason', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('outlets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('onec_address_id', 64)->nullable();
            $t->foreignId('locality_id')->nullable();
            $t->string('district', 120)->nullable();
            $t->string('locality_name', 160)->nullable();
            $t->string('street', 255)->nullable();
            $t->string('contact_name')->nullable();
            $t->string('contact_phone', 32)->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Responsabilul de magazin comandă doar pentru punctele sale; proprietarul de rețea (b2b_admin) vede toate punctele firmei.
        Schema::create('outlet_user', function (Blueprint $t) {
            $t->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['outlet_id', 'user_id']);
        });

        // Condiții comerciale versionate. O singură versiune „approved” activă într-o perioadă.
        Schema::create('company_terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 24)->default('draft'); // draft|pending|approved|rejected|changes_requested|superseded
            $t->unsignedSmallInteger('payment_term_days')->default(0); // 0 = plată la comandă/livrare
            $t->boolean('term_exception')->default(false);             // 90 de zile: excepție aprobată explicit
            $t->boolean('pickup_only')->default(false);                // condiție de ridicare
            $t->date('valid_from')->nullable();
            $t->date('valid_to')->nullable();
            $t->foreignId('proposed_by')->nullable();
            $t->text('justification')->nullable();
            $t->foreignId('decided_by')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_reason', 1000)->nullable();
            $t->foreignId('contract_id')->nullable();
            $t->foreignId('visit_id')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'version']);
        });

        Schema::create('company_term_discounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_terms_id')->constrained('company_terms')->cascadeOnDelete();
            $t->foreignId('category_id');
            $t->unsignedInteger('percent_bp');
            $t->unique(['company_terms_id', 'category_id']);
        });

        Schema::create('company_term_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_terms_id')->constrained('company_terms')->cascadeOnDelete();
            $t->foreignId('variant_id');
            $t->string('type', 8);             // price|percent
            $t->unsignedBigInteger('value');   // bani sau sutimi de procent
            $t->boolean('threshold_eligible')->default(false);
            $t->unique(['company_terms_id', 'variant_id']);
        });

        // Decizii distincte: client, condiții, livrare excepțională, comandă.
        Schema::create('approvals', function (Blueprint $t) {
            $t->id();
            $t->string('type', 24);            // company|terms|exceptional_delivery|order
            $t->morphs('subject');
            $t->string('status', 16)->default('pending'); // pending|approved|rejected|changes_requested
            $t->foreignId('requested_by')->nullable();
            $t->text('justification')->nullable();
            $t->foreignId('decided_by')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->string('reason', 1000)->nullable();
            $t->json('snapshot')->nullable();  // ce s-a văzut la decizie: condiții actuale/cerute, expunere, comenzi afectate
            $t->timestamps();
            $t->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['approvals', 'company_term_items', 'company_term_discounts', 'company_terms', 'outlet_user', 'outlets', 'companies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
