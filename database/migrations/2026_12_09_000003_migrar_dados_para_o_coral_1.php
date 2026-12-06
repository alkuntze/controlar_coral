<?php

use App\Support\Acesso\PerfisPadrao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Instalação que já tem dados: tudo passa a ser do coral 1, que nasce com os perfis padrão,
 * e cada usuário ganha o vínculo com o coral no perfil equivalente ao que tinha.
 * Confere as contagens no fim e desfaz tudo (transação) se algo não bater.
 * Instalação nova (sem usuários nem coralistas) não cria coral: o administrador geral cria pela tela.
 */
return new class extends Migration
{
    /** Ações do log que são da plataforma (login), não de um coral. */
    private const ACOES_DA_PLATAFORMA = ['entrou', 'saiu', 'login_falhou', 'login_bloqueado', 'senha_redefinida'];

    public function up(): void
    {
        $tabelas = $this->tabelas();
        $temDados = DB::table('users')->exists() || collect($tabelas)->contains(fn ($t) => DB::table($t)->exists());

        if ($temDados) {
            DB::transaction(fn () => $this->migrar($tabelas));
        }

        if (DB::getDriverName() === 'pgsql') {
            foreach ($tabelas as $tabela) {
                if ($tabela !== 'atividades') {
                    DB::statement("ALTER TABLE {$tabela} ALTER COLUMN coral_id SET NOT NULL");
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ($this->tabelas() as $tabela) {
                DB::statement("ALTER TABLE {$tabela} ALTER COLUMN coral_id DROP NOT NULL");
            }
        }

        // Devolve a desativação para a conta (antes era só ela).
        foreach (DB::table('coral_usuarios')->where('ativo', false)->pluck('user_id') as $userId) {
            DB::table('users')->where('id', $userId)->update(['ativo' => false]);
        }

        DB::table('coral_usuarios')->delete();
        DB::table('perfis')->delete();

        foreach ($this->tabelas() as $tabela) {
            DB::table($tabela)->update(['coral_id' => null]);
        }

        DB::table('corais')->delete();
    }

    /** @param  list<string>  $tabelas */
    private function migrar(array $tabelas): void
    {
        $agora = now();
        $coralId = DB::table('corais')->insertGetId([
            'nome' => config('app.name') ?: 'Coral',
            'ativo' => true,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        foreach ($tabelas as $tabela) {
            DB::table($tabela)
                ->whereNull('coral_id')
                ->when($tabela === 'atividades', fn ($q) => $q->whereNotIn('acao', self::ACOES_DA_PLATAFORMA))
                ->update(['coral_id' => $coralId]);
        }

        $perfis = [];

        foreach (PerfisPadrao::definicoes() as $perfil) {
            $perfis[$perfil['chave']] = DB::table('perfis')->insertGetId([
                'coral_id' => $coralId,
                'nome' => $perfil['nome'],
                'descricao' => $perfil['descricao'],
                'permissoes' => json_encode($perfil['permissoes']),
                'so_proprio_naipe' => $perfil['so_proprio_naipe'],
                'administrador' => $perfil['administrador'],
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }

        $usuarios = DB::table('users')->orderBy('id')->get(['id', 'perfil', 'coralista_id', 'ativo', 'master']);

        foreach ($usuarios as $u) {
            $chave = $u->master ? 'admin' : $u->perfil;

            if (! isset($perfis[$chave])) {
                throw new RuntimeException("Usuário #{$u->id} com perfil desconhecido: {$u->perfil}.");
            }

            DB::table('coral_usuarios')->insert([
                'coral_id' => $coralId,
                'user_id' => $u->id,
                'perfil_id' => $perfis[$chave],
                'coralista_id' => $u->coralista_id,
                'ativo' => (bool) $u->ativo,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }

        // Desativar passa a ser "no coral" (vínculo); a conta continua válida para outros corais.
        DB::table('users')->update(['ativo' => true]);

        // Conferência: um vínculo por usuário e nenhum registro sem coral.
        $vinculos = DB::table('coral_usuarios')->where('coral_id', $coralId)->count();

        if ($vinculos !== $usuarios->count()) {
            throw new RuntimeException("Migração recusada: {$usuarios->count()} usuários e {$vinculos} vínculos.");
        }

        foreach ($tabelas as $tabela) {
            $sem = DB::table($tabela)->whereNull('coral_id')
                ->when($tabela === 'atividades', fn ($q) => $q->whereNotIn('acao', self::ACOES_DA_PLATAFORMA))
                ->count();

            if ($sem > 0) {
                throw new RuntimeException("Migração recusada: {$sem} registro(s) de {$tabela} sem coral.");
            }
        }
    }

    /** @return list<string> */
    private function tabelas(): array
    {
        return [
            'naipes', 'coralistas', 'ensaios', 'ausencias_avisadas', 'obras', 'ocasioes',
            'eventos', 'avisos', 'grupos_whatsapp', 'envios', 'atividades',
        ];
    }
};
