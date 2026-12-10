<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyTerms;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Variant;
use App\Services\ApprovalService;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Date demonstrative pentru staging: firme fictive (IDNO-uri evident de test), utilizatori pe roluri și comenzi
 * în stările care trebuie arătate la recepție. Refuză să ruleze în afara modului staging.
 */
class DemoData extends Command
{
    protected $signature = 'argento:demo {--password= : parola comună a conturilor demonstrative (minimum 10 caractere)}';

    protected $description = 'Creează date demonstrative (numai în staging)';

    public function handle(OrderService $orders, ApprovalService $approvals): int
    {
        if (! config('argento.staging')) {
            $this->error('Datele demonstrative se creează numai în staging (ARGENTO_STAGING=true).');

            return self::FAILURE;
        }
        $password = (string) $this->option('password');
        if (strlen($password) < 10) {
            $this->error('Indicați --password= cu minimum 10 caractere.');

            return self::FAILURE;
        }
        $v1 = Variant::query()->where('sku', '119MSTCLD160')->first();
        $v2 = Variant::query()->where('sku', '119MSTDDS125')->first();
        if (! $v1 || ! $v2) {
            $this->error('Importați întâi catalogul (argento:import-catalog).');

            return self::FAILURE;
        }
        $mk = function (string $email, string $name, string $role, ?Company $c = null) use ($password): User {
            $u = User::query()->firstOrNew(['email' => $email]);
            $u->fill(['name' => $name, 'password' => $password, 'phone' => '+373 60 000 000']);
            $u->role = $role;
            $u->company_id = $c?->id;
            $u->is_active = true;
            $u->save();

            return $u;
        };
        $admin = $mk('admin@demo.argento.test', 'Administrator Demo', 'admin');
        $mk('contabil@demo.argento.test', 'Contabilă Demo', 'accountant');
        $agent = $mk('agent@demo.argento.test', 'Agent Demo', 'agent');
        $mk('client@demo.argento.test', 'Client Retail Demo', 'customer');

        $firms = [];
        foreach ([['1000000000017', 'Demo Construct SRL', 'P-DEMO-001'], ['1000000000025', 'Demo Feronerie SRL', null]] as [$idno, $name, $onec]) {
            $c = Company::query()->firstOrCreate(['idno' => $idno], ['name' => $name, 'status' => 'approved', 'onec_partner_id' => $onec, 'agent_id' => $agent->id, 'pickup_wholesale' => true]);
            $o1 = Outlet::query()->firstOrCreate(['company_id' => $c->id, 'name' => 'Magazin Botanica'], ['district' => 'Chișinău', 'locality_name' => 'Chișinău', 'street' => 'bd. Dacia 1']);
            $o2 = Outlet::query()->firstOrCreate(['company_id' => $c->id, 'name' => 'Magazin Ialoveni'], ['district' => 'Ialoveni', 'locality_name' => 'Ialoveni', 'street' => 'str. Alexandru cel Bun 2']);
            $slug = Str::before(Str::slug($name), '-srl');
            $owner = $mk("patron@{$slug}.test", "Patron {$name}", 'b2b_admin', $c);
            $manager = $mk("magazin@{$slug}.test", "Responsabil {$o2->name}", 'b2b_buyer', $c);
            $manager->outlets()->sync([$o2->id]);
            if (! $c->terms()->exists()) {
                $t = CompanyTerms::query()->create(['company_id' => $c->id, 'version' => 1, 'status' => 'draft', 'payment_term_days' => 45, 'proposed_by' => $agent->id,
                    'justification' => 'Date demonstrative: stand instalat, comenzi lunare.', 'valid_from' => now()->toDateString()]);
                $cat = $v1->product->categories()->first() ?? Category::query()->first();
                $t->discounts()->create(['category_id' => $cat->id, 'percent_bp' => 700]);
                $approvals->submitTerms($t, $agent);
                if ($onec) { // prima firmă are condiții aprobate; a doua rămâne „în așteptare” pentru demonstrația de aprobare
                    $approvals->decideTerms($t->refresh(), $admin, 'approved', null);
                }
            }
            $firms[] = [$c, $o1, $o2, $owner];
        }

        if (! Order::query()->where('customer_name', 'like', '%(demo)')->exists()) {
            $base = ['delivery_method' => 'delivery', 'payment_method' => 'cod', 'customer_name' => 'Ion Popescu (demo)', 'customer_phone' => '+373 60 000 001',
                'customer_email' => 'ion@demo.argento.test', 'district' => 'Chișinău', 'locality_name' => 'Chișinău', 'street' => 'str. Demo 1'];
            $orders->place($base + ['idempotency_key' => 'demo-1', 'items' => [$v1->id => $v1->min_qty, $v2->id => $v2->min_qty]], null);
            $orders->place(array_merge($base, ['idempotency_key' => 'demo-2', 'district' => 'Cahul', 'locality_name' => 'Cahul', 'items' => [$v1->id => $v1->min_qty * 2]]), null);
            [$c, $o1, , $owner] = $firms[0];
            $orders->place(['idempotency_key' => 'demo-3', 'delivery_method' => 'delivery', 'payment_method' => 'term', 'outlet_id' => $o1->id,
                'customer_name' => $owner->name.' (demo)', 'customer_phone' => '+373 60 000 002', 'customer_email' => $owner->email,
                'district' => $o1->district, 'locality_name' => $o1->locality_name, 'street' => $o1->street, 'items' => [$v1->id => $v1->min_qty * 4]], $owner, $c);
        }
        $this->info('Date demonstrative create. Conturi: admin@ / contabil@ / agent@ / client@demo.argento.test, patron@demo-construct.test, magazin@demo-construct.test, patron@demo-feronerie.test.');

        return self::SUCCESS;
    }
}
