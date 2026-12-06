<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A migração do banco que já está em produção: monta o banco no estado anterior (um coral só,
 * perfil fixo em users), roda as migrations do multi-coral e confere que nada se perdeu.
 */
class MigracaoMultiCoralTest extends TestCase
{
    /** As migrations do multi-coral, da última para a primeira. */
    private const PASSOS = 3;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate:fresh');
        Artisan::call('migrate:rollback', ['--step' => self::PASSOS]);
    }

    private function legado(): array
    {
        $agora = now();
        $naipe = DB::table('naipes')->insertGetId(['nome' => 'Tenor', 'sigla' => 'T', 'ordem' => 1, 'created_at' => $agora, 'updated_at' => $agora]);
        $lider = DB::table('coralistas')->insertGetId(['nome' => 'João', 'data_entrada' => '2020-01-01', 'naipe_id' => $naipe, 'situacao' => 'ativo', 'created_at' => $agora, 'updated_at' => $agora]);
        DB::table('naipes')->where('id', $naipe)->update(['lider_coralista_id' => $lider]);
        DB::table('ocasioes')->insert(['nome' => 'Natal', 'ordem' => 1, 'created_at' => $agora, 'updated_at' => $agora]);

        $usuario = fn (string $email, string $perfil, array $extra = []) => DB::table('users')->insertGetId([
            'name' => $email, 'email' => $email, 'password' => 'x', 'perfil' => $perfil, 'ativo' => true,
            'created_at' => $agora, 'updated_at' => $agora, ...$extra,
        ]);

        $ids = [
            'master' => $usuario('master@x', 'admin', ['master' => true]),
            'regente' => $usuario('regente@x', 'regente'),
            'secretaria' => $usuario('sec@x', 'secretaria', ['ativo' => false]),
            'chefe' => $usuario('chefe@x', 'chefe_naipe', ['coralista_id' => $lider]),
        ];

        DB::table('atividades')->insert([
            ['acao' => 'criou', 'alvo_tipo' => 'coralista', 'alvo_id' => $lider, 'user_id' => $ids['regente'], 'created_at' => $agora],
            ['acao' => 'entrou', 'alvo_tipo' => 'user', 'alvo_id' => $ids['regente'], 'user_id' => $ids['regente'], 'created_at' => $agora],
        ]);

        return $ids + ['naipe' => $naipe, 'lider' => $lider];
    }

    public function test_dados_existentes_vao_para_o_coral_1_com_os_mesmos_acessos(): void
    {
        $ids = $this->legado();

        Artisan::call('migrate');

        $coral = DB::table('corais')->sole();
        foreach (['naipes', 'coralistas', 'ocasioes'] as $tabela) {
            $this->assertSame(0, DB::table($tabela)->whereNull('coral_id')->count(), $tabela);
            $this->assertSame(1, DB::table($tabela)->where('coral_id', $coral->id)->count(), $tabela);
        }

        $this->assertSame($coral->id, DB::table('atividades')->where('acao', 'criou')->value('coral_id'));
        $this->assertNull(DB::table('atividades')->where('acao', 'entrou')->value('coral_id'));

        $perfil = fn (int $userId) => DB::table('coral_usuarios')->join('perfis', 'perfis.id', '=', 'coral_usuarios.perfil_id')
            ->where('user_id', $userId)->first(['perfis.nome', 'coral_usuarios.ativo', 'coral_usuarios.coralista_id']);

        $this->assertSame(4, DB::table('coral_usuarios')->count());
        $this->assertSame('Administrador', $perfil($ids['master'])->nome);
        $this->assertSame('Regente', $perfil($ids['regente'])->nome);
        $this->assertSame('Secretária', $perfil($ids['secretaria'])->nome);
        $this->assertFalse((bool) $perfil($ids['secretaria'])->ativo);
        $this->assertSame('Chefe de naipe', $perfil($ids['chefe'])->nome);
        $this->assertSame($ids['lider'], (int) $perfil($ids['chefe'])->coralista_id);

        // A conta passa a valer (a desativação agora é no coral).
        $this->assertTrue((bool) User::find($ids['secretaria'])->ativo);
        $this->assertSame(5, DB::table('perfis')->count());
    }

    public function test_rollback_devolve_o_estado_anterior(): void
    {
        $ids = $this->legado();

        Artisan::call('migrate');
        Artisan::call('migrate:rollback', ['--step' => self::PASSOS]);

        $this->assertFalse((bool) DB::table('users')->where('id', $ids['secretaria'])->value('ativo'));
        $this->assertSame(1, DB::table('coralistas')->count());
        $this->assertSame(4, DB::table('users')->count());
    }

    public function test_instalacao_nova_nao_cria_coral(): void
    {
        Artisan::call('migrate');

        $this->assertSame(0, DB::table('corais')->count());
    }
}
