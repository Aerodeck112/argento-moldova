<?php

namespace Database\Seeders;

use App\Models\HomeBlock;
use App\Models\Locality;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Models\Warehouse;
use App\Services\ShippingService;
use Illuminate\Database\Seeder;

/** Configurarea inițială. Rulează idempotent: nu suprascrie ce a modificat administratorul. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Date publice preluate de pe argento.md (subsol și pagina de livrare).
            'company' => [
                'name' => 'Argento Metal SRL', 'address' => 'Str. Uzinelor nr. 199/1, Chișinău, Republica Moldova',
                'phone' => '+373 61206767', 'email' => 'office@argento.md', 'orders_email' => null,
                'schedule' => null, 'idno' => null, 'lat' => null, 'lng' => null,
            ],
            'shipping' => ['free_threshold_minor' => 3000000, 'threshold_inclusive' => false, 'pickup_fee_minor' => 0],
            'payments' => ['cod_enabled' => true],
            // Transferul bancar rămâne blocat până când contabilitatea completează și validează datele.
            'bank_transfer' => ['enabled' => false, 'beneficiary' => '', 'idno' => '', 'bank' => '', 'iban' => '', 'validated_by' => null],
            // Praguri angro (ridicare din depozit): procentele se completează de beneficiar; inactive până la decizie.
            'wholesale_thresholds' => [
                'active' => false, 'inclusive' => true, 'basis' => 'per_order', 'stacking' => 'cumulative',
                'tiers' => [['min_minor' => 2000000, 'bp' => null], ['min_minor' => 5000000, 'bp' => null], ['min_minor' => 10000000, 'bp' => null]],
            ],
            'stock' => ['max_age_minutes' => 180, 'stale_policy' => 'verify'],
        ];
        foreach ($defaults as $k => $v) {
            if (Setting::query()->find($k) === null) {
                Setting::put($k, $v);
            }
        }

        $ch = ShippingZone::query()->firstOrCreate(['code' => 'chisinau'], ['name' => 'Municipiul Chișinău', 'fee_minor' => 10000]);
        ShippingZone::query()->firstOrCreate(['code' => 'adiacent'], ['name' => 'Zona adiacentă municipiului Chișinău', 'fee_minor' => 25000]);
        foreach (config('moldova.chisinau_municipality') as $name) {
            Locality::query()->firstOrCreate(
                ['key' => \App\Domain\Shipping\ShippingRules::localityKey($name, 'Chișinău')],
                ['district' => 'Chișinău', 'name' => $name, 'shipping_zone_id' => $ch->id],
            );
        }
        Warehouse::query()->firstOrCreate(['code' => 'DEP-CHISINAU'], ['name' => 'Depozit Chișinău, str. Uzinelor 199/1', 'is_pickup_point' => true]);

        if (MenuItem::query()->count() === 0) {
            foreach ([['header', 'Catalog', '/magazin/'], ['header', 'Livrare și plată', '/plata-si-livrare/'], ['header', 'Devino partener', '/parteneriat/'], ['header', 'Despre noi', '/despre-noi/'], ['header', 'Contact', '/contact/'],
                ['footer', 'Termeni și condiții', '/termeni-si-conditii/'], ['footer', 'Politica de confidențialitate', '/politica-de-confidentialitate/'], ['footer', 'Politica de cookie', '/politica-de-cookie/'], ['footer', 'Urmărire comandă', '/urmarire-comanda/']] as $i => [$menu, $label, $url]) {
                MenuItem::query()->create(['menu' => $menu, 'label' => $label, 'url' => $url, 'position' => $i]);
            }
        }
        if (HomeBlock::query()->count() === 0) {
            foreach ([['slider', 'Slider prima pagină', ['slides' => HomeBlock::defaultSlides()]],
                ['categories', 'Categorii', null], ['new_products', 'Produse noi în catalog', null],
                ['configurator', 'Găsește piesa după dimensiune', ['text' => 'Alege tipul, diametrul și lungimea. Desenul se schimbă odată cu dimensiunea, iar dedesubt apar variantele din catalog, cu cod și preț.']], ['own_brand', 'Gama proprie', null], ['brands', 'Mărci distribuite', null],
                ['partner_cta', 'Ai un magazin sau o firmă de construcții?', ['text' => 'Prețuri B2B, standuri de prezentare și reprezentant dedicat.']]] as $i => [$type, $title, $data]) {
                HomeBlock::query()->create(['type' => $type, 'title' => $title, 'data' => $data, 'position' => $i]);
            }
        }

        app(ShippingService::class)->publish('Reguli inițiale (propunere, de validat)');
    }
}
