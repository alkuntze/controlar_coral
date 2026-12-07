<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAtividade;
use App\Models\Atividade;
use App\Models\User;
use App\Support\Auditoria\Auditoria;
use App\Support\Auditoria\Catalogo;
use App\Support\Auditoria\Formatador;
use App\Support\CoralAtual;
use App\Support\Csv;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Log do sistema: o que foi feito, por quem, quando e de onde. Só o administrador vê. */
class AtividadeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('verLog');

        $filtros = $this->filtros($request);
        $pagina = $this->consulta($filtros, $request->user())
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString();
        $formatador = new Formatador($pagina->getCollection());

        return Inertia::render('atividades/index', [
            'atividades' => $pagina->through(fn (Atividade $a) => $formatador->linha($a)),
            'filtros' => $filtros,
            // Administrador geral: também os registros da plataforma (logins, corais).
            'vePlataforma' => $request->user()->isAdministradorGeral(),
            'alvoDescricao' => $filtros['alvo'] !== ''
                ? $this->consulta(['escopo' => $filtros['escopo'], 'de' => '', 'ate' => '', 'usuario' => '', 'acao' => '', 'busca' => ''] + $filtros, $request->user())
                    ->reorder()->latest('id')->value('alvo_descricao')
                : null,
            'opcoes' => [
                // Quem tem ou teve vínculo com este coral.
                'usuarios' => [
                    ['value' => 'sistema', 'label' => 'Sistema (sem usuário)'],
                    ...User::whereHas('vinculos', fn (Builder $q) => $q->where('coral_id', CoralAtual::exigirId()))
                        ->orderBy('name')->get(['id', 'name'])
                        ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name]),
                ],
                'acoes' => AcaoAtividade::opcoes(),
                'tipos' => Catalogo::opcoesTipos(),
            ],
        ]);
    }

    /** Planilha com uma linha por campo alterado. */
    public function exportar(Request $request): StreamedResponse
    {
        Gate::authorize('verLog');

        $filtros = $this->filtros($request);
        $atividades = $this->consulta($filtros, $request->user())->limit(50000)->get();
        $formatador = new Formatador($atividades);

        Auditoria::registrar(AcaoAtividade::Exportou, detalhes: [
            'O quê' => 'Log do sistema',
            'Formato' => 'CSV',
            'Linhas' => $atividades->count(),
        ], descricao: 'Log do sistema');

        $linhas = (function () use ($atividades, $formatador) {
            foreach ($atividades as $a) {
                $l = $formatador->linha($a);
                $base = [$l['em'], $l['usuario'], $l['acao_label'], $l['tipo'], $l['alvo'], $l['contexto']];
                $tecnico = [
                    collect($l['detalhes'])->map(fn ($d) => $d['rotulo'].': '.self::texto($d['valor']))->join(' | '),
                    $l['ip'],
                    $l['dispositivo'],
                    $l['url'],
                ];

                if ($l['mudancas'] === []) {
                    yield [...$base, '', '', '', ...$tecnico];

                    continue;
                }

                foreach ($l['mudancas'] as $m) {
                    yield [...$base, $m['campo'], self::texto($m['antes']), self::texto($m['depois']), ...$tecnico];
                }
            }
        })();

        return Csv::baixar('log-do-sistema-'.now()->format('Y-m-d-His').'.csv',
            ['Data e hora', 'Usuário', 'Ação', 'Tipo', 'Registro', 'Parte', 'Campo', 'Antes', 'Depois', 'Detalhes', 'IP', 'Dispositivo', 'Endereço'],
            $linhas,
        );
    }

    /** @return array{de: string, ate: string, usuario: string, acao: string, tipo: string, alvo: string, busca: string, escopo: string} */
    private function filtros(Request $request): array
    {
        $texto = fn (string $campo) => trim((string) $request->query($campo, ''));
        $data = fn (string $campo) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto($campo)) ? $texto($campo) : '';

        return [
            'de' => $data('de'),
            'ate' => $data('ate'),
            'usuario' => $texto('usuario'),
            'acao' => AcaoAtividade::tryFrom($texto('acao')) ? $texto('acao') : '',
            'tipo' => isset(Catalogo::TIPOS[$texto('tipo')]) ? $texto('tipo') : '',
            'alvo' => ctype_digit($texto('alvo')) ? $texto('alvo') : '',
            'busca' => mb_substr($texto('busca'), 0, 100),
            'escopo' => $texto('escopo') === 'plataforma' && $request->user()->isAdministradorGeral() ? 'plataforma' : '',
        ];
    }

    /**
     * @param  array<string, string>  $f
     * @return Builder<Atividade>
     */
    private function consulta(array $f, User $user): Builder
    {
        return Atividade::query()
            // Só o coral atual; os registros sem coral (logins, corais) só para o administrador geral.
            ->when(
                ($f['escopo'] ?? '') === 'plataforma' && $user->isAdministradorGeral(),
                fn (Builder $q) => $q->whereNull('coral_id'),
                fn (Builder $q) => $q->where('coral_id', CoralAtual::exigirId('log')),
            )
            ->when($f['de'] !== '', fn (Builder $q) => $q->where('created_at', '>=', Carbon::parse($f['de'])->startOfDay()))
            ->when($f['ate'] !== '', fn (Builder $q) => $q->where('created_at', '<', Carbon::parse($f['ate'])->addDay()->startOfDay()))
            ->when($f['usuario'] === 'sistema', fn (Builder $q) => $q->whereNull('user_id'))
            ->when(ctype_digit($f['usuario']), fn (Builder $q) => $q->where('user_id', (int) $f['usuario']))
            ->when($f['acao'] !== '', fn (Builder $q) => $q->where('acao', $f['acao']))
            ->when($f['tipo'] !== '', fn (Builder $q) => $q->where('alvo_tipo', $f['tipo']))
            ->when($f['tipo'] !== '' && $f['alvo'] !== '', fn (Builder $q) => $q->where('alvo_id', (int) $f['alvo']))
            ->when($f['busca'] !== '', function (Builder $q) use ($f) {
                $termo = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['busca']).'%';

                $q->where(fn (Builder $q) => $q
                    ->where('alvo_descricao', 'ilike', $termo)
                    ->orWhere('usuario_nome', 'ilike', $termo)
                    ->orWhere('ip', 'ilike', $termo)
                    ->orWhereRaw('antes::text ilike ?', [$termo])
                    ->orWhereRaw('depois::text ilike ?', [$termo])
                    ->orWhereRaw('detalhes::text ilike ?', [$termo]));
            })
            ->orderByDesc('id');
    }

    /** @param string|list<string>|null $valor */
    private static function texto(string|array|null $valor): string
    {
        return is_array($valor) ? implode("\n", $valor) : (string) $valor;
    }
}
