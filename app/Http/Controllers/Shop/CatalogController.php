<?php

namespace App\Http\Controllers\Shop;

use App\Domain\Catalog\SearchNormalizer;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomeBlock;
use App\Models\Product;
use App\Models\Variant;
use App\Services\PricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    private const PER_PAGE = 24;

    public function home()
    {
        return view('shop.home', [
            'blocks' => HomeBlock::query()->where('is_active', true)->orderBy('position')->get(),
            'categories' => Category::query()->whereNull('parent_id')->where('is_active', true)->with(['children', 'image'])->orderBy('position')->orderBy('name')->get(),
            'ownBrands' => Brand::query()->where('is_own_range', true)->with('logo')->get(),
            'brands' => Brand::query()->with('logo')->withCount(['products' => fn ($q) => $q->published()])->orderBy('name')->get(),
            'ownProducts' => Product::query()->published()->whereHas('brand', fn ($q) => $q->where('is_own_range', true))->with(['media', 'brand', 'variants'])->latest('id')->limit(12)->get(),
            'newProducts' => Product::query()->published()->with(['media', 'brand', 'variants'])->latest('id')->limit(12)->get(),
        ]);
    }

    /** Datele configuratorului de dimensiuni (prețuri de listă; prețul contractual se vede pe pagina produsului). */
    public function sizeFinder(\App\Services\SizeFinder $finder)
    {
        return response()->json($finder->index())->header('Cache-Control', 'public, max-age=300');
    }

    public function shop(Request $request)
    {
        return $this->listing($request, Product::query(), [
            'title' => 'Catalog produse', 'h1' => 'Catalog', 'canonical' => u('/magazin/'),
            'description' => 'Catalog Argento Metal Moldova: elemente de fixare, feronerie, scule și accesorii, cu prețuri în MDL.',
            'breadcrumbs' => [['Catalog', u('/magazin/')]],
        ]);
    }

    public function category(Request $request, string $path)
    {
        $path = trim($path, '/');
        $category = Category::query()->where('path', $path)->where('is_active', true)->first();
        if (! $category) {
            // adrese vechi cu alt părinte (ex. /consumabile/burghie/): 301 către categoria cu același slug final
            $slug = basename($path);
            $alt = Category::query()->where('slug', $slug)->where('is_active', true)->get();
            abort_unless($alt->count() === 1, 404);

            return redirect($alt->first()->url(), 301);
        }
        $chain = $category->ancestorsAndSelf();

        return $this->listing($request, Product::query()->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $category->subtreeIds())), [
            'title' => $category->seo_title ?: $category->name.' – prețuri în MDL',
            'h1' => $category->name,
            'description' => $category->seo_description ?: 'Cumpără '.mb_strtolower($category->name).' de la Argento Metal Moldova. Coduri de articol, dimensiuni și prețuri în MDL, livrare în Chișinău sau ridicare din depozit.',
            'canonical' => $category->url(),
            'breadcrumbs' => $chain->map(fn ($c) => [$c->name, $c->url()])->all(),
            'category' => $category,
            'children' => $category->children()->where('is_active', true)->get(),
            'intro' => $category->description,
        ]);
    }

    public function brand(Request $request, string $slug)
    {
        $brand = Brand::query()->where('slug', $slug)->firstOrFail();

        return $this->listing($request, Product::query()->where('brand_id', $brand->id), [
            'title' => $brand->seo_title ?: 'Produse '.$brand->name,
            'h1' => $brand->name,
            'description' => $brand->seo_description ?: 'Produse '.$brand->name.' distribuite în Republica Moldova de Argento Metal: coduri, dimensiuni și prețuri în MDL.',
            'canonical' => u('/brand/'.$brand->slug).'/',
            'breadcrumbs' => [['Mărci', u('/magazin/')], [$brand->name, u('/brand/'.$brand->slug).'/']],
            'brand' => $brand,
            'intro' => $brand->description,
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $tokens = SearchNormalizer::tokens($q);
        $query = Product::query();
        $exact = null;
        if ($tokens === []) {
            $query->whereRaw('1 = 0');
        } else {
            // cod exact (cu sau fără spații) => direct la produs
            $compact = mb_strtoupper(preg_replace('/\s+/', '', $q) ?? '');
            $exact = Variant::query()->where('is_active', true)->whereRaw("REPLACE(UPPER(sku), ' ', '') = ?", [$compact])->with('product')->first();
            // codul pentru Republica Moldova (373 în față) al aceluiași articol
            if (! $exact && str_starts_with($compact, '373') && strlen($compact) > 6) {
                $md = Variant::query()->where('is_active', true)->whereRaw("SUBSTRING(REPLACE(UPPER(sku), ' ', ''), 4) = ?", [substr($compact, 3)])->with('product')->limit(2)->get();
                $exact = $md->count() === 1 ? $md->first() : null;
            }
            if ($exact && $exact->product?->status === 'published' && ! $request->has('page')) {
                return redirect($exact->product->url().'#sku-'.rawurlencode((string) $exact->sku));
            }
            $this->applyTokens($query, $tokens);
        }

        return $this->listing($request, $query, [
            'title' => $q !== '' ? "Căutare: {$q}" : 'Căutare în catalog', 'h1' => $q !== '' ? "Rezultate pentru „{$q}”" : 'Căutare în catalog',
            'description' => 'Căutare în catalogul Argento după denumire, cod de articol sau dimensiuni.',
            'canonical' => u('/cautare/'), 'noindex' => true, 'search' => $q,
            'breadcrumbs' => [['Căutare', u('/cautare/')]],
        ]);
    }

    private function applyTokens(Builder $query, array $tokens): void
    {
        foreach ($tokens as $t) {
            // numerele simple se potrivesc ca termen întreg („40” nu găsește „140” sau „400”)
            preg_match('/^\d+(\.\d+)?$/', $t)
                ? $query->whereRaw("CONCAT(' ', search_text, ' ') LIKE ?", ['% '.$t.' %'])
                : $query->where('search_text', 'like', '%'.addcslashes($t, '%_\\').'%');
        }
    }

    /** Sugestii pentru caseta de căutare: categorii și produse, cu preț de listă. */
    public function suggest(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $tokens = SearchNormalizer::tokens($q);
        if (mb_strlen($q) < 2 || $tokens === []) {
            return response()->json(['categories' => [], 'products' => [], 'total' => 0]);
        }
        $query = Product::query()->published();
        $this->applyTokens($query, $tokens);
        $total = (clone $query)->count();
        $products = $query->with('media')->orderByRaw('name LIKE ? DESC', ['%'.addcslashes($q, '%_\\').'%'])->orderBy('name')->limit(6)->get()->map(function (Product $p) {
            $m = $p->media->first();
            $r = $m?->renditions['thumb'] ?? null;

            return [
                'name' => $p->name, 'url' => parse_url($p->url(), PHP_URL_PATH),
                'img' => $m && $m->status === 'ok' ? '/media/'.(($r['status'] ?? '') === 'ok' ? $r['path'] : $m->path) : null,
                'price' => $p->min_price_minor, 'from' => $p->min_price_minor !== $p->max_price_minor,
            ];
        });
        $cats = Category::query()->where('is_active', true)->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')->orderBy('name')->limit(4)->get()
            ->map(fn (Category $c) => ['name' => $c->name, 'url' => parse_url($c->url(), PHP_URL_PATH)]);

        return response()->json(['categories' => $cats, 'products' => $products, 'total' => $total]);
    }

    private function listing(Request $request, Builder $query, array $meta)
    {
        $query->published();
        $base = clone $query;

        // Filtre: numai mărcile și atributele care există în setul curent.
        $brandIds = (clone $base)->whereNotNull('brand_id')->distinct()->pluck('brand_id');
        $brands = isset($meta['brand']) ? collect() : Brand::query()->whereIn('id', $brandIds)->orderBy('name')->get();
        $attrs = DB::table('variant_attributes')
            ->whereIn('product_id', (clone $base)->select('products.id'))
            ->select('name', 'value', 'value_key', DB::raw('COUNT(DISTINCT product_id) as n'))
            ->groupBy('name', 'value', 'value_key')->get()->groupBy('name')
            ->filter(fn ($vals) => $vals->count() >= 2 && $vals->count() <= 60)
            ->map(fn ($vals) => $vals->sortBy('value', SORT_NATURAL)->values())
            ->take(6);

        $active = ['brand' => [], 'attr' => []];
        if ($sel = array_filter((array) $request->query('marca', []), 'is_string')) {
            $ids = $brands->whereIn('slug', $sel)->pluck('id');
            if ($ids->isNotEmpty()) {
                $query->whereIn('brand_id', $ids);
                $active['brand'] = $sel;
            }
        }
        foreach ((array) $request->query('a', []) as $name => $values) {
            $values = array_filter((array) $values, 'is_string');
            if (! isset($attrs[$name]) || $values === []) {
                continue;
            }
            $query->whereIn('products.id', DB::table('variant_attributes')->where('name', $name)->whereIn('value_key', $values)->select('product_id'));
            $active['attr'][$name] = $values;
        }

        match ($request->query('ordonare')) {
            'pret-crescator' => $query->orderByRaw('min_price_minor IS NULL, min_price_minor ASC'),
            'pret-descrescator' => $query->orderByRaw('max_price_minor IS NULL, max_price_minor DESC'),
            'noi' => $query->orderByDesc('products.id'),
            default => $query->orderBy('name'),
        };

        $products = $query->with(['media', 'brand', 'variants'])->paginate(self::PER_PAGE)->withQueryString()->withPath($meta['canonical']);
        $filtered = $active['brand'] !== [] || $active['attr'] !== [] || $request->filled('ordonare');
        $ctx = app(PricingService::class)->contextFor($request->user(), 'delivery');

        return view('shop.listing', $meta + [
            'baseUrl' => $meta['canonical'], 'products' => $products, 'filterBrands' => $brands, 'filterAttrs' => $attrs, 'active' => $active,
            // paginile filtrate/sortate nu se indexează; paginarea are canonical propriu
            'noindex' => ($meta['noindex'] ?? false) || $filtered,
            'canonical' => $meta['canonical'].($products->currentPage() > 1 && ! $filtered ? '?page='.$products->currentPage() : ''),
            'isB2b' => $ctx->companyId !== null,
            'contractPrices' => $ctx->companyId ? app(PricingService::class)->unitPrices($products->getCollection()->flatMap->variants, $ctx) : [],
        ]);
    }

    public function product(Request $request, string $slug)
    {
        $product = Product::query()->where('slug', $slug)->published()->with(['brand', 'media', 'variants.image', 'primaryCategory', 'categories'])->firstOrFail();
        $variants = $product->variants->where('is_active', true)->values();
        $ctx = app(PricingService::class)->contextFor($request->user(), 'delivery');
        $cat = $product->primaryCategory;

        return view('shop.product', [
            'product' => $product, 'variants' => $variants,
            'breadcrumbs' => array_merge($cat ? $cat->ancestorsAndSelf()->map(fn ($c) => [$c->name, $c->url()])->all() : [], [[$product->name, $product->url()]]),
            'isB2b' => $ctx->companyId !== null,
            'contractPrices' => $ctx->companyId ? app(PricingService::class)->unitPrices($variants, $ctx) : [],
            'related' => $cat ? Product::query()->published()->where('primary_category_id', $cat->id)->where('id', '!=', $product->id)->with(['media', 'brand', 'variants'])->limit(4)->get() : collect(),
        ]);
    }
}
