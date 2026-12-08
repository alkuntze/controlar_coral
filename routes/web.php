<?php

use App\Http\Controllers\AtividadeController;
use App\Http\Controllers\AusenciaAvisadaController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\CoralController;
use App\Http\Controllers\CoralistaController;
use App\Http\Controllers\DadosPessoaisController;
use App\Http\Controllers\EnsaioController;
use App\Http\Controllers\EventoChamadaController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\EventoEscalaController;
use App\Http\Controllers\EventoPalcoController;
use App\Http\Controllers\EventoSetlistController;
use App\Http\Controllers\ExportacaoController;
use App\Http\Controllers\FrequenciaController;
use App\Http\Controllers\GrupoWhatsappController;
use App\Http\Controllers\ImportacaoCoralistaController;
use App\Http\Controllers\KitPublicoController;
use App\Http\Controllers\NaipeController;
use App\Http\Controllers\ObraArquivoController;
use App\Http\Controllers\ObraController;
use App\Http\Controllers\ObraSolistaController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

// Não há página pública: a raiz leva ao painel, e quem não está logado cai no login.
Route::redirect('/', '/dashboard')->name('home');

// Links públicos de partitura e kit de áudio (coralistas não fazem login). O token é o segredo.
Route::middleware('throttle:300,1')->group(function () {
    Route::get('k/{token}', [KitPublicoController::class, 'show'])->name('kit.show');
    Route::get('k/{token}/arquivo', [KitPublicoController::class, 'arquivo'])->name('kit.arquivo');
});

// Escolha e troca de coral, e a área do administrador geral: não exigem estar num coral.
Route::middleware(['auth', 'verified', 'coral:opcional'])->group(function () {
    Route::get('corais/escolher', [CoralController::class, 'escolher'])->name('corais.escolher');
    Route::post('corais/{coral}/entrar', [CoralController::class, 'entrar'])->name('corais.entrar');
    Route::resource('corais', CoralController::class)->except(['show', 'destroy'])->parameters(['corais' => 'coral']);
});

