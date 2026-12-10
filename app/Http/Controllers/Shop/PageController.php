<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PartnerRequest;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    /** Pagina de livrare se generează din aceleași reguli ca și calculul din coș. */
    public function delivery(ShippingService $shipping)
    {
        return view('shop.delivery', [
            'rules' => $shipping->rules(),
            'zones' => ShippingZone::query()->where('is_active', true)->with(['localities' => fn ($q) => $q->orderBy('name')])->get(),
            'company' => Setting::get('company', []),
            'bank' => Setting::get('bank_transfer', []),
        ]);
    }

    public function contact()
    {
        return view('shop.contact', ['company' => Setting::get('company', []), 'zones' => ShippingZone::query()->where('is_active', true)->get()]);
    }

    public function about()
    {
        return view('shop.about', ['company' => Setting::get('company', []), 'page' => Page::query()->where('slug', 'despre-argento')->where('is_published', true)->first()]);
    }

    public function partner(Request $request, ?string $lang = null)
    {
        $lang = $lang === 'ru' ? 'ru' : 'ro';

        return view('shop.partner', ['t' => config("partner_form.{$lang}"), 'lang' => $lang, 'districts' => config('moldova.districts'), 'company' => Setting::get('company', []), 'reference' => session('partner_reference')]);
    }

    public function partnerSubmit(Request $request)
    {
        if ($request->filled('company_website_check')) { // câmp-capcană pentru roboți
            return go('/parteneriat/');
        }
        $lang = $request->input('language') === 'ru' ? 'ru' : 'ro';
        $data = $request->validate([
            'business_type' => ['required', Rule::in(['magazin_constructii', 'magazin_feronerie', 'distribuitor', 'constructii', 'confectii_metalice', 'altele'])],
            'company_name' => ['required', 'string', 'max:190'],
            'legal_form' => ['nullable', 'string', 'max:32'],
            'fiscal_code' => ['nullable', 'string', 'regex:/^[0-9]{13}$/'],
            'years_active' => ['nullable', 'string', 'max:32'],
            'district' => ['required', 'string', 'max:120'],
            'locality' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'stores_count' => ['nullable', 'integer', 'min:0', 'max:999'],
            'website' => ['nullable', 'string', 'max:255'],
            'sales_channels' => ['nullable', 'array'], 'sales_channels.*' => ['string', 'max:32'],
            'product_interests' => ['required', 'array', 'min:1'], 'product_interests.*' => ['string', 'max:32'],
            'partnership_type' => ['required', 'string', 'max:64'],
            'monthly_volume' => ['nullable', 'string', 'max:64'],
            'needs_display' => ['nullable', 'boolean'],
            'current_suppliers' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_role' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{8,20}$/'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['nullable', 'string', 'max:2000'],
            'source' => ['nullable', 'string', 'max:64'],
            'consent' => ['accepted'],
        ], ['fiscal_code.regex' => $lang === 'ru' ? 'IDNO состоит из 13 цифр.' : 'IDNO are 13 cifre.']);
        unset($data['consent']);
        $req = PartnerRequest::query()->create($data + [
            'reference' => 'AP-'.now('Europe/Chisinau')->format('ymd').'-'.strtoupper(Str::random(5)),
            'locale' => $lang, 'needs_display' => $request->boolean('needs_display'), 'consent_at' => now(),
        ]);

        return go($lang === 'ru' ? '/parteneriat/ru/' : '/parteneriat/')->with('partner_reference', $req->reference);
    }

    /** Orice altă adresă: întâi redirecționările individuale, apoi paginile administrabile, apoi 404. */
    public function fallback(Request $request)
    {
        $path = Redirect::normalize($request->getPathInfo());
        if ($r = Redirect::query()->where('from_hash', hash('sha256', $path))->first()) {
            Redirect::query()->whereKey($r->id)->update(['hits' => $r->hits + 1, 'last_hit_at' => now()]);

            return str_starts_with($r->to_path, '/') ? go($r->to_path, $r->code) : redirect()->away($r->to_path, $r->code);
        }
        $page = Page::query()->where('slug', trim($path, '/'))->where('is_published', true)->first();
        abort_unless($page, 404);

        return view('shop.page', ['page' => $page]);
    }
}
