<?php

namespace Tests;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyTerms;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function variant(int $priceMinor = 10000, array $attrs = [], ?Category $category = null): Variant
    {
        $n = Str::lower(Str::random(8));
        $brand = Brand::query()->firstOrCreate(['slug' => 'test'], ['name' => 'Test']);
        $p = Product::query()->create(['type' => 'simple', 'name' => 'Produs '.$n, 'slug' => 'produs-'.$n, 'brand_id' => $brand->id, 'status' => 'published', 'primary_category_id' => $category?->id]);
        if ($category) {
            $p->categories()->attach($category->id);
        }
        $v = Variant::query()->create(array_merge(['product_id' => $p->id, 'sku' => 'T'.strtoupper($n), 'unit' => 'buc', 'price_minor' => $priceMinor, 'regular_price_minor' => $priceMinor, 'min_qty' => 1, 'qty_step' => 1], $attrs));
        $p->rebuildSearchText();
        $p->refreshPriceRange();

        return $v;
    }

    protected function category(string $name, ?Category $parent = null): Category
    {
        $slug = Str::slug($name).'-'.Str::lower(Str::random(4));

        return Category::query()->create(['name' => $name, 'slug' => $slug, 'path' => ($parent ? $parent->path.'/' : '').$slug, 'depth' => $parent ? $parent->depth + 1 : 0, 'parent_id' => $parent?->id]);
    }

    protected function user(string $role = 'customer', ?Company $company = null): User
    {
        $u = new User(['name' => 'Utilizator '.$role, 'email' => Str::lower(Str::random(10)).'@example.test', 'password' => 'parola-de-test-123', 'phone' => '+37360000000']);
        $u->role = $role;
        $u->company_id = $company?->id;
        $u->is_active = true;
        $u->save();

        return $u;
    }

    /** @return array{0: Company, 1: Outlet, 2: User} firmă aprobată, un punct, un administrator de firmă */
    protected function company(string $idno, array $attrs = []): array
    {
        $c = Company::query()->create(array_merge(['idno' => $idno, 'name' => 'Firma '.$idno, 'status' => 'approved'], $attrs));
        $o = Outlet::query()->create(['company_id' => $c->id, 'name' => 'Magazin central', 'district' => 'Chișinău', 'locality_name' => 'Chișinău', 'street' => 'str. Test 1']);

        return [$c, $o, $this->user('b2b_admin', $c)];
    }

    protected function terms(Company $c, array $attrs = [], array $categoryBp = []): CompanyTerms
    {
        $t = CompanyTerms::query()->create(array_merge(['company_id' => $c->id, 'version' => ($c->terms()->max('version') ?? 0) + 1, 'status' => 'approved', 'payment_term_days' => 30], $attrs));
        foreach ($categoryBp as $catId => $bp) {
            $t->discounts()->create(['category_id' => $catId, 'percent_bp' => $bp]);
        }

        return $t;
    }

    protected function checkoutData(array $over = []): array
    {
        return array_merge([
            'idempotency_key' => (string) Str::uuid(), 'delivery_method' => 'delivery', 'payment_method' => 'cod',
            'customer_name' => 'Ion Popescu', 'customer_phone' => '+373 60 123 456', 'customer_email' => 'ion@example.test',
            'district' => 'Chișinău', 'locality_name' => 'Chișinău', 'street' => 'str. Uzinelor 1', 'accept_terms' => '1',
        ], $over);
    }
}