Route::middleware(['auth', 'verified', 'coral'])->group(function () {
    Route::get('dashboard', PainelController::class)->name('dashboard');

    // Antes do resource, para "aniversariantes" e "importar" não serem lidos como {coralista}.
    Route::get('coralistas/aniversariantes', [CoralistaController::class, 'aniversariantes'])->name('coralistas.aniversariantes');
    Route::get('coralistas/importar', [ImportacaoCoralistaController::class, 'create'])->name('coralistas.importar');
    Route::post('coralistas/importar', [ImportacaoCoralistaController::class, 'store'])->name('coralistas.importar.store');
    Route::get('coralistas/exportar', [ExportacaoController::class, 'coralistasCsv'])->name('coralistas.exportar');
    Route::get('coralistas/imprimir', [ExportacaoController::class, 'coralistasImpressao'])->name('coralistas.imprimir');
    Route::get('coralistas/importar/modelo', [ImportacaoCoralistaController::class, 'modelo'])->name('coralistas.importar.modelo');

    Route::resource('coralistas', CoralistaController::class)->except('destroy');
    Route::post('coralistas/{coralista}/situacao', [CoralistaController::class, 'mudarSituacao'])->name('coralistas.situacao');
    Route::post('coralistas/{coralista}/anonimizar', [CoralistaController::class, 'anonimizar'])->name('coralistas.anonimizar');
    Route::post('coralistas/{coralista}/acesso', [UsuarioController::class, 'storeParaLider'])->name('coralistas.acesso');
    Route::get('coralistas/{coralista}/dados', DadosPessoaisController::class)->name('coralistas.dados');
    Route::get('coralistas/{coralista}/foto', [CoralistaController::class, 'foto'])->name('coralistas.foto');
    Route::get('coralistas/{coralista}/miniatura', [CoralistaController::class, 'miniatura'])->name('coralistas.miniatura');

    Route::get('naipes', [NaipeController::class, 'index'])->name('naipes.index');
    Route::put('naipes/{naipe}/lider', [NaipeController::class, 'definirLider'])->name('naipes.lider');
    Route::post('naipes/{naipe}/subnaipes', [NaipeController::class, 'storeSubnaipe'])->name('naipes.subnaipes.store');
    Route::delete('subnaipes/{subnaipe}', [NaipeController::class, 'destroySubnaipe'])->name('subnaipes.destroy');

    Route::resource('ensaios', EnsaioController::class)->parameters(['ensaios' => 'ensaio']);
    Route::post('ensaios/{ensaio}/cancelar', [EnsaioController::class, 'cancelar'])->name('ensaios.cancelar');
    Route::post('ensaios/{ensaio}/chamada', [EnsaioController::class, 'salvarChamada'])->name('ensaios.chamada');
    Route::get('frequencia', FrequenciaController::class)->name('frequencia');
    Route::get('frequencia/exportar', [ExportacaoController::class, 'frequenciaCsv'])->name('frequencia.exportar');
    Route::get('frequencia/imprimir', [ExportacaoController::class, 'frequenciaImpressao'])->name('frequencia.imprimir');

    Route::get('ausencias', [AusenciaAvisadaController::class, 'index'])->name('ausencias.index');
    Route::post('ausencias', [AusenciaAvisadaController::class, 'store'])->name('ausencias.store');
    Route::delete('ausencias/{ausencia}', [AusenciaAvisadaController::class, 'destroy'])->name('ausencias.destroy');

    Route::resource('repertorio', ObraController::class)->names('obras')->parameters(['repertorio' => 'obra']);
    Route::put('repertorio/{obra}/solistas', [ObraSolistaController::class, 'update'])->name('obras.solistas');
    Route::post('repertorio/{obra}/arquivos', [ObraArquivoController::class, 'store'])->name('obras.arquivos.store');
    Route::get('arquivos/{arquivo}', [ObraArquivoController::class, 'show'])->name('arquivos.show');
    Route::delete('arquivos/{arquivo}', [ObraArquivoController::class, 'destroy'])->name('arquivos.destroy');
    Route::post('arquivos/{arquivo}/novo-link', [ObraArquivoController::class, 'novoLink'])->name('arquivos.novo-link');

    Route::resource('eventos', EventoController::class)->parameters(['eventos' => 'evento']);
    Route::put('eventos/{evento}/setlist', [EventoSetlistController::class, 'update'])->name('eventos.setlist');
    Route::get('eventos/{evento}/escala', [EventoEscalaController::class, 'edit'])->name('eventos.escala.edit');
    Route::put('eventos/{evento}/escala', [EventoEscalaController::class, 'update'])->name('eventos.escala.update');
    Route::post('eventos/{evento}/confirmacao', [EventoEscalaController::class, 'confirmar'])->name('eventos.confirmacao');
    Route::post('eventos/{evento}/confirmacao/todos', [EventoEscalaController::class, 'confirmarTodos'])->name('eventos.confirmacao.todos');
    Route::get('eventos/{evento}/chamada', [EventoChamadaController::class, 'edit'])->name('eventos.chamada.edit');
    Route::put('eventos/{evento}/chamada', [EventoChamadaController::class, 'update'])->name('eventos.chamada.update');
    Route::get('eventos/{evento}/palco', [EventoPalcoController::class, 'show'])->name('eventos.palco.show');
    Route::put('eventos/{evento}/palco', [EventoPalcoController::class, 'update'])->name('eventos.palco.update');
    Route::get('eventos/{evento}/exportar', [ExportacaoController::class, 'eventoCsv'])->name('eventos.exportar');
    Route::get('eventos/{evento}/imprimir', [ExportacaoController::class, 'eventoImpressao'])->name('eventos.imprimir');
    Route::post('eventos/{evento}/palco/copiar', [EventoPalcoController::class, 'copiar'])->name('eventos.palco.copiar');
    Route::get('eventos/{evento}/palco/imprimir', [ExportacaoController::class, 'palcoImpressao'])->name('eventos.palco.imprimir');

    Route::resource('avisos', AvisoController::class)->parameters(['avisos' => 'aviso']);
    Route::post('avisos/{aviso}/email', [AvisoController::class, 'enviarEmail'])->name('avisos.email');

    Route::get('whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('whatsapp/envios', [WhatsappController::class, 'registrar'])->name('whatsapp.envios.store');
    Route::post('whatsapp/conversas', [WhatsappController::class, 'conversa'])->name('whatsapp.conversas.store');
    Route::resource('whatsapp/grupos', GrupoWhatsappController::class)
        ->except('show')
        ->names('whatsapp.grupos')
        ->parameters(['grupos' => 'grupo']);

    Route::resource('usuarios', UsuarioController::class)
        ->except('show')
        ->parameters(['usuarios' => 'usuario']);

    Route::resource('perfis', PerfilController::class)->except('show')->parameters(['perfis' => 'perfil']);

    Route::get('log', [AtividadeController::class, 'index'])->name('atividades.index');
    Route::get('log/exportar', [AtividadeController::class, 'exportar'])->name('atividades.exportar');
});

require __DIR__.'/settings.php';
