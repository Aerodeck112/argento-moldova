<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 24)->unique();
            $t->string('type', 16)->default('oferta');          // oferta | mostre
            $t->string('name', 120);
            $t->string('phone', 32);
            $t->string('email', 190)->nullable();
            $t->string('company_name', 190)->nullable();
            $t->string('district', 120)->nullable();
            $t->text('message');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('page_url', 255)->nullable();
            $t->string('status', 16)->default('new')->index();   // new | in_work | done | spam
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->text('internal_note')->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->timestamps();
        });

        // Numărul de WhatsApp indicat de firmă; Facebook și Instagram rămân goale până când sunt lipite adresele reale.
        if (! DB::table('settings')->where('key', 'contact')->exists()) {
            DB::table('settings')->insert(['key' => 'contact', 'value' => json_encode(['whatsapp' => '+37361206767', 'facebook' => null, 'instagram' => null, 'dock' => true]), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_requests');
    }
};
