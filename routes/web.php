<?php

use App\Http\Controllers\AdminSetupController;
use App\Http\Controllers\Api\SyncImportController;
use App\Http\Controllers\ApiController as A;
use App\Http\Controllers\PwaManifestController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::post('/api/sync/import', [SyncImportController::class, 'store'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('sync.import');

Route::get('/manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::get('/login', [AdminSetupController::class, 'login'])->name('login');
Route::get('/setup/administrator', [AdminSetupController::class, 'create'])->name('administrator.setup');
Route::post('/setup/administrator', [AdminSetupController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('administrator.setup.store');

Route::middleware('auth')->group(function () {
    Route::view('/', 'pages.dashboard')->name('dashboard');
    Route::view('/pdv', 'pages.pdv')->name('pdv');
    Route::view('/caixa', 'pages.caixa')->name('caixa');
    Route::view('/produtos', 'pages.produtos')->name('produtos');
    Route::view('/clientes', 'pages.clientes')->name('clientes');

    Route::get('/fornecedores', function () {
        abort_unless(auth()->user()->perfil === 'admin', 403);

        return view('pages.fornecedores');
    })->name('fornecedores');
    Route::get('/relatorios', function () {
        abort_unless(auth()->user()->perfil === 'admin', 403);

        return view('pages.relatorios');
    })->name('relatorios');
    Route::get('/usuarios', function () {
        abort_unless(auth()->user()->perfil === 'admin', 403);

        return view('pages.usuarios');
    })->name('usuarios');
});

Route::prefix('api')->controller(A::class)->group(function () {
    Route::post('login', 'login')->middleware('throttle:5,1');
    Route::middleware('auth')->group(function () {
        Route::get('eu', 'eu');
        Route::post('sair', 'sair');
        Route::get('painel', 'painel');
        Route::get('caixa', 'caixa');
        Route::post('caixa', 'abrirFechar');
        Route::post('vendas', 'vender');
        Route::post('vendas/{id}/cancelar', 'cancelar');
        Route::post('clientes/{id}/pontos', 'pontuar');
        Route::get('dados/{e}', 'listar');
        Route::post('dados/{e}', 'salvar');
        Route::delete('dados/{e}/{id}', 'excluir');
    });
});
