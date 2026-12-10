<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prospecți: sursă comună pentru „Client nou” (agent) și Radar (import de fișiere).
        Schema::create('prospects', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('idno', 13)->nullable()->index();
            $t->string('sector', 32)->nullable()->index();   // magazin_materiale|feronerie|constructii|distribuitor|atelier|altul
            $t->string('activity')->nullable();
            $t->string('district', 120)->nullable()->index();
            $t->string('locality_name', 160)->nullable()->index();
            $t->string('address')->nullable();
            $t->string('address_key', 190)->nullable()->index(); // adresă normalizată, pentru punctul fizic
            $t->string('phone', 32)->nullable();
            $t->string('phone_key', 20)->nullable()->index();
            $t->string('email')->nullable();
            $t->string('website')->nullable();
            $t->string('contact_name')->nullable();
            $t->string('source', 120);                         // de unde provine înregistrarea
            $t->date('verified_on')->nullable();               // când a fost verificată ultima dată la sursă
            $t->boolean('has_outlet')->nullable();             // punct comercial: confirmat / infirmat / necunoscut
            $t->json('confirmed')->nullable();                 // câmpurile confirmate pe teren (restul sunt estimări/neverificate)
            $t->string('potential', 8)->nullable();            // mic|mediu|mare (estimare a agentului)
            $t->boolean('space_available')->nullable();
            $t->text('discussed_terms')->nullable();
            $t->string('next_action')->nullable();
            $t->date('next_on')->nullable();
            $t->string('status', 16)->default('new')->index(); // new|approved|visited|converted|rejected
            $t->foreignId('agent_id')->nullable()->index();
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('outlet_id')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('reject_reason', 500)->nullable();
            $t->foreignId('import_batch_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('prospect_imports', function (Blueprint $t) {
            $t->id();
            $t->string('filename');
            $t->string('source', 120);
            $t->string('license_note', 500);                   // dreptul de reutilizare declarat la import
            $t->date('verified_on')->nullable();
            $t->unsignedInteger('rows_total')->default(0);
            $t->unsignedInteger('rows_created')->default(0);
            $t->unsignedInteger('rows_duplicate')->default(0);
            $t->unsignedInteger('rows_invalid')->default(0);
            $t->json('report')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
        });

        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->uuid('client_uuid')->unique();                 // generat pe telefon: retrimiterea nu creează duplicate
            $t->foreignId('agent_id')->index();
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('outlet_id')->nullable()->index();
            $t->foreignId('prospect_id')->nullable()->index();
            $t->timestamp('visited_at');                       // ora apăsării butonului (de pe telefon)
            $t->timestamp('received_at')->nullable();          // ora primirii pe server
            $t->string('geo_status', 12);                      // ok|declared
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedInteger('accuracy_m')->nullable();
            $t->string('declared_location')->nullable();
            $t->string('geo_reason', 32)->nullable();          // denied|weak|unsupported|other
            $t->text('notes')->nullable();
            $t->string('interests', 1000)->nullable();
            $t->string('objections', 1000)->nullable();
            $t->string('contact')->nullable();
            $t->date('payment_promise_on')->nullable();
            $t->unsignedBigInteger('payment_promise_minor')->nullable();
            $t->date('return_on')->nullable();
            $t->timestamps();
        });

        // Fișiere private (poze de vizită, contracte, standuri, mașină): în storage/app/private, servite numai după verificarea drepturilor.
        Schema::create('field_files', function (Blueprint $t) {
            $t->id();
            $t->string('owner_type', 16)->index();             // visit|contract|stand_event|car_report
            $t->unsignedBigInteger('owner_id')->index();
            $t->foreignId('uploaded_by');
            $t->string('path');
            $t->string('mime', 64);
            $t->unsignedInteger('size');
            $t->char('sha256', 64);
            $t->unsignedSmallInteger('page')->default(1);
            $t->timestamps();
        });

        Schema::create('contracts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->index();
            $t->foreignId('outlet_id')->nullable();
            $t->string('number', 64)->nullable();
            $t->unsignedSmallInteger('version')->default(1);
            $t->date('signed_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('note', 1000)->nullable();
            $t->foreignId('uploaded_by');
            $t->timestamps();
        });

        Schema::create('stand_models', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('dimensions')->nullable();
            $t->string('capacity')->nullable();
            $t->string('photo_path')->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('stands', function (Blueprint $t) {
            $t->id();
            $t->string('code', 24)->unique();                  // identificatorul fizic (eticheta de pe stand)
            $t->foreignId('stand_model_id')->nullable();
            $t->string('owner', 16)->default('argento');       // argento|client
            $t->foreignId('company_id')->index();
            $t->foreignId('outlet_id')->nullable()->index();
            $t->string('status', 16)->default('proposed')->index(); // proposed|approved|installed|withdrawn|rejected
            $t->date('installed_on')->nullable();
            $t->foreignId('responsible_id')->nullable();       // agentul responsabil
            $t->text('assortment')->nullable();                // sortimentul convenit
            $t->string('goods_status', 16)->nullable();        // expusa|livrata|facturata|custodie (conform contractului)
            $t->date('last_checked_on')->nullable();
            $t->timestamps();
        });

        Schema::create('stand_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stand_id')->index();
            $t->string('type', 16);                            // proposed|approved|rejected|installed|checked|refilled|relocated|withdrawn
            $t->foreignId('user_id');
            $t->foreignId('outlet_id')->nullable();            // punctul la momentul evenimentului (pentru relocări)
            $t->string('note', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('agent_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id')->index();
            $t->string('type', 16)->index();                   // due_call|visit|admin|car_photo
            $t->string('title');
            $t->string('details', 1000)->nullable();
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('prospect_id')->nullable();
            $t->foreignId('invoice_id')->nullable()->index();
            $t->date('due_on')->nullable()->index();
            $t->string('status', 12)->default('open')->index(); // open|done|cancelled
            $t->string('result', 16)->nullable();              // answered|no_answer|promise|callback|paid|done
            $t->string('result_note', 1000)->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->string('dedup_key', 80)->nullable()->unique(); // regulile automate nu creează aceeași sarcină de două ori
            $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('call_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_task_id')->nullable()->index();
            $t->foreignId('agent_id')->index();
            $t->foreignId('company_id')->nullable()->index();
            $t->foreignId('invoice_id')->nullable();
            $t->string('phone', 32);
            $t->timestamp('initiated_at');                     // apăsarea butonului; conectarea și durata NU sunt confirmate (fără integrare telefonică)
            $t->string('result', 16)->nullable();              // answered|no_answer|promise|callback
            $t->date('promise_on')->nullable();
            $t->date('callback_on')->nullable();
            $t->string('note', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('car_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id');
            $t->string('week', 8);                             // săptămâna ISO în Europe/Chisinau, ex. 2026-W50
            $t->string('car_plate', 16)->nullable();
            $t->string('status', 12)->default('missing')->index(); // missing|submitted|resubmitted|approved|rejected
            $t->boolean('is_late')->default(false);            // nu existau poze luni la 09:00
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reject_reason', 500)->nullable();
            $t->timestamp('reminded_at')->nullable();          // notificarea de vineri 17:00
            $t->timestamp('late_notified_at')->nullable();     // notificarea de luni 09:00
            $t->timestamps();
            $t->unique(['agent_id', 'week']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('car_plate', 16)->nullable();           // mașina de firmă a agentului (gol = fără mașină, fără regulă săptămânală)
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('car_plate'));
        foreach (['car_reports', 'call_logs', 'agent_tasks', 'stand_events', 'stands', 'stand_models', 'contracts', 'field_files', 'visits', 'prospect_imports', 'prospects'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
