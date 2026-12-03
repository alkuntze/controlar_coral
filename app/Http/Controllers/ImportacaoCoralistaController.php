<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Models\Coralista;
use App\Services\ImportacaoCoralistas;
use App\Support\Auditoria\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportacaoCoralistaController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('importar', Coralista::class);

        return Inertia::render('coralistas/importar', [
            'colunas' => ImportacaoCoralistas::COLUNAS,
            'resultado' => session('resultado'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('importar', Coralista::class);

        $request->validate(
            ['arquivo' => ['required', 'file', 'mimes:csv,txt', 'max:2048']],
            ['arquivo.mimes' => 'Envie um arquivo CSV (no Excel: Salvar como → CSV).'],
            ['arquivo' => 'arquivo'],
        );

        $resultado = (new ImportacaoCoralistas)->importar(
            file_get_contents($request->file('arquivo')->getRealPath()),
            $request->user(),
        );

        Auditoria::registrar(AcaoAtividade::Importou, detalhes: [
            'Arquivo' => $request->file('arquivo')->getClientOriginalName(),
            'Importados' => $resultado['importados'],
            'Ignorados' => $resultado['ignorados'] ?: null,
            'Erros' => $resultado['erros'] ?: null,
        ], descricao: 'Importação de coralistas (CSV)');

        return to_route('coralistas.importar')->with('resultado', $resultado);
    }

    /** Planilha-modelo com o cabeçalho e uma linha de exemplo. */
    public function modelo(): StreamedResponse
    {
        Gate::authorize('importar', Coralista::class);

        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF"; // BOM: o Excel abre os acentos corretamente
            echo implode(';', ImportacaoCoralistas::COLUNAS)."\n";
            echo "Maria da Silva;S;S1;(51) 99999-8888;maria@exemplo.com;20/05/1990;01/03/2024\n";
        }, 'modelo-coralistas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
