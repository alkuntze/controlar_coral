<?php

use App\Http\Controllers\AusenciaAvisadaController;
use App\Http\Controllers\CoralistaController;
use App\Http\Controllers\EnsaioController;
use App\Http\Controllers\FrequenciaController;
use App\Http\Controllers\GrupoWhatsappController;
use App\Http\Controllers\ImportacaoCoralistaController;
use App\Http\Controllers\NaipeController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

// Não há página pública: a raiz leva ao painel, e quem não está logado cai no login.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', PainelController::class)->name('dashboard');

    // Antes do resource, para "aniversariantes" e "importar" não serem lidos como {coralista}.
    Route::get('coralistas/aniversariantes', [CoralistaController::class, 'aniversariantes'])->name('coralistas.aniversariantes');
    Route::get('coralistas/importar', [ImportacaoCoralistaController::class, 'create'])->name('coralistas.importar');
    Route::post('coralistas/importar', [ImportacaoCoralistaController::class, 'store'])->name('coralistas.importar.store');
    Route::get('coralistas/importar/modelo', [ImportacaoCoralistaController::class, 'modelo'])->name('coralistas.importar.modelo');

    Route::resource('coralistas', CoralistaController::class)->except('destroy');
    Route::post('coralistas/{coralista}/situacao', [CoralistaController::class, 'mudarSituacao'])->name('coralistas.situacao');
    Route::post('coralistas/{coralista}/anonimizar', [CoralistaController::class, 'anonimizar'])->name('coralistas.anonimizar');
    Route::post('coralistas/{coralista}/acesso', [UsuarioController::class, 'storeParaLider'])->name('coralistas.acesso');
    Route::get('coralistas/{coralista}/foto', [CoralistaController::class, 'foto'])->name('coralistas.foto');

    Route::get('naipes', [NaipeController::class, 'index'])->name('naipes.index');
    Route::put('naipes/{naipe}/lider', [NaipeController::class, 'definirLider'])->name('naipes.lider');
    Route::post('naipes/{naipe}/subnaipes', [NaipeController::class, 'storeSubnaipe'])->name('naipes.subnaipes.store');
    Route::delete('subnaipes/{subnaipe}', [NaipeController::class, 'destroySubnaipe'])->name('subnaipes.destroy');

    Route::resource('ensaios', EnsaioController::class)->parameters(['ensaios' => 'ensaio']);
    Route::post('ensaios/{ensaio}/cancelar', [EnsaioController::class, 'cancelar'])->name('ensaios.cancelar');
    Route::post('ensaios/{ensaio}/chamada', [EnsaioController::class, 'salvarChamada'])->name('ensaios.chamada');
    Route::get('frequencia', FrequenciaController::class)->name('frequencia');

    Route::get('ausencias', [AusenciaAvisadaController::class, 'index'])->name('ausencias.index');
    Route::post('ausencias', [AusenciaAvisadaController::class, 'store'])->name('ausencias.store');
    Route::delete('ausencias/{ausencia}', [AusenciaAvisadaController::class, 'destroy'])->name('ausencias.destroy');

    Route::get('whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('whatsapp/envios', [WhatsappController::class, 'registrar'])->name('whatsapp.envios.store');
    Route::resource('whatsapp/grupos', GrupoWhatsappController::class)
        ->except('show')
        ->names('whatsapp.grupos')
        ->parameters(['grupos' => 'grupo']);

    Route::resource('usuarios', UsuarioController::class)
        ->except('show')
        ->parameters(['usuarios' => 'usuario']);
});

require __DIR__.'/settings.php';
