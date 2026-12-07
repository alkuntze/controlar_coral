<?php

namespace App\Services;

use App\Enums\StatusPresenca;
use App\Models\Coralista;
use App\Models\User;
use App\Support\Auditoria\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Grava a chamada de um ensaio ou de um evento: o mesmo jeito de marcar, o mesmo recorte por naipe
 * e um registro só no log, com quem mudou ("Maria Silva" → Falta / Presente).
 */
class Chamada
{
    /** @return array<string, mixed> */
    public static function regras(): array
    {
        return [
            'presencas' => ['required', 'array'],
            'presencas.*.coralista_id' => ['required', 'integer', 'distinct'],
            'presencas.*.status' => ['nullable', Rule::enum(StatusPresenca::class)],
        ];
    }

    /**
     * @param  Model  $alvo  Ensaio ou Evento, com a relação presencas()
     * @param  list<array{coralista_id: int|string, status: ?string}>  $linhas
     * @param  Collection<int, int>|null  $permitidos  ids que podem estar na chamada (ex.: a escala do evento); null = qualquer um do coral
     */
    public static function salvar(Model $alvo, array $linhas, User $user, ?Collection $permitidos = null): void
    {
        $linhas = collect($linhas);
        $existentes = $alvo->presencas()->get()->keyBy('coralista_id');
        $coralistas = Coralista::query()
            ->naoAnonimizados()
            ->whereIn('id', $linhas->pluck('coralista_id'))
            ->get()
            ->keyBy('id');

        // Perfil restrito marca só o próprio naipe (o do dia da chamada, se já houver registro).
        $doNaipe = fn (Coralista $c) => ! $user->restritoAoNaipe()
            || ($existentes->get($c->id)?->naipe_id ?? $c->naipe_id) === $user->naipeRestrito();
        $naLista = fn (Coralista $c) => $permitidos === null || $permitidos->contains($c->id) || $existentes->has($c->id);

        abort_if(
            $coralistas->count() !== $linhas->count() || $coralistas->contains(fn ($c) => ! $doNaipe($c) || ! $naLista($c)),
            403,
        );

        $rotulos = fn () => $alvo->presencas()->get()->mapWithKeys(fn ($p) => [$p->coralista_id => $p->status->label()]);
        $antes = $rotulos();

        Auditoria::semRegistro(fn () => DB::transaction(function () use ($alvo, $linhas, $existentes, $coralistas, $user) {
            foreach ($linhas as $linha) {
                $id = (int) $linha['coralista_id'];
                $existente = $existentes->get($id);

                if (empty($linha['status'])) {
                    $existente?->delete();

                    continue;
                }

                $alvo->presencas()->updateOrCreate(
                    ['coralista_id' => $id],
                    [
                        'status' => $linha['status'],
                        'naipe_id' => $existente?->naipe_id ?? $coralistas[$id]->naipe_id,
                        'user_id' => $user->id,
                    ],
                );
            }
        }));

        $depois = $rotulos();
        $nomes = Coralista::whereIn('id', $antes->keys()->merge($depois->keys()))->pluck('nome', 'id');
        $mudou = $antes->keys()->merge($depois->keys())->unique()->filter(fn ($id) => $antes->get($id) !== $depois->get($id));

        Auditoria::complementar(
            $alvo,
            $mudou->mapWithKeys(fn ($id) => [$nomes[$id] ?? "#{$id}" => $antes->get($id)])->all(),
            $mudou->mapWithKeys(fn ($id) => [$nomes[$id] ?? "#{$id}" => $depois->get($id)])->all(),
            'Chamada',
        );
    }
}
