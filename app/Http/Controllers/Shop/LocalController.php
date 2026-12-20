<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LocalPage;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\ShippingService;

/**
 * Paginile locale: „Livrare în …” pentru fiecare raion și municipiu, în română și rusă.
 * Condițiile de transport afișate sunt calculate din regulile reale, nu scrise de mână.
 */
class LocalController extends Controller
{
    public function hub(ShippingService $shipping, string $lang = 'ro')
    {
        return view('shop.local-hub', ['lang' => $lang, 'regions' => LocalPage::published(), 'rules' => $shipping->rules(),
            'zones' => ShippingZone::query()->where('is_active', true)->get(), 'company' => Setting::get('company', [])]);
    }

    public function hubRu(ShippingService $shipping)
    {
        return $this->hub($shipping, 'ru');
    }

    public function show(string $slug, ShippingService $shipping, string $lang = 'ro')
    {
        $regions = LocalPage::published();
        abort_unless(isset($regions[$slug]), 404);
        $r = $regions[$slug];
        // zonele cu tarif fix care au localități în acest raion; fără ele, transportul se ofertează
        $zones = ShippingZone::query()->where('is_active', true)
            ->with(['localities' => fn ($q) => $q->where('district', $r['district'])->orderBy('name')])
            ->whereHas('localities', fn ($q) => $q->where('district', $r['district']))->orderBy('fee_minor')->get();
        $keys = array_keys($regions);
        $i = array_search($slug, $keys, true);
        $near = array_values(array_filter([$keys[$i - 1] ?? null, $keys[$i + 1] ?? null, $slug !== 'chisinau' ? 'chisinau' : null, $slug !== 'balti' ? 'balti' : null]));

        return view('shop.local', [
            'lang' => $lang, 'slug' => $slug, 'r' => $r, 'zones' => $zones, 'rules' => $shipping->rules(), 'company' => Setting::get('company', []),
            'note' => LocalPage::query()->where('slug', $slug)->value($lang === 'ru' ? 'note_ru' : 'note_ro'),
            'categories' => Category::query()->whereNull('parent_id')->where('is_active', true)->with('image')->orderBy('position')->orderBy('name')->get(),
            'products' => Product::query()->published()->with(['media', 'brand', 'variants'])->latest('id')->limit(10)->get(),
            'near' => array_unique($near), 'regions' => $regions,
        ]);
    }

    public function showRu(string $slug, ShippingService $shipping)
    {
        return $this->show($slug, $shipping, 'ru');
    }

    /** Rezumat al site-ului pentru asistenții AI care citesc pagini web (convenția llms.txt). */
    public function llms(ShippingService $shipping)
    {
        $co = Setting::get('company', []);
        $rules = $shipping->rules();
        $money = fn (int $m) => \App\Domain\Support\Money::format($m);
        $l = ['# '.($co['name'] ?? 'Argento Metal SRL').' (argento.md)', '',
            '> Magazin online și distribuitor din Republica Moldova: feronerie pentru construcții, șuruburi și elemente de fixare, conectori pentru lemn, accesorii pentru acoperișuri, porți și garduri, scule și echipamente de protecție. Vinde persoanelor fizice și firmelor (B2B). Prețuri în lei moldovenești (MDL).', '',
            '## Date de contact',
            '- Adresă și depozit: '.($co['address'] ?? ''), '- Telefon: '.($co['phone'] ?? ''), '- Email: '.($co['email'] ?? ''), '',
            '## Livrare în Republica Moldova'];
        foreach (ShippingZone::query()->where('is_active', true)->orderBy('fee_minor')->get() as $z) {
            $l[] = '- '.$z->name.': '.$money($z->fee_minor);
        }
        $l[] = '- Transport gratuit în zonele de mai sus pentru comenzi cu marfă peste '.$money($rules->freeThresholdMinor).'.';
        $l[] = '- Ridicare din depozitul din Chișinău: '.($rules->pickupFeeMinor === 0 ? 'gratuit' : $money($rules->pickupFeeMinor)).'.';
        $l[] = '- Celelalte localități din Republica Moldova: costul transportului se comunică după plasarea comenzii, iar comanda devine fermă după ce clientul îl acceptă.';
        $l[] = '- Pagini pe raioane: '.LocalPage::hubUrl();
        array_push($l, '', '## Pagini principale',
            '- [Catalog]('.u('/magazin/').')', '- [Livrare și plată]('.u('/plata-si-livrare/').')', '- [Livrare în toată Moldova]('.LocalPage::hubUrl().')',
            '- [Parteneriat pentru firme (B2B)]('.u('/parteneriat/').'): prețuri pentru firme și plată la termen, după aprobare', '- [Solicită o ofertă]('.u('/solicita-oferta/').'): cerere rapidă de preț sau de mostre', '- [Contact]('.u('/contact/').')', '', '## Categorii');
        foreach (Category::query()->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('name')->get() as $c) {
            $l[] = '- ['.$c->name.']('.$c->url().')';
        }

        return response(implode("\n", $l)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** Pagina „Calitate”: publică doar după confirmarea administratorului; până atunci o vede numai el, ca ciornă. */
    public function quality()
    {
        $d = \App\Support\Quality::data();
        $admin = auth()->user()?->role === 'admin';
        abort_unless($d['published'] || $admin, 404);

        return view('shop.quality', ['d' => $d, 'draft' => ! $d['published'],
            'categories' => Category::query()->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('name')->limit(8)->get()]);
    }
}
