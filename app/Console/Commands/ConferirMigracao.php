<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Conferência depois da migração para vários corais (e a qualquer momento depois):
 * registros sem coral, usuários sem vínculo, corais sem administrador e as contagens por coral.
 * Sai com código 1 se encontrar problema.
 */
class ConferirMigracao extends Command
{
    protected $signature = 'coral:conferir-migracao';

    protected $description = 'Confere se todos os dados têm coral e se todo coral tem administrador';

    private const TABELAS = [
        'naipes', 'coralistas', 'ensaios', 'ausencias_avisadas', 'obras', 'ocasioes',
        'eventos', 'avisos', 'grupos_whatsapp', 'envios',
    ];

    public function handle(): int
    {
        $problemas = [];
        $corais = DB::table('corais')->orderBy('id')->get(['id', 'nome', 'ativo']);

        $this->info("Corais: {$corais->count()}");

        $linhas = [];

        foreach (self::TABELAS as $tabela) {
            $porCoral = DB::table($tabela)->selectRaw('coral_id, count(*) as total')->groupBy('coral_id')->pluck('total', 'coral_id');
            $sem = DB::table($tabela)->whereNull('coral_id')->count();

            if ($sem > 0) {
                $problemas[] = "{$sem} registro(s) de {$tabela} sem coral.";
            }

            $linhas[] = [$tabela, ...$corais->map(fn ($c) => (int) ($porCoral[$c->id] ?? 0))->all(), $sem];
        }

        $this->table(['Tabela', ...$corais->map(fn ($c) => "#{$c->id} {$c->nome}")->all(), 'Sem coral'], $linhas);

        $semVinculo = DB::table('users')->where('master', false)
            ->whereNotExists(fn ($q) => $q->from('coral_usuarios')->whereColumn('coral_usuarios.user_id', 'users.id'))
            ->pluck('email');

        if ($semVinculo->isNotEmpty()) {
            $problemas[] = 'Usuários sem nenhum coral (não conseguem entrar): '.$semVinculo->join(', ');
        }

        foreach ($corais->where('ativo', true) as $coral) {
            $admins = DB::table('coral_usuarios')
                ->join('perfis', 'perfis.id', '=', 'coral_usuarios.perfil_id')
                ->join('users', 'users.id', '=', 'coral_usuarios.user_id')
                ->where('coral_usuarios.coral_id', $coral->id)
                ->where('coral_usuarios.ativo', true)
                ->where('users.ativo', true)
                ->where('perfis.administrador', true)
                ->count();

            if ($admins === 0) {
                $problemas[] = "O coral {$coral->nome} não tem administrador ativo.";
            }
        }

        $cruzados = DB::table('coral_usuarios')
            ->join('coralistas', 'coralistas.id', '=', 'coral_usuarios.coralista_id')
            ->whereColumn('coralistas.coral_id', '!=', 'coral_usuarios.coral_id')
            ->count();

        if ($cruzados > 0) {
            $problemas[] = "{$cruzados} usuário(s) ligado(s) a coralista de outro coral.";
        }

        $this->line('Usuários: '.DB::table('users')->count().' · vínculos: '.DB::table('coral_usuarios')->count());

        if ($problemas) {
            foreach ($problemas as $p) {
                $this->error($p);
            }

            return self::FAILURE;
        }

        $this->info('Tudo certo: todos os registros têm coral e todo coral ativo tem administrador.');

        return self::SUCCESS;
    }
}
