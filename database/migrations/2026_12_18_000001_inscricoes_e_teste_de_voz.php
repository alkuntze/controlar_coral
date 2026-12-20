<?php

use App\Support\Acesso\PerfisPadrao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Inscrição pública de interessados, teste de voz, naipe "A definir" e perfil Diretor.
 * Os perfis que já cadastram e editam coralistas ganham as permissões novas.
 */
return new class extends Migration
{
    private const INSCRICOES = ['inscricoes.ver', 'inscricoes.gerenciar', 'inscricoes.configurar'];

    private const TESTE = 'coralistas.teste_voz';

    public function up(): void
    {
        Schema::table('corais', function (Blueprint $table) {
            // Endereço público do coral: coral-inscricao.allkbyte.com.br/{slug}.
            $table->string('slug', 60)->nullable()->unique()->after('nome');
        });

        foreach (DB::table('corais')->orderBy('id')->get(['id', 'nome']) as $coral) {
            $base = Str::limit(Str::slug($coral->nome), 50, '') ?: "coral-{$coral->id}";
            $slug = $base;

            for ($i = 2; DB::table('corais')->where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            DB::table('corais')->where('id', $coral->id)->update(['slug' => $slug]);
        }

        Schema::table('naipes', function (Blueprint $table) {
            // Naipe "A definir": quem entrou pela inscrição e ainda não fez o teste de voz.
            $table->boolean('provisorio')->default(false)->after('ordem');
        });

        // Só nos corais que já têm naipes; os novos ganham em Coral::criarNaipesPadrao.
        foreach (DB::table('naipes')->distinct()->pluck('coral_id') as $coralId) {
            if (! DB::table('naipes')->where('coral_id', $coralId)->where('sigla', 'AD')->exists()) {
                DB::table('naipes')->insert([
                    'coral_id' => $coralId, 'nome' => 'A definir', 'sigla' => 'AD', 'ordem' => 99, 'provisorio' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        Schema::create('inscricao_periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_id')->constrained('corais')->restrictOnDelete();
            $table->unsignedSmallInteger('ano');
            $table->date('abre_em');
            $table->date('encerra_em');
            $table->string('mensagem', 500)->nullable();
            $table->timestamps();

            $table->unique(['coral_id', 'ano']);
        });

        // Visual da página pública; vale de um ano para o outro.
        Schema::create('inscricao_paginas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_id')->unique()->constrained('corais')->restrictOnDelete();
            $table->string('logo_path')->nullable();
            $table->string('fundo_path')->nullable();
            $table->string('foco', 10)->default('centro');
            $table->string('cor', 7)->default('#1f4e5f');
            $table->string('chamada', 80)->nullable();
            $table->string('apoio', 300)->nullable();
            $table->string('informacoes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_id')->constrained('corais')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('inscricao_periodos')->restrictOnDelete();
            $table->string('nome');
            $table->string('email');
            $table->string('telefone', 15);
            $table->date('data_nascimento');
            $table->string('experiencia', 500)->nullable();
            $table->string('responsavel_nome')->nullable();
            $table->string('responsavel_telefone', 15)->nullable();
            $table->string('situacao')->default('nova');
            $table->text('anotacoes')->nullable();
            $table->timestamp('consentimento_em');
            $table->string('consentimento_versao', 20);
            $table->foreignId('coralista_id')->nullable()->constrained('coralistas')->nullOnDelete();
            $table->foreignId('analisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('analisado_em')->nullable();
            $table->timestamp('no_grupo_em')->nullable();
            $table->foreignId('no_grupo_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Uma inscrição por pessoa em cada ano, mesmo com dois envios ao mesmo tempo.
            $table->unique(['periodo_id', 'telefone']);
            $table->unique(['periodo_id', 'email']);
            $table->index(['coral_id', 'situacao']);
        });

        // Tabela filha de coralistas: sem coral_id. Feito uma vez, está feito; outro só se a voz mudar.
        Schema::create('testes_voz', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            // Null: fez o teste antes de o sistema registrar.
            $table->date('data')->nullable();
            $table->foreignId('naipe_id')->constrained('naipes');
            $table->foreignId('subnaipe_id')->nullable()->constrained('subnaipes')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->ajustarPerfis(function (array $permissoes) {
            return array_values(array_unique([
                ...$permissoes,
                ...(in_array('coralistas.cadastrar', $permissoes, true) ? self::INSCRICOES : []),
                ...(in_array('coralistas.editar', $permissoes, true) ? [self::TESTE] : []),
            ]));
        });

        $this->criarDiretor();
    }

    public function down(): void
    {
        // O perfil Diretor fica: pode haver gente usando.
        $this->ajustarPerfis(fn (array $permissoes) => array_values(array_diff($permissoes, [...self::INSCRICOES, self::TESTE])));

        Schema::dropIfExists('testes_voz');
        Schema::dropIfExists('inscricoes');
        Schema::dropIfExists('inscricao_paginas');
        Schema::dropIfExists('inscricao_periodos');

        // Com gente em "A definir" o naipe fica, agora como um naipe comum.
        DB::table('naipes')->where('provisorio', true)
            ->whereNotExists(fn ($q) => $q->from('coralistas')->whereColumn('coralistas.naipe_id', 'naipes.id'))
            ->whereNotExists(fn ($q) => $q->from('coralista_naipes')->whereColumn('coralista_naipes.naipe_id', 'naipes.id'))
            ->delete();
        Schema::table('naipes', fn (Blueprint $table) => $table->dropColumn('provisorio'));
        Schema::table('corais', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }

    /** Corais sem um perfil da direção ganham o "Diretor"; onde já existe, ele só recebe as permissões novas. */
    private function criarDiretor(): void
    {
        $padrao = collect(PerfisPadrao::definicoes())->firstWhere('nome', 'Diretor');

        foreach (DB::table('corais')->pluck('id') as $coralId) {
            $existentes = DB::table('perfis')->where('coral_id', $coralId)->get(['id', 'nome', 'permissoes', 'so_proprio_naipe'])
                ->filter(fn ($p) => in_array(mb_strtolower(trim($p->nome)), ['diretor', 'diretora', 'diretoria', 'diretor(a)'], true));

            if ($existentes->isEmpty()) {
                DB::table('perfis')->insert([
                    'coral_id' => $coralId, 'nome' => $padrao['nome'], 'descricao' => $padrao['descricao'],
                    'permissoes' => json_encode($padrao['permissoes']), 'so_proprio_naipe' => false, 'administrador' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                continue;
            }

            foreach ($existentes as $perfil) {
                $permissoes = array_values(array_unique([
                    ...(json_decode($perfil->permissoes, true) ?: []), ...self::INSCRICOES, self::TESTE,
                ]));
                DB::table('perfis')->where('id', $perfil->id)->update(['permissoes' => json_encode($permissoes)]);
            }
        }
    }

    /** @param callable(list<string>): list<string> $novas */
    private function ajustarPerfis(callable $novas): void
    {
        foreach (DB::table('perfis')->get(['id', 'permissoes', 'so_proprio_naipe']) as $perfil) {
            $permissoes = json_decode($perfil->permissoes, true) ?: [];
            $ajustadas = $novas($permissoes);

            // Perfil restrito ao próprio naipe não acessa inscrições nem testes: não recebe (mas pode perder, no down).
            if ($ajustadas !== $permissoes && (! $perfil->so_proprio_naipe || count($ajustadas) < count($permissoes))) {
                DB::table('perfis')->where('id', $perfil->id)->update(['permissoes' => json_encode($ajustadas)]);
            }
        }
    }
};
