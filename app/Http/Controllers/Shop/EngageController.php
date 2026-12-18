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
}
