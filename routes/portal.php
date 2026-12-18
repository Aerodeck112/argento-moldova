<?php

use App\Http\Controllers\Portal\PortalController;
use Illuminate\Support\Facades\Route;

// Portalul B2B: totul este filtrat pe server după firma și punctele de vânzare ale utilizatorului.
Route::middleware('role:b2b_buyer,b2b_admin')->prefix('portal')->group(function () {
    Route::get('/', [PortalController::class, 'index']);
    Route::get('/comanda', [PortalController::class, 'orderForm']);
    Route::post('/comanda', [PortalController::class, 'placeOrder'])->middleware('throttle:20,1,p1');
    Route::get('/comenzi', [PortalController::class, 'orders']);
    Route::get('/comenzi/{order}', [PortalController::class, 'order'])->whereNumber('order');
    Route::post('/comenzi/{order}/accept-transport', [PortalController::class, 'acceptQuote'])->whereNumber('order');
    Route::post('/comenzi/{order}/repeta', [PortalController::class, 'reorder'])->whereNumber('order');
    Route::get('/facturi', [PortalController::class, 'invoices']);
});
