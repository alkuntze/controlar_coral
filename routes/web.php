<?php

use App\Http\Controllers\CoralistaController;
use App\Http\Controllers\ImportacaoCoralistaController;
use App\Http\Controllers\NaipeController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Não há página pública: a raiz leva ao painel, e quem não está logado cai no login.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Antes do resource, para "aniversariantes" e "importar" não serem lidos como {coralista}.
    Route::get('coralistas/aniversariantes', [CoralistaController::class, 'aniversariantes'])->name('coralistas.aniversariantes');
    Route::get('coralistas/importar', [ImportacaoCoralistaController::class, 'create'])->name('coralistas.importar');
    Route::post('coralistas/importar', [ImportacaoCoralistaController::class, 'store'])->name('coralistas.importar.store');
    Route::get('coralistas/importar/modelo', [ImportacaoCoralistaController::class, 'modelo'])->name('coralistas.importar.modelo');

    Route::resource('coralistas', CoralistaController::class)->except('destroy');
    Route::post('coralistas/{coralista}/situacao', [CoralistaController::class, 'mudarSituacao'])->name('coralistas.situacao');
    Route::post('coralistas/{coralista}/anonimizar', [CoralistaController::class, 'anonimizar'])->name('coralistas.anonimizar');
    Route::get('coralistas/{coralista}/foto', [CoralistaController::class, 'foto'])->name('coralistas.foto');

    Route::get('naipes', [NaipeController::class, 'index'])->name('naipes.index');
    Route::post('naipes/{naipe}/subnaipes', [NaipeController::class, 'storeSubnaipe'])->name('naipes.subnaipes.store');
    Route::delete('subnaipes/{subnaipe}', [NaipeController::class, 'destroySubnaipe'])->name('subnaipes.destroy');

    Route::resource('usuarios', UsuarioController::class)
        ->except('show')
        ->parameters(['usuarios' => 'usuario']);
});

require __DIR__.'/settings.php';
