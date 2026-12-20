<?php

use App\Http\Controllers\Shop\AccountController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\EngageController;
use App\Http\Controllers\Shop\LocalController;
use App\Http\Controllers\Shop\PageController;
use App\Http\Controllers\Shop\SeoController;
use Illuminate\Support\Facades\Route;

// --- Magazin public (adresele WooCommerce existente sunt păstrate) ---
Route::get('/', [CatalogController::class, 'home']);
Route::get('/magazin', [CatalogController::class, 'shop']);
Route::get('/configurator/dimensiuni.json', [CatalogController::class, 'sizeFinder'])->middleware('throttle:60,1,w1');
Route::get('/categorie-produs/{path}', [CatalogController::class, 'category'])->where('path', '[a-z0-9\-/]+');
Route::get('/brand/{slug}', [CatalogController::class, 'brand']);
Route::get('/produs/{slug}', [CatalogController::class, 'product']);
Route::get('/cautare/sugestii.json', [CatalogController::class, 'suggest'])->middleware('throttle:120,1,w2');
Route::get('/cautare', [CatalogController::class, 'search']);

Route::get('/cos', [CartController::class, 'show']);
Route::post('/cos/adauga', [CartController::class, 'add'])->middleware('throttle:60,1,w3');
Route::post('/cos/actualizeaza', [CartController::class, 'update']);

Route::get('/finalizare', [CheckoutController::class, 'show']);
Route::post('/finalizare/calcul', [CheckoutController::class, 'quote']);
Route::post('/finalizare', [CheckoutController::class, 'place'])->middleware('throttle:10,1,w4');
Route::get('/comanda/{token}', [CheckoutController::class, 'track'])->where('token', '[A-Za-z0-9]{48}');
Route::post('/comanda/{token}/accept-transport', [CheckoutController::class, 'acceptQuote'])->where('token', '[A-Za-z0-9]{48}');
Route::match(['get', 'post'], '/urmarire-comanda', [CheckoutController::class, 'trackForm'])->middleware('throttle:20,1,w5');

Route::get('/plata-si-livrare', [PageController::class, 'delivery']);
Route::get('/contact', [PageController::class, 'contact']);
Route::get('/despre-noi', [PageController::class, 'about']);
Route::get('/parteneriat/{lang?}', [PageController::class, 'partner'])->where('lang', 'ru');
Route::post('/parteneriat', [PageController::class, 'partnerSubmit'])->middleware('throttle:6,1,w6');

Route::get('/contul-meu', [AccountController::class, 'show'])->name('login');
Route::post('/contul-meu/autentificare', [AccountController::class, 'login'])->middleware('throttle:8,1,w7');
Route::post('/contul-meu/inregistrare', [AccountController::class, 'register'])->middleware('throttle:6,1,w8');
Route::post('/contul-meu/iesire', [AccountController::class, 'logout']);
Route::middleware('auth')->group(function () {
    Route::post('/contul-meu/profil', [AccountController::class, 'updateProfile']);
    Route::post('/contul-meu/adrese', [AccountController::class, 'saveAddress']);
    Route::post('/contul-meu/adrese/{address}/sterge', [AccountController::class, 'deleteAddress']);
    Route::post('/contul-meu/comenzi/{order}/repeta', [AccountController::class, 'reorder']);
});

Route::post('/asistent/mesaj', [EngageController::class, 'chat'])->middleware('throttle:12,1,w9');
Route::post('/asistent/reset', [EngageController::class, 'chatReset'])->middleware('throttle:12,1,w10');
Route::get('/solicita-oferta', [EngageController::class, 'offerForm']);
Route::post('/solicita-oferta', [EngageController::class, 'offerSubmit'])->middleware('throttle:6,1,w15');
Route::get('/calitate', [\App\Http\Controllers\Shop\LocalController::class, 'quality']);
Route::post('/abonare', [EngageController::class, 'subscribe'])->middleware('throttle:5,1,w11');
Route::get('/abonare/confirmare/{token}', [EngageController::class, 'confirm'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1,w12');
Route::get('/dezabonare/{token}', [EngageController::class, 'unsubscribeForm'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1,w13');
Route::post('/dezabonare/{token}', [EngageController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1,w14');

Route::get('/livrare-in-moldova', [LocalController::class, 'hub']);
Route::get('/livrare/{slug}', [LocalController::class, 'show'])->where('slug', '[a-z\-]+');
Route::get('/ru/dostavka', [LocalController::class, 'hubRu']);
Route::get('/ru/dostavka/{slug}', [LocalController::class, 'showRu'])->where('slug', '[a-z\-]+');
Route::get('/llms.txt', [LocalController::class, 'llms']);

Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'index']);
Route::get('/sitemap-{type}.xml', [SeoController::class, 'map'])->where('type', '[a-z]+');

require __DIR__.'/portal.php';
require __DIR__.'/agent.php';

Route::fallback([PageController::class, 'fallback']);
