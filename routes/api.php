<?php

use App\Http\Controllers\ApiBuscaDados;
use App\Http\Controllers\Bancos\AsaasController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Bancos\MpController;
use Illuminate\Support\Facades\Route;




//Route::get('/teste', [BuscaSinespController::class, 'buscarCookie']);

/*
|--------------------------------------------------------------------------
| APIS
|--------------------------------------------------------------------------
*/

Route::middleware('customthrottle:60,1')->post('/consulta', [ApiBuscaDados::class, 'consulta']);
Route::middleware('customthrottle:60,1')->post('/consultaPoup', [ApiBuscaDados::class, 'consultaPoup']);



/*
|--------------------------------------------------------------------------
| Cron Jobs
|--------------------------------------------------------------------------
*/

Route::middleware(['cron.secret', 'customthrottle:60,1'])->get('cron', [CronController::class, 'index']);

/*
|--------------------------------------------------------------------------
| MP
|--------------------------------------------------------------------------
*/

Route::middleware('customthrottle:60,1')->post('/callbackmp/{pedidoid}', [MpController::class, 'callbackmp']);
Route::middleware(['web', 'auth', 'validar.acesso', 'role:Master|Vendedor', 'customthrottle:60,1'])
    ->get('/consulta/{id}', [MpController::class, 'consulta']);

/*
|--------------------------------------------------------------------------
| ASAAS
|--------------------------------------------------------------------------
*/

Route::middleware('customthrottle:60,1')->post('/callbackasaas', [AsaasController::class, 'callbackasaas']);





