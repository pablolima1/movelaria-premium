<?php

use App\Http\Controllers\AliquotaImpostoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DespesaController;
use App\Http\Controllers\DespesaEmpresaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MaquininhaController;
use App\Http\Controllers\ParcelaController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\RecebimentoController;
use App\Http\Controllers\TipoProjetoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::resource('clientes', ClienteController::class)->except(['create', 'edit', 'show']);

    Route::resource('tipos-projeto', TipoProjetoController::class)
        ->parameters(['tipos-projeto' => 'tipoProjeto'])
        ->except(['create', 'edit', 'show']);

    Route::resource('aliquotas-imposto', AliquotaImpostoController::class)
        ->parameters(['aliquotas-imposto' => 'aliquota'])
        ->except(['create', 'edit', 'show']);

    Route::resource('maquininhas', MaquininhaController::class)->except(['show']);

    Route::resource('projetos', ProjetoController::class)->except(['create', 'edit']);

    Route::resource('projetos.recebimentos', RecebimentoController::class)
        ->only(['store', 'update', 'destroy'])
        ->scoped();

    Route::resource('projetos.despesas', DespesaController::class)
        ->only(['store', 'update', 'destroy'])
        ->scoped();

    Route::controller(DespesaEmpresaController::class)->prefix('despesas-empresa')->name('despesas-empresa.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/fixas', 'storeFixa')->name('fixas.store');
        Route::put('/fixas/{despesaFixa}', 'updateFixa')->name('fixas.update');
        Route::patch('/fixas/{despesaFixa}/encerrar', 'encerrarFixa')->name('fixas.encerrar');
        Route::delete('/fixas/{despesaFixa}', 'destroyFixa')->name('fixas.destroy');
        Route::post('/mensais', 'storeMensal')->name('mensais.store');
        Route::put('/mensais/{despesaMensal}', 'updateMensal')->name('mensais.update');
        Route::delete('/mensais/{despesaMensal}', 'destroyMensal')->name('mensais.destroy');
    });

    Route::get('/cobrancas', [ParcelaController::class, 'index'])->name('cobrancas.index');
    Route::post('/parcelas/{parcela}/receber', [ParcelaController::class, 'receber'])->name('parcelas.receber');
    Route::patch('/parcelas/{parcela}', [ParcelaController::class, 'update'])->name('parcelas.update');

    Route::middleware('can:admin')->group(function () {
        Route::get('/usuarios/novo', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    });
});
