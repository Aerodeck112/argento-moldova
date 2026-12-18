<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\MailCampaign;
use App\Models\MailContact;
use App\Models\OutboxEmail;
use App\Models\Product;
use App\Models\Prospect;
use App\Models\ProspectSearch;
use App\Models\Setting;
use App\Models\Variant;
use App\Services\Ai\AiProspector;
use App\Services\MailSetup;
use App\Services\Marketing;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketingAiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private array $sent = [];

    /** Înlocuiește rețeaua către Claude API cu răspunsuri pregătite și reține cererile trimise. */
    private function fakeClaude(array $responses): void
    {
        $this->sent = [];
        $stack = HandlerStack::create(new MockHandler(array_map(fn ($body) => new Response(200, ['Content-Type' => 'application/json'], json_encode($body)), $responses)));
        $stack->push(Middleware::history($this->sent));
        $this->app->instance('ai.http', new GuzzleClient(['handler' => $stack]));
    }

    private function message(array $content, string $stop): array
    {
        return ['id' => 'msg_'.uniqid(), 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5', 'content' => $content, 'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 120, 'output_tokens' => 40]];
    }

    private function aiOn(array $extra = []): void
    {
        Setting::put('ai', ['api_key' => Crypt::encryptString('sk-ant-test-secret'), 'model' => 'claude-opus-5-5', 'chat_enabled' => true, 'prospect_enabled' => true, 'prospect_max_results' => 25] + $extra);
    }

    private function sentBody(int $i): array
    {
        return json_decode((string) $this->sent[$i]['request']->getBody(), true);
    }

    public function test_home_and_header_have_b2b_portal_access(): void
    {
        $r = $this->get('/')->assertOk();
        $r->assertSee('Acces Portal B2B')->assertSee('class="b2b"', false);
        $this->assertStringContainsString('/portal/', $r->getContent());
        // vizitatorul neautentificat ajunge la autentificare, nu în portal
        $this->get('/portal/')->assertRedirect();
    }

    public function test_smtp_settings_from_panel_override_env_and_password_is_encrypted(): void
    {
        Setting::put('smtp', ['host' => 'mail.argento.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'office@argento.test', 'password' => Crypt::encryptString('parola-smtp'),
            'from_address' => 'office@argento.test', 'from_name' => 'Argento Test', 'campaign_batch' => 2]);
        MailSetup::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('mail.argento.test', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertSame('parola-smtp', config('mail.mailers.smtp.password'));
        $this->assertSame('office@argento.test', config('mail.from.address'));
        $this->assertStringNotContainsString('parola-smtp', json_encode(Setting::get('smtp')));
        $this->assertSame(2, MailSetup::campaignBatch());
    }

    public function test_newsletter_signup_needs_confirmation_and_can_unsubscribe(): void
    {
        $this->post('/abonare', ['email' => 'Ion@Exemplu.md', 'segment' => 'acoperisuri'])->assertSessionHasErrors('acord');
        $this->post('/abonare', ['email' => 'Ion@Exemplu.md', 'segment' => 'acoperisuri', 'acord' => '1'])->assertSessionHas('ok');
        $c = MailContact::query()->where('email', 'ion@exemplu.md')->firstOrFail();
        $this->assertSame(['pending', 'acoperisuri', 'consent'], [$c->status, $c->segment, $c->basis]);
        $mail = OutboxEmail::query()->where('template', 'newsletter_confirm')->firstOrFail();
        $this->assertStringContainsString('/abonare/confirmare/'.$c->token, $mail->body);
        $this->assertSame(0, app(Marketing::class)->audience(['acoperisuri'])->count());

        $this->get('/abonare/confirmare/'.$c->token.'/')->assertOk()->assertSee('Abonare confirmată');
        $this->assertSame('active', $c->fresh()->status);
        $this->assertNotNull($c->fresh()->consent_at);

        $this->get('/dezabonare/'.$c->token.'/')->assertOk()->assertSee('Confirm dezabonarea');
        $this->assertSame('active', $c->fresh()->status); // doar deschiderea legăturii nu dezabonează
        $this->post('/dezabonare/'.$c->token.'/')->assertOk()->assertSee('Ați fost dezabonat');
        $this->assertSame('unsubscribed', $c->fresh()->status);
        // un robot care completează câmpul ascuns nu creează contact
        $this->post('/abonare', ['email' => 'robot@exemplu.md', 'segment' => 'retail', 'acord' => '1', 'website' => 'http://x'])->assertSessionHas('ok');
        $this->assertFalse(MailContact::query()->where('email', 'robot@exemplu.md')->exists());
    }

    public function test_campaign_goes_only_to_active_contacts_of_chosen_segments(): void
    {
        $m = app(Marketing::class);
        $this->assertSame('created', $m->add(['email' => 'a@constructii.md', 'company_name' => 'Constructorul SRL'], 'constructii', 'public_b2b', 'test', null));
        $this->assertSame('created', $m->add(['email' => 'b@acoperis.md', 'name' => 'Vasile'], 'acoperisuri', 'client', 'test', null));
        $this->assertSame('created', $m->add(['email' => 'c@retail.md'], 'retail', 'consent', 'test', null));
        $this->assertSame('created', $m->add(['email' => 'd@acoperis.md'], 'acoperisuri', 'consent', 'test', null));
        $this->assertSame('exists', $m->add(['email' => 'A@constructii.md'], 'retail', 'consent', 'test', null));
        $this->assertSame('invalid', $m->add(['email' => 'nu-e-email'], 'retail', 'consent', 'test', null));
        $m->unsubscribe(MailContact::query()->where('email', 'd@acoperis.md')->value('token'));
        $this->assertSame('unsubscribed', $m->add(['email' => 'd@acoperis.md'], 'acoperisuri', 'consent', 'reimport', null));

        $c = MailCampaign::query()->create(['name' => 'Test', 'subject' => 'Ofertă șuruburi', 'body' => '<p>Bună ziua {{nume}} {{firma}}</p>', 'segments' => ['constructii', 'acoperisuri']]);
        try {
            $m->start($c);
            $this->fail('În staging campania nu trebuie să pornească.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('staging', $e->getMessage());
        }
        $this->assertSame(0, $m->tick());

        config(['argento.staging' => false]);
        Setting::put('smtp', ['campaign_batch' => 1]);
        $this->assertSame(2, $m->start($c));
        $this->assertSame(1, $m->tick());
        $this->assertSame('sending', $c->fresh()->status);
        $this->assertSame(1, $m->tick());
        $c->refresh();
        $this->assertSame(['sent', 2, 0], [$c->status, $c->sent, $c->failed]);

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $to = collect($messages)->map(fn ($x) => $x->getOriginalMessage()->getTo()[0]->getAddress())->sort()->values()->all();
        $this->assertSame(['a@constructii.md', 'b@acoperis.md'], $to);
        $first = collect($messages)->first(fn ($x) => $x->getOriginalMessage()->getTo()[0]->getAddress() === 'a@constructii.md')->getOriginalMessage();
        $token = MailContact::query()->where('email', 'a@constructii.md')->value('token');
        $this->assertStringContainsString('Constructorul SRL', $first->getHtmlBody());
        $this->assertStringContainsString('/dezabonare/'.$token, $first->getHtmlBody());
        $this->assertStringContainsString('/dezabonare/'.$token, $first->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
    }

    public function test_chat_is_hidden_and_closed_without_key(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-chat', false);
        $this->postJson('/asistent/mesaj', ['mesaj' => 'salut'])->assertNotFound();
    }

    public function test_chat_answers_from_catalog_through_server_side_tool(): void
    {
        $brand = Brand::query()->create(['name' => 'TestBrand', 'slug' => 'testbrand']);
        $p = Product::query()->create(['name' => 'Disc diamantat segmentat beton', 'slug' => 'disc-diamantat-segmentat-beton', 'type' => 'simple', 'status' => 'published', 'brand_id' => $brand->id, 'min_price_minor' => 12500, 'max_price_minor' => 12500]);
        Variant::query()->create(['product_id' => $p->id, 'sku' => 'DD-230', 'label' => '230 mm', 'unit' => 'buc', 'price_minor' => 12500, 'is_active' => true, 'min_qty' => 1, 'qty_step' => 1]);
        $p->rebuildSearchText();
        $this->aiOn();
        $this->get('/')->assertOk()->assertSee('data-chat', false)->assertDontSee('sk-ant-test-secret');

        $this->fakeClaude([
            $this->message([['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'cauta_produse', 'input' => ['interogare' => 'disc diamantat beton']]], 'tool_use'),
            $this->message([['type' => 'text', 'text' => 'Avem [Disc diamantat segmentat beton](/produs/disc-diamantat-segmentat-beton/) la 125,00 MDL.']], 'end_turn'),
        ]);
        $r = $this->postJson('/asistent/mesaj', ['mesaj' => 'Aveți disc diamantat pentru beton?'])->assertOk();
        $this->assertStringContainsString('/produs/disc-diamantat-segmentat-beton/', $r->json('raspuns'));
        $this->assertCount(2, $this->sent);

        $req = $this->sent[0]['request'];
        $this->assertStringContainsString('sk-ant-test-secret', $req->getHeaderLine('Authorization').$req->getHeaderLine('x-api-key'));
        $this->assertStringContainsString('/v1/messages', (string) $req->getUri());
        $first = $this->sentBody(0);
        $this->assertSame('claude-opus-5-5', $first['model']);
        $this->assertSame('default', $first['fallbacks']);
        $this->assertSame(['type' => 'ephemeral'], $first['system'][0]['cache_control']);
        $this->assertSame(['cauta_produse', 'detalii_produs', 'citeste_pagina'], array_column($first['tools'], 'name'));
        $this->assertStringContainsString('Portal B2B', $first['system'][0]['text']);

        // a doua cerere duce înapoi rezultatul uneltei, calculat pe server din catalog, cu prețul de listă
        $second = $this->sentBody(1);
        $result = collect($second['messages'][2]['content'])->firstWhere('type', 'tool_result');
        $this->assertSame('toolu_1', $result['tool_use_id']);
        $this->assertStringContainsString('Disc diamantat segmentat beton', $result['content']);
        $this->assertStringContainsString('125', $result['content']);

        $this->assertDatabaseHas('chat_logs', ['outcome' => 'ok', 'input_tokens' => 240]);
        // conversația continuă cu istoricul păstrat în sesiune
        $this->fakeClaude([$this->message([['type' => 'text', 'text' => 'Livrarea în Chișinău costă 100 MDL.']], 'end_turn')]);
        $this->postJson('/asistent/mesaj', ['mesaj' => 'Și livrarea?'])->assertOk();
        $this->assertCount(3, $this->sentBody(0)['messages']);
    }

    public function test_chat_survives_api_failure_and_daily_limit(): void
    {
        $this->aiOn(['chat_daily_limit' => 20]);
        $this->fakeClaude([['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']]]);
        $this->app->instance('ai.http', new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([new Response(401, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']]))]))]));
        $r = $this->postJson('/asistent/mesaj', ['mesaj' => 'salut'])->assertOk();
        $this->assertStringContainsString('nu poate răspunde acum', $r->json('raspuns'));
        $this->assertStringNotContainsString('x-api-key', $r->json('raspuns'));
        $this->assertDatabaseHas('chat_logs', ['outcome' => 'auth_error']);

        \App\Models\ChatLog::query()->insert(array_fill(0, 20, ['session' => 's', 'question' => 'q', 'created_at' => now()]));
        $this->assertTrue($this->postJson('/asistent/mesaj', ['mesaj' => 'încă una'])->assertOk()->json('limita'));
    }

    public function test_ai_prospecting_saves_only_sourced_firms_as_unverified(): void
    {
        $this->aiOn();
        Prospect::query()->create(['name' => 'Acoperiș Nord SRL', 'district' => 'Soroca', 'source' => 'manual', 'status' => 'new', 'confirmed' => []]);
        $p = app(AiProspector::class);
        $this->assertSame(2, $p->queue(['Soroca', 'Raion Inexistent'], ['acoperisuri', 'constructii'], 'cu depozit', null));
        $this->assertSame(0, $p->queue(['Soroca'], ['acoperisuri'], null, null)); // nu dublează ce este deja în coadă

        $firm = fn (array $o) => $o + ['activitate' => null, 'localitate' => null, 'adresa' => null, 'telefon' => null, 'email' => null, 'site' => null, 'idno' => null];
        $this->fakeClaude([
            $this->message([['type' => 'server_tool_use', 'id' => 'srvtoolu_1', 'name' => 'web_search', 'input' => ['query' => 'acoperișuri Soroca']]], 'pause_turn'),
            $this->message([
                ['type' => 'tool_use', 'id' => 'toolu_a', 'name' => 'salveaza_prospect', 'input' => $firm(['denumire' => 'Tigla Soroca SRL', 'sursa_url' => 'https://exemplu.md/firme/tigla-soroca', 'localitate' => 'Soroca', 'telefon' => '+373 230 12345', 'email' => 'OFFICE@tigla-soroca.md', 'idno' => '12'])],
                ['type' => 'tool_use', 'id' => 'toolu_b', 'name' => 'salveaza_prospect', 'input' => $firm(['denumire' => 'Fără Sursă SRL', 'sursa_url' => 'din memorie'])],
                ['type' => 'tool_use', 'id' => 'toolu_c', 'name' => 'salveaza_prospect', 'input' => $firm(['denumire' => 'acoperiș nord srl', 'sursa_url' => 'https://exemplu.md/x'])],
            ], 'tool_use'),
            $this->message([['type' => 'text', 'text' => 'Am căutat în cataloage de firme. O firmă nouă găsită.']], 'end_turn'),
        ]);
        $s = $p->runNext();
        $this->assertSame(['done', 3, 1, 1, 1], [$s->status, $s->found, $s->added, $s->duplicates, $s->rejected]);
        $this->assertSame('Soroca', $s->district);
        $this->assertStringContainsString('O firmă nouă', $s->summary);

        $new = Prospect::query()->where('name', 'Tigla Soroca SRL')->firstOrFail();
        $this->assertSame([AiProspector::SOURCE, 'https://exemplu.md/firme/tigla-soroca', 'Soroca', 'acoperisuri', 'new', 'office@tigla-soroca.md', null],
            [$new->source, $new->source_url, $new->district, $new->sector, $new->status, $new->email, $new->idno]);
        $this->assertNull($new->verified_on);
        $this->assertFalse(Prospect::query()->where('name', 'Fără Sursă SRL')->exists());
        // prospectarea nu trimite nimic și nu înscrie pe nimeni în lista de email
        $this->assertSame(0, MailContact::query()->count());
        $this->assertSame(0, OutboxEmail::query()->count());

        $body = $this->sentBody(0);
        $this->assertSame('web_search_20260318', $body['tools'][0]['type']);
        $this->assertSame('salveaza_prospect', $body['tools'][1]['name']);
        $this->assertStringContainsString('raionul Soroca', $body['messages'][0]['content']);
        $this->assertStringContainsString('cu depozit', $body['messages'][0]['content']);
        // după pauză, răspunsul este retrimis neschimbat ca să continue căutarea
        $this->assertSame('server_tool_use', $this->sentBody(1)['messages'][1]['content'][0]['type']);
        $results = collect($this->sentBody(2)['messages'])->last()['content'];
        $this->assertSame(['toolu_a', 'toolu_b', 'toolu_c'], array_column($results, 'tool_use_id'));
        $this->assertTrue($results[1]['is_error']);

        // un om adaugă apoi prospectul în lista de email, cu temeiul ales
        $this->assertSame('created', app(Marketing::class)->addProspect($new, 'public_b2b', null));
        $this->assertDatabaseHas('mail_contacts', ['email' => 'office@tigla-soroca.md', 'segment' => 'acoperisuri', 'basis' => 'public_b2b', 'prospect_id' => $new->id]);
    }

    public function test_ai_prospecting_failure_is_recorded_and_does_not_run_when_off(): void
    {
        $p = app(AiProspector::class);
        $this->aiOn();
        $p->queue(['Cahul'], ['constructii'], null, null);
        $this->app->instance('ai.http', new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([
            new Response(400, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'credit balance too low']])),
        ]))]));
        $s = $p->runNext();
        $this->assertSame('failed', $s->status);
        $this->assertNotEmpty($s->error);

        // o cheie respinsă nu consumă coada: căutarea rămâne în așteptare, cu eroarea afișată
        $p->queue(['Orhei'], ['constructii'], null, null);
        $this->app->instance('ai.http', new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([
            new Response(401, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']])),
        ]))]));
        $s = $p->runNext();
        $this->assertSame('queued', $s->status);
        $this->assertStringContainsString('Cheia Claude API a fost respinsă', $s->error);
        Setting::put('ai', ['prospect_enabled' => false] + Setting::get('ai'));
        $this->assertNull($p->runNext());
        $this->assertSame('queued', ProspectSearch::query()->where('district', 'Orhei')->value('status'));
    }

    public function test_admin_pages_for_email_and_ai_open_and_save(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        foreach (['mail-settings' => 'Gazdă SMTP', 'ai-settings' => 'Cheie API', 'ai-prospecting' => 'Prospectarea AI este oprită', 'mail-contacts' => 'Active pe segmente', 'mail-campaigns' => 'Campanie nouă'] as $path => $text) {
            $this->get('/admin/'.$path)->assertOk()->assertSee($text);
        }
        \Livewire\Livewire::test(\App\Filament\Pages\MailSettings::class)
            ->set('data.host', 'mail.argento.test')->set('data.port', 465)->set('data.username', 'office@argento.test')->set('data.password', 'parola-din-panou')
            ->set('data.from_address', 'office@argento.test')->call('save')->assertHasNoErrors();
        $this->assertSame('mail.argento.test', Setting::get('smtp')['host']);
        $this->assertSame('parola-din-panou', MailSetup::password());
        $this->assertStringNotContainsString('parola-din-panou', (string) \App\Models\AuditLog::query()->where('action', 'settings.smtp')->latest('id')->first()?->toJson());
        // salvarea fără parolă păstrează parola existentă
        \Livewire\Livewire::test(\App\Filament\Pages\MailSettings::class)->set('data.port', 587)->call('save')->assertHasNoErrors();
        $this->assertSame('parola-din-panou', MailSetup::password());

        \Livewire\Livewire::test(\App\Filament\Pages\AiSettings::class)->set('data.api_key', 'sk-ant-din-panou')->set('data.chat_enabled', true)->set('data.prospect_enabled', true)->call('save')->assertHasNoErrors();
        $this->assertSame('sk-ant-din-panou', \App\Services\Ai\Claude::apiKey());
        $this->assertTrue(\App\Services\Ai\ShopAssistant::enabled());
        $this->get('/admin/ai-prospecting')->assertOk()->assertDontSee('Prospectarea AI este oprită')->assertSee('Caută firme cu AI');

        // agentul și contabila nu au acces la aceste pagini
        $this->actingAs($this->user('accountant'));
        foreach ([\App\Filament\Pages\AiSettings::class, \App\Filament\Pages\MailSettings::class, \App\Filament\Pages\AiProspecting::class, \App\Filament\Resources\MailCampaigns\MailCampaignsResource::class] as $class) {
            $this->assertFalse($class::canAccess());
        }
        $this->assertNotSame(200, $this->get('/admin/ai-settings')->status());
    }
}
