<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('name');
            $t->unsignedBigInteger('fee_minor');
            $t->boolean('free_eligible')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('localities', function (Blueprint $t) {
            $t->id();
            $t->string('district', 120);   // raion / municipiu
            $t->string('name', 160);
            $t->string('key', 191)->unique(); // cheie normalizată: o localitate => o singură zonă
            $t->foreignId('shipping_zone_id')->nullable()->index(); // NULL = ofertă de transport
            $t->timestamps();
        });

        // Versiuni imuabile ale regulilor; comanda păstrează versiunea folosită.
        Schema::create('shipping_rule_versions', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('version')->unique();
            $t->json('rules');
            $t->foreignId('created_by')->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label', 64)->nullable();
            $t->string('contact_name');
            $t->string('phone', 32);
            $t->foreignId('locality_id')->nullable();
            $t->string('district', 120)->nullable();
            $t->string('locality_name', 160)->nullable();
            $t->string('street', 255);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('carts', function (Blueprint $t) {
            $t->id();
            $t->string('token', 64)->unique();
            $t->foreignId('user_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('qty');
            $t->timestamps();
            $t->unique(['cart_id', 'variant_id']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 24)->unique();
            $t->string('public_token', 64)->unique();       // pentru pagina de urmărire fără cont
            $t->string('idempotency_key', 64)->unique();    // dublu clic / reluare => aceeași comandă
            $t->string('channel', 16)->default('web');      // web|portal|agent|ai
            $t->foreignId('user_id')->nullable()->index();
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('outlet_id')->nullable()->index();
            $t->foreignId('created_by')->nullable();        // cine a introdus comanda (agent, AI în numele utilizatorului)
            $t->string('status', 24)->default('new')->index();
            // new|awaiting_quote|awaiting_approval|confirmed|processing|shipped|ready_for_pickup|completed|cancelled|rejected
            $t->string('payment_method', 16);               // cod|bank_transfer|term
            $t->unsignedSmallInteger('payment_term_days')->nullable();
            $t->string('delivery_method', 16);              // delivery|pickup
            $t->string('customer_name');
            $t->string('customer_email')->nullable();
            $t->string('customer_phone', 32);
            $t->foreignId('locality_id')->nullable();
            $t->string('district', 120)->nullable();
            $t->string('locality_name', 160)->nullable();
            $t->string('street', 255)->nullable();
            $t->text('customer_note')->nullable();
            $t->unsignedBigInteger('list_total_minor');
            $t->unsignedBigInteger('discount_total_minor')->default(0);
            $t->unsignedBigInteger('goods_total_minor');     // marfă după reduceri = baza de transport
            $t->unsignedBigInteger('shipping_minor')->nullable(); // NULL = ofertă de transport neacceptată încă
            $t->unsignedBigInteger('total_minor')->nullable();
            $t->string('shipping_status', 24)->default('priced'); // priced|quote_required|quote_sent|quote_accepted
            $t->json('shipping_breakdown')->nullable();
            $t->unsignedInteger('shipping_rule_version')->nullable();
            $t->json('pricing_snapshot')->nullable();        // explicația motorului de preț la momentul acceptării
            $t->unsignedInteger('terms_version')->nullable();
            $t->string('approval_status', 24)->default('not_required'); // not_required|pending|approved|rejected|recheck
            $t->string('accounting_status', 24)->nullable()->index();
            // approved|to_pick|sent|confirmed_1c|mapping_error|invoiced_partial|invoiced_full
            $t->foreignId('accountant_id')->nullable();
            $t->string('onec_ref', 64)->nullable()->index();
            $t->text('internal_note')->nullable();
            $t->string('locale', 5)->default('ro');
            $t->timestamp('placed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable();
            $t->string('sku', 64)->nullable();
            $t->string('onec_id', 64)->nullable();
            $t->string('name');
            $t->string('variant_label')->nullable();
            $t->string('unit', 16);
            $t->unsignedInteger('qty');
            $t->unsignedBigInteger('list_unit_minor');
            $t->unsignedBigInteger('unit_minor');
            $t->unsignedBigInteger('line_total_minor');
            $t->json('explanation')->nullable();
            $t->unsignedInteger('qty_delivered')->default(0);
            $t->unsignedInteger('qty_invoiced')->default(0);
            $t->timestamps();
        });

        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable();
            $t->string('type', 32);     // status|approval|accounting|note|shipping_quote|email
            $t->string('from', 32)->nullable();
            $t->string('to', 32)->nullable();
            $t->string('message', 1000)->nullable();
            $t->boolean('is_public')->default(false); // vizibil clientului pe pagina de urmărire
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('outbox_emails', function (Blueprint $t) {
            $t->id();
            $t->string('to');
            $t->string('subject');
            $t->longText('body');
            $t->string('template', 64)->nullable();
            $t->string('status', 16)->default('queued'); // queued|sent|failed|suppressed (staging)
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 500)->nullable();
            $t->nullableMorphs('related');
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['outbox_emails', 'order_events', 'order_items', 'orders', 'cart_items', 'carts', 'addresses', 'shipping_rule_versions', 'localities', 'shipping_zones'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
