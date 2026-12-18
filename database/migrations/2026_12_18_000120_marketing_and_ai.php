<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_contacts', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('name')->nullable();
            $t->string('company_name')->nullable();
            $t->string('phone', 32)->nullable();
            $t->string('segment', 32)->index();
            $t->string('district', 120)->nullable();
            // temeiul contactării: consent = acord propriu, client = relație comercială, public_b2b = adresă publică de firmă
            $t->string('basis', 16);
            $t->string('source', 160);
            $t->string('status', 16)->default('active')->index();
            $t->string('token', 48)->unique();
            $t->timestamp('consent_at')->nullable();
            $t->string('consent_ip', 45)->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->foreignId('prospect_id')->nullable()->index();
            $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('mail_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('subject');
            $t->longText('body');
            $t->json('segments');
            $t->string('status', 16)->default('draft')->index();
            $t->unsignedInteger('total')->default(0);
            $t->unsignedInteger('sent')->default(0);
            $t->unsignedInteger('failed')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('mail_campaign_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mail_campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('mail_contact_id')->constrained()->cascadeOnDelete();
            $t->string('status', 16)->default('queued');
            $t->string('error', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->unique(['mail_campaign_id', 'mail_contact_id']);
            $t->index(['mail_campaign_id', 'status']);
        });
        Schema::create('prospect_searches', function (Blueprint $t) {
            $t->id();
            $t->string('district', 120);
            $t->string('sector', 32);
            $t->string('hint', 255)->nullable();
            $t->string('status', 16)->default('queued')->index();
            $t->unsignedInteger('found')->default(0);
            $t->unsignedInteger('added')->default(0);
            $t->unsignedInteger('duplicates')->default(0);
            $t->unsignedInteger('rejected')->default(0);
            $t->text('summary')->nullable();
            $t->string('error', 500)->nullable();
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->foreignId('user_id')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('chat_logs', function (Blueprint $t) {
            $t->id();
            $t->string('session', 64)->index();
            $t->text('question');
            $t->text('answer')->nullable();
            $t->json('tools')->nullable();
            $t->string('outcome', 24)->default('ok');
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->timestamp('created_at')->nullable()->index();
        });
        Schema::table('prospects', function (Blueprint $t) {
            $t->string('source_url', 500)->nullable()->after('source');
            $t->foreignId('prospect_search_id')->nullable()->after('import_batch_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('prospects', fn (Blueprint $t) => $t->dropColumn(['source_url', 'prospect_search_id']));
        foreach (['chat_logs', 'prospect_searches', 'mail_campaign_recipients', 'mail_campaigns', 'mail_contacts'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
