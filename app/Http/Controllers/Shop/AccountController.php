<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use App\Models\Variant;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return view('shop.auth');
        }

        return view('shop.account', [
            'user' => $user,
            'orders' => Order::query()->where('user_id', $user->id)->whereNull('company_id')->latest('id')->limit(30)->get(),
            'addresses' => $user->addresses()->get(),
            'districts' => config('moldova.districts'),
        ]);
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($cred + ['is_active' => true], $request->boolean('remember'))) {
            AuditLog::record('auth.failed', null, null, ['email' => $cred['email']]);

            return back()->withErrors(['email' => 'Email sau parolă incorecte.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('auth.login', $user);
        // rolurile interne privilegiate se autentifică prin panou, cu al doilea factor
        if (in_array($user->role, ['admin', 'accountant'], true)) {
            Auth::logout();
            $request->session()->invalidate();

            return go('/admin/login');
        }

        return redirect()->intended(u(match ($user->role) {
            'agent' => '/agent/', 'b2b_buyer', 'b2b_admin' => '/portal/', default => '/contul-meu/'
        }));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/'],
            'password' => ['required', 'confirmed', Password::min(10)],
            'accept_privacy' => ['accepted'],
        ], [], ['name' => 'nume', 'phone' => 'telefon', 'password' => 'parolă', 'accept_privacy' => 'politica de confidențialitate']);
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password']]);
        $user->role = 'customer';
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();

        return go('/contul-meu/')->with('ok', 'Contul a fost creat.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return go('/');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:120'], 'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/']]);
        $request->user()->update($data);

        return back()->with('ok', 'Datele au fost salvate.');
    }

    public function saveAddress(Request $request)
    {
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/'],
            'district' => ['required', 'string', 'max:120'], 'locality_name' => ['required', 'string', 'max:160'], 'street' => ['required', 'string', 'max:255'],
        ]);
        $user = $request->user();
        $first = $user->addresses()->count() === 0;
        $user->addresses()->create($data + ['is_default' => $first]);

        return back()->with('ok', 'Adresa a fost adăugată.');
    }

    public function deleteAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return back()->with('ok', 'Adresa a fost ștearsă.');
    }

    /** Repetarea comenzii: articolele intră în coș, iar prețul și stocul se recalculează la zi. */
    public function reorder(Request $request, Order $order, CartService $cart)
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id && ($order->company_id === null || $order->company_id === $user->company_id), 404);
        $notes = [];
        foreach ($order->items as $item) {
            $v = $item->variant_id ? Variant::query()->with('product')->find($item->variant_id) : null;
            if (! $v || ! $v->isSellable() || $v->product?->status !== 'published') {
                $notes[] = "{$item->sku} ({$item->name}) nu mai este disponibil și nu a fost adăugat.";

                continue;
            }
            if ($n = $cart->set($v, $item->qty, add: true)) {
                $notes[] = $n;
            }
            if ((int) $v->price_minor !== (int) $item->list_unit_minor) {
                $notes[] = "Prețul de listă pentru {$v->sku} s-a schimbat față de comanda {$order->number}.";
            }
        }

        return go('/cos/')->with('ok', 'Articolele din comanda '.$order->number.' au fost adăugate. Prețurile și disponibilitatea sunt cele de azi.')->with('notes', $notes);
    }
}
