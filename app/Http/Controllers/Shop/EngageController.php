<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ChatLog;
use App\Models\MailContact;
use App\Services\Ai\Claude;
use App\Services\Ai\ShopAssistant;
use App\Services\Marketing;
use Illuminate\Http\Request;

/** Asistentul de chat și abonarea la emailuri. */
class EngageController extends Controller
{
    private const HISTORY_TURNS = 8;

    public function chat(Request $request, ShopAssistant $assistant)
    {
        abort_unless(ShopAssistant::enabled(), 404);
        $data = $request->validate(['mesaj' => ['required', 'string', 'max:1000']]);
        $message = trim($data['mesaj']);
        $limit = max(20, (int) (Claude::settings()['chat_daily_limit'] ?? 500));
        if (ChatLog::query()->where('created_at', '>=', now()->startOfDay())->count() >= $limit) {
            return response()->json(['raspuns' => 'Asistentul a atins limita de conversații pentru astăzi. Vă rugăm să ne contactați telefonic sau prin email.', 'limita' => true]);
        }
        $session = $request->session();
        $history = (array) $session->get('chat', []);
        $r = $assistant->reply($history, $message);
        if ($r['outcome'] === 'ok') {
            // între mesaje păstrăm doar textul ultimelor schimburi, în sesiunea vizitatorului
            $history[] = ['role' => 'user', 'content' => $message];
            $history[] = ['role' => 'assistant', 'content' => $r['text']];
            $session->put('chat', array_slice($history, -2 * self::HISTORY_TURNS));
        }
        ChatLog::query()->create(['session' => substr(hash('sha256', $session->getId()), 0, 32), 'question' => $message, 'answer' => $r['text'], 'tools' => $r['tools'],
            'outcome' => $r['outcome'], 'input_tokens' => $r['in'], 'output_tokens' => $r['out'], 'created_at' => now()]);

        return response()->json(['raspuns' => $r['text']]);
    }

    public function chatReset(Request $request)
    {
        $request->session()->forget('chat');

        return response()->json(['ok' => true]);
    }

    public function subscribe(Request $request, Marketing $marketing)
    {
        // câmp-capcană pentru roboți: oamenii nu îl văd și nu îl completează
        if ($request->filled('website')) {
            return back()->with('ok', 'Vă mulțumim. Verificați emailul pentru confirmare.');
        }
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'segment' => ['required', 'in:'.implode(',', array_keys(MailContact::SEGMENTS))],
            'acord' => ['accepted'],
        ], ['acord.accepted' => 'Bifați acordul pentru a primi emailuri.', 'email.*' => 'Introduceți o adresă de email validă.']);
        $marketing->subscribe($data['email'], $data['segment'], null, $request->ip());

        return back()->with('ok', 'Vă mulțumim. V-am trimis un email: deschideți legătura din el ca să confirmați abonarea.');
    }

    public function confirm(string $token, Request $request, Marketing $marketing)
    {
        $c = $marketing->confirm($token, $request->ip());
        abort_unless($c, 404);

        return view('shop.newsletter', ['state' => $c->status === 'active' ? 'confirmed' : 'unsubscribed', 'contact' => $c]);
    }

    public function unsubscribeForm(string $token)
    {
        $c = MailContact::query()->where('token', $token)->first();
        abort_unless($c, 404);

        return view('shop.newsletter', ['state' => $c->status === 'unsubscribed' ? 'unsubscribed' : 'ask', 'contact' => $c]);
    }

    public function unsubscribe(string $token, Marketing $marketing)
    {
        $c = $marketing->unsubscribe($token);
        abort_unless($c, 404);

        return view('shop.newsletter', ['state' => 'unsubscribed', 'contact' => $c]);
    }

    /** Pagina „Solicită ofertă”: aceeași cerere scurtă ca în butonul de contact rapid. */
    public function offerForm(Request $request)
    {
        $product = $request->filled('produs') ? \App\Models\Product::query()->published()->where('slug', (string) $request->query('produs'))->first(['id', 'name', 'slug']) : null;

        return view('shop.offer', ['product' => $product, 'sent' => session('offer_reference')]);
    }

    public function offerSubmit(Request $request)
    {
        $json = $request->expectsJson();
        if ($request->filled('website')) { // câmp-capcană pentru roboți: răspundem ca la o cerere reușită, fără să salvăm
            return $json ? response()->json(['ok' => true, 'reference' => null]) : go('/solicita-oferta/');
        }
        $data = $request->validate([
            'type' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\OfferRequest::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'company_name' => ['nullable', 'string', 'max:190'],
            'district' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'product_id' => ['nullable', 'integer'],
            'page_url' => ['nullable', 'string', 'max:255'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Scrieți numele dumneavoastră.', 'phone.required' => 'Scrieți un număr de telefon la care vă putem suna.',
            'phone.regex' => 'Numărul de telefon nu pare corect. Exemplu: +373 61 234 567.', 'message.required' => 'Scrieți ce produse și ce cantități vă interesează.',
            'message.min' => 'Scrieți ce produse și ce cantități vă interesează.', 'consent.accepted' => 'Avem nevoie de acordul dumneavoastră ca să vă putem contacta.',
        ]);
        $type = $data['type'] ?? 'oferta';
        if ($type === 'mostre' && blank($data['company_name'] ?? null)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['company_name' => 'Mostrele se trimit firmelor. Scrieți denumirea firmei.']);
        }
        $product = ! empty($data['product_id']) ? \App\Models\Product::query()->published()->find($data['product_id'], ['id', 'name']) : null;
        $page = (string) ($data['page_url'] ?? '');
        $req = \App\Models\OfferRequest::query()->create([
            'reference' => 'OF-'.now('Europe/Chisinau')->format('ymd').'-'.strtoupper(\Illuminate\Support\Str::random(5)),
            'type' => $type, 'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'company_name' => $data['company_name'] ?? null,
            'district' => $data['district'] ?? null, 'message' => $data['message'], 'product_id' => $product?->id,
            'page_url' => str_starts_with($page, '/') && ! str_starts_with($page, '//') ? $page : null, 'consent_at' => now(),
        ]);
        // anunțăm echipa; în staging emailul este doar înregistrat, nu expediat
        $co = \App\Models\Setting::get('company', []);
        if ($to = ($co['orders_email'] ?? null) ?: ($co['email'] ?? null)) {
            $rows = ['Tip' => \App\Models\OfferRequest::TYPES[$type], 'Nume' => $req->name, 'Telefon' => $req->phone, 'Email' => $req->email, 'Firmă' => $req->company_name, 'Raion' => $req->district, 'Produs' => $product?->name, 'Mesaj' => $req->message];
            $body = '<p>Cerere nouă din butonul de contact rapid: <strong>'.e($req->reference).'</strong></p><table>';
            foreach (array_filter($rows) as $k => $v) {
                $body .= '<tr><th align="left" valign="top" style="padding:2px 12px 2px 0">'.e($k).'</th><td>'.nl2br(e($v)).'</td></tr>';
            }
            $mail = \App\Models\OutboxEmail::query()->create(['to' => $to, 'subject' => 'Cerere de '.($type === 'mostre' ? 'mostre' : 'ofertă').' '.$req->reference.' · '.$req->name, 'body' => $body.'</table>', 'template' => 'offer_request', 'related_type' => \App\Models\OfferRequest::class, 'related_id' => $req->id]);
            app(\App\Services\Mailer::class)->send($mail);
        }

        return $json ? response()->json(['ok' => true, 'reference' => $req->reference]) : go('/solicita-oferta/')->with('offer_reference', $req->reference);
    }
}
