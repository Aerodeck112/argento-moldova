<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\Mailer;
use App\Services\OrderService;
use App\Services\QuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cart, private readonly QuoteService $quotes, private readonly OrderService $orders) {}

    public function show(Request $request)
    {
        $qty = $this->cart->quantities();
        if ($qty === []) {
            return go('/cos/');
        }
        $user = $request->user();
        if ($user?->isB2b()) {
            return go('/portal/comanda/'); // firmele comandă prin portal, cu punct de vânzare și aprobare
        }
        $method = old('delivery_method', $request->query('livrare', 'delivery')) === 'pickup' ? 'pickup' : 'delivery';
        $district = old('district', $request->query('raion', $user?->addresses()->where('is_default', true)->value('district')));
        $locality = old('locality_name', $request->query('localitate', $user?->addresses()->where('is_default', true)->value('locality_name')));

        return view('shop.checkout', [
            'quote' => $this->quotes->quote($user, $qty, $method, $district, $locality),
            'method' => $method, 'district' => $district, 'locality' => $locality,
            'payments' => $this->orders->paymentMethods($user),
            'bank' => Setting::get('bank_transfer', []),
            'districts' => config('moldova.districts'),
            'localities' => Locality::query()->orderBy('name')->get(['district', 'name']),
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
            'addresses' => $user ? $user->addresses()->get() : collect(),
            'company' => Setting::get('company', []),
        ]);
    }

    /** Recalculare fără JS obligatoriu: aceeași pagină, cu livrarea/localitatea alese. */
    public function quote(Request $request)
    {
        $qty = $this->cart->quantities();
        $method = $request->input('delivery_method') === 'pickup' ? 'pickup' : 'delivery';
        $q = $this->quotes->quote($request->user(), $qty, $method, $request->input('district'), $request->input('locality_name'));

        return response()->json([
            'html' => view('shop.partials.summary', ['quote' => $q, 'method' => $method])->render(),
            'priced' => $q['shipping']->isPriced(),
        ]);
    }

    public function place(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'delivery_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer'])],
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'district' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:120'],
            'locality_name' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:160'],
            'street' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'accept_terms' => ['accepted'],
        ], [], ['customer_name' => 'nume', 'customer_phone' => 'telefon', 'customer_email' => 'email', 'district' => 'raion', 'locality_name' => 'localitate', 'street' => 'adresă', 'accept_terms' => 'termeni și condiții']);

        $user = $request->user();
        abort_if($user?->isB2b(), 403);
        $order = $this->orders->place($data + ['channel' => 'web', 'items' => $this->cart->quantities(), 'locale' => app()->getLocale()], $user);
        $this->cart->clear();

        return redirect($order->trackUrl().'/?nou=1');
    }

    public function track(Request $request, string $token)
    {
        $order = Order::query()->where('public_token', $token)->with(['items', 'events' => fn ($q) => $q->where('is_public', true)])->firstOrFail();

        return view('shop.order', [
            'order' => $order, 'fresh' => $request->boolean('nou'),
            'bankBlock' => $order->payment_method === 'bank_transfer' ? app(Mailer::class)->bankBlock($order) : null,
            'company' => Setting::get('company', []),
        ]);
    }

    public function acceptQuote(string $token)
    {
        $order = Order::query()->where('public_token', $token)->firstOrFail();
        $this->orders->acceptShippingQuote($order);

        return redirect($order->trackUrl().'/')->with('ok', 'Ați acceptat costul transportului. Comanda merge mai departe.');
    }

    public function trackForm(Request $request)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate(['number' => ['required', 'string', 'max:24'], 'phone' => ['required', 'string', 'max:32']]);
            $digits = preg_replace('/\D/', '', $data['phone']);
            $order = Order::query()->where('number', strtoupper(trim($data['number'])))->first();
            // aceeași eroare pentru „nu există” și „telefon greșit”, ca să nu divulgăm existența comenzii
            if (! $order || strlen($digits) < 6 || ! str_ends_with(preg_replace('/\D/', '', $order->customer_phone), substr($digits, -8))) {
                return back()->withErrors(['number' => 'Nu am găsit o comandă cu aceste date.'])->withInput();
            }

            return redirect($order->trackUrl().'/');
        }

        return view('shop.track');
    }
}
