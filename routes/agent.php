<?php

use App\Http\Controllers\Agent\AgentController as A;
use Illuminate\Support\Facades\Route;

// Aplicația agentului: totul este filtrat pe server după firmele și prospecții alocați agentului.
Route::middleware('role:agent')->prefix('agent')->group(function () {
    Route::get('/', [A::class, 'index']);
    Route::get('/clienti', [A::class, 'clients']);
    Route::get('/clienti/{company}', [A::class, 'client'])->whereNumber('company');
    Route::post('/clienti/{company}/email', [A::class, 'clientEmail'])->whereNumber('company')->middleware('throttle:60,1,a4');
    Route::post('/clienti/{company}/contract', [A::class, 'contractStore'])->whereNumber('company');
    Route::post('/clienti/{company}/conditii', [A::class, 'termsPropose'])->whereNumber('company');
    Route::get('/zona', [A::class, 'zone']);
    Route::get('/client-nou', [A::class, 'prospectForm']);
    Route::post('/client-nou', [A::class, 'prospectStore'])->middleware('throttle:60,1,a1');
    Route::get('/vizita', [A::class, 'visitForm']);
    Route::post('/vizita', [A::class, 'visitStore'])->middleware('throttle:60,1,a2');
    Route::get('/vizite', [A::class, 'visits']);
    Route::get('/vizite/{visit}', [A::class, 'visit'])->whereNumber('visit');
    Route::post('/vizite/{visit}/poze', [A::class, 'visitPhotos'])->whereNumber('visit');
    Route::get('/comanda', [A::class, 'orderForm']);
    Route::post('/comanda/articol', [A::class, 'orderItem']);
    Route::post('/comanda', [A::class, 'orderPlace'])->middleware('throttle:30,1,a3');
    Route::get('/comenzi/{order}', [A::class, 'order'])->whereNumber('order');
    Route::get('/sarcini/{task}', [A::class, 'taskShow'])->whereNumber('task');
    Route::post('/sarcini/{task}/apel', [A::class, 'callStart'])->whereNumber('task');
    Route::post('/sarcini/{task}/rezultat', [A::class, 'taskResult'])->whereNumber('task');
    Route::get('/masina', [A::class, 'car']);
    Route::post('/masina', [A::class, 'carStore']);
    Route::get('/standuri', [A::class, 'stands']);
    Route::post('/standuri', [A::class, 'standPropose']);
    Route::get('/standuri/{stand}', [A::class, 'standShow'])->whereNumber('stand');
    Route::post('/standuri/{stand}/eveniment', [A::class, 'standEvent'])->whereNumber('stand');
});

// Fișiere private de teren (poze, contracte): agent, administrator sau contabilă, cu verificare pe fiecare fișier.
Route::get('/fisier-teren/{file}', [A::class, 'file'])->whereNumber('file')->middleware('role:agent,admin,accountant');
