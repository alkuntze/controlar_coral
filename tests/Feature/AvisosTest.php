<?php

namespace Tests\Feature;

use App\Enums\Canal;
use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Mail\AvisoMail;
use App\Models\Aviso;
use App\Models\Coralista;
use App\Models\Envio;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AvisosTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    public function test_secretaria_cria_aviso_para_alguns_naipes(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->post(route('avisos.store'), [
            'titulo' => 'Ensaio de naipe', 'corpo' => 'Sábado às 15h', 'para_todos' => '0',
        ])->assertSessionHasErrors('naipes');

        $this->actingAs($secretaria)->post(route('avisos.store'), [
            'titulo' => 'Ensaio de naipe', 'corpo' => 'Sábado às 15h', 'para_todos' => '0', 'naipes' => [$s->id, $t->id],
        ])->assertRedirect();

        $aviso = Aviso::sole();
        $this->assertFalse($aviso->para_todos);
        $this->assertSame($secretaria->id, $aviso->user_id);
        $this->assertEqualsCanonicalizing([$s->id, $t->id], $aviso->naipes->pluck('id')->all());
    }

    public function test_lider_so_escreve_para_o_proprio_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $lider = User::factory()->chefeDe($s)->create();

        $this->actingAs($lider)->post(route('avisos.store'), [
            'titulo' => 'Aviso', 'corpo' => 'Texto', 'para_todos' => '1', 'naipes' => [$t->id],
        ])->assertRedirect();

        $aviso = Aviso::sole();
        $this->assertFalse($aviso->para_todos);
        $this->assertSame([$s->id], $aviso->naipes->pluck('id')->all());
    }

    public function test_lider_ve_os_avisos_de_todos_e_do_proprio_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $lider = User::factory()->chefeDe($s)->create();
        $geral = Aviso::factory()->create(['titulo' => 'Geral']);
        $doNaipe = Aviso::factory()->create(['titulo' => 'Sopranos', 'para_todos' => false]);
        $doNaipe->naipes()->attach($s);
        $outro = Aviso::factory()->create(['titulo' => 'Tenores', 'para_todos' => false]);
        $outro->naipes()->attach($t);

        $this->actingAs($lider)->get(route('avisos.index'))
            ->assertInertia(fn (Assert $page) => $page->has('avisos.data', 2));
        $this->actingAs($lider)->get(route('avisos.show', $geral))->assertOk();
        $this->actingAs($lider)->get(route('avisos.show', $outro))->assertForbidden();

        // Só edita o que escreveu.
        $this->actingAs($lider)->get(route('avisos.edit', $doNaipe))->assertForbidden();
    }

    public function test_email_vai_so_para_ativos_com_email_e_consentimento(): void
    {
        Mail::fake();
        [$s, $t] = Naipe::factory()->count(2)->create();
        $com = ['naipe_id' => $s->id, 'consentimento_em' => now()];
        $recebe = Coralista::factory()->create($com);
        Coralista::factory()->create([...$com, 'email' => null]);
        Coralista::factory()->create([...$com, 'consentimento_em' => null]);
        Coralista::factory()->situacao(SituacaoCoralista::Afastado)->create($com);
        Coralista::factory()->create([...$com, 'naipe_id' => $t->id]);
        $aviso = Aviso::factory()->create(['para_todos' => false]);
        $aviso->naipes()->attach($s);

        $this->actingAs($this->secretaria())->post(route('avisos.email', $aviso))->assertSessionHas('sucesso');

        Mail::assertSent(AvisoMail::class, 1);
        Mail::assertSent(AvisoMail::class, fn (AvisoMail $m) => $m->hasTo($recebe->email));
        $this->assertNotNull($aviso->fresh()->email_enviado_em);
        $envio = Envio::sole();
        $this->assertSame(Canal::Email, $envio->canal);
        $this->assertTrue($envio->enviavel->is($aviso));
    }

    public function test_sem_destinatario_nao_envia(): void
    {
        Mail::fake();
        $aviso = Aviso::factory()->create();

        $this->actingAs($this->secretaria())->post(route('avisos.email', $aviso))->assertSessionHas('erro');

        Mail::assertNothingSent();
        $this->assertNull($aviso->fresh()->email_enviado_em);
    }

    public function test_excluir_aviso_mantem_o_registro_do_envio(): void
    {
        $aviso = Aviso::factory()->create();
        $aviso->envios()->create(['canal' => Canal::Email, 'texto' => 'x', 'user_id' => $this->secretaria()->id]);

        $this->actingAs($this->secretaria())->delete(route('avisos.destroy', $aviso))->assertRedirect(route('avisos.index'));

        $this->assertDatabaseCount('avisos', 0);
        $this->assertNull(Envio::sole()->enviavel_type);
    }
}
