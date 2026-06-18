<?php


use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Livewire\Auth\Login;
use App\Livewire\ClienteApi\ClienteApi;
use App\Livewire\ClienteApi\HistoricoApi;
use App\Livewire\Clientes\Clientes;
use App\Livewire\Configuracao\Configuracao;
use App\Livewire\Consulta\Consulta;
use App\Livewire\Historico\Historico;
use App\Livewire\Home\Home;
use App\Livewire\Masters\Masters;
use App\Livewire\Modulos\Modulos;
use App\Livewire\Pedidos\Pedidos;
use App\Livewire\Pedidos\Pedido;
use App\Livewire\Planos\Planos;
use App\Livewire\PlanosMaster\Planos as PlanosMaster;
use App\Livewire\Politicas\Politicas;
use App\Livewire\Termos\Termos;
use App\Livewire\Vendedores\Vendedores;
use App\Http\Controllers\NotificacaoGlobalController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', Login::class)->name('login');

if (app()->environment('local')) {
    Route::get('/_auth-diagnose', function () {
        $result = \App\Support\MasterRoleAccess::ensure();

        return response()->json(array_merge(
            $result,
            \App\Support\MasterRoleAccess::report()
        ));
    });
}

if (! is_link(public_path('storage')) && ! is_dir(public_path('storage'))) {
    Route::get('/storage/{path}', function (string $path) {
        $fullPath = storage_path('app/public/'.str_replace(['..', '\\'], ['', '/'], $path));

        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    })->where('path', '.*')->name('storage.fallback');
}


Route::get('/logaut', function () {
    if ($user = Auth::user()) {
        \App\Support\SessaoUnica::invalidar($user);
    }

    \App\Support\NotificacaoGlobalSessao::limpar();
    \App\Support\SessaoMaster::encerrar();
    Auth::logout();

    return redirect(route('login'));
})->name('logaut');



Route::group(['middleware' => ['role:Master|Vendedor|Cliente', 'auth', 'validar.acesso']], function () {

    Route::get('/home', Home::class)->name('home');
    Route::get('/historico', Historico::class)->name('historico');
    Route::post('/notificacao-global/fechar', [NotificacaoGlobalController::class, 'fechar'])
        ->name('notificacao-global.fechar');

});

Route::group(['middleware' => ['role:Master|Vendedor|Cliente', 'auth', 'validar.acesso']], function () {

    Route::get('/consulta/{modulo}', Consulta::class)->name('consulta');

});

Route::group(['middleware' => ['role:Master|Vendedor', 'auth', 'validar.acesso']], function () {

    Route::get('/pedidos', Pedidos::class)->name('pedidos');
    Route::get('/pedido/{id}', Pedido::class)->name('pedido');
    Route::get('/clientes', Clientes::class)->name('clientes');
    Route::get('/planos', Planos::class)->name('planos');

});

Route::group(['middleware' => ['role:Master', 'auth', 'restrict.admin']], function () {

    Route::get('/vendedores', Vendedores::class)->name('vendedores');
    Route::get('/clienteapi', ClienteApi::class)->name('clienteapi');
    Route::get('/historicoapi', HistoricoApi::class)->name('historicoapi');
    Route::get('/master', Masters::class)->name('master');
    Route::get('/configuracao', Configuracao::class)->name('configuracao');
    Route::get('/politicas', Politicas::class)->name('politicas');
    Route::get('/termos', Termos::class)->name('termos');
    Route::get('/modulos', Modulos::class)->name('modulos');
    Route::get('/planosMaster', PlanosMaster::class)->name('planosMaster');

    Route::redirect('/backup', '/configuracao#backup-sistema')->name('backup');

});
