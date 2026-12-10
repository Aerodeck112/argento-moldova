<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('onec_id', 64)->nullable()->unique();
            $t->string('name');
            $t->boolean('is_pickup_point')->default(false);
            $t->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 14, 3);          // în unitatea 1C a articolului
            $t->timestamp('as_of');             // momentul stocului în 1C
            $t->timestamps();
            $t->unique(['variant_id', 'warehouse_id']);
        });

        // Rezervare activă până când 1C confirmă preluarea comenzii (din acel moment stocul 1C o include deja).
        Schema::create('stock_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable();
            $t->unsignedInteger('qty');
            $t->string('status', 16)->default('active'); // active|taken_by_1c|released
            $t->timestamps();
            $t->index(['variant_id', 'status']);
        });

        Schema::create('exchange_log', function (Blueprint $t) {
            $t->id();
            $t->string('direction', 8);         // out|in
            $t->string('entity', 32);           // order|stock|price|invoice|payment|partner
            $t->string('external_key', 96)->nullable()->index();
            $t->string('idempotency_key', 96)->nullable()->unique();
            $t->string('status', 16)->default('pending'); // pending|sent|confirmed|failed|mapping_error|manual
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_attempt_at')->nullable()->index();
            $t->longText('payload')->nullable();
            $t->longText('response')->nullable();
            $t->string('error', 1000)->nullable();
            $t->string('owner', 32)->nullable(); // responsabilul erorii: accounting|admin|1c_specialist
            $t->nullableMorphs('related');
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('onec_ref', 64)->unique();
            $t->string('number', 64);
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('order_id')->nullable()->index();
            $t->date('issued_on');
            $t->date('due_on')->nullable();         // scadența contabilă finală vine din 1C
            $t->bigInteger('total_minor');
            $t->bigInteger('paid_minor')->default(0);
            $t->bigInteger('balance_minor');
            $t->string('status', 16)->default('open'); // open|partial|paid|storno
            $t->timestamp('synced_at');
            $t->timestamps();
        });

        Schema::create('invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable()->index();
            $t->string('sku', 64)->nullable();
            $t->string('name');
            $t->decimal('qty', 14, 3);
            $t->bigInteger('unit_minor');
            $t->bigInteger('line_total_minor');
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('onec_ref', 64)->unique();
            $t->foreignId('invoice_id')->nullable()->index();
            $t->foreignId('company_id')->nullable()->index();
            $t->date('paid_on');
            $t->bigInteger('amount_minor'); // negativ = stornare
            $t->timestamp('synced_at');
            $t->timestamps();
        });

        Schema::create('sync_states', function (Blueprint $t) {
            $t->string('stream', 32)->primary(); // stock|prices|invoices|payments|partners
            $t->timestamp('last_success_at')->nullable();
            $t->timestamp('last_attempt_at')->nullable();
            $t->string('last_error', 1000)->nullable();
            $t->string('cursor', 191)->nullable();
            $t->timestamps();
        });

        Schema::create('cron_runs', function (Blueprint $t) {
            $t->id();
            $t->string('task', 64);
            $t->string('period_key', 64); // ex. car-photos:2026-W50:fri — o singură rulare logică pe perioadă
            $t->string('status', 16)->default('done');
            $t->timestamp('ran_at')->useCurrent();
            $t->unique(['task', 'period_key']);
        });
    }

    public function down(): void
    {
        foreach (['cron_runs', 'sync_states', 'payments', 'invoice_lines', 'invoices', 'exchange_log', 'stock_reservations', 'stock_levels', 'warehouses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
