<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Coralista;
use App\Models\Ensaio;
use App\Models\Envio;
use App\Models\Evento;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WhatsappIndividualTest extends TestCase
{
    use RefreshDatabase;

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    public function test_registra_a_conversa_com_o_coralista_e_a_origem(): void
    {
        $coralista = Coralista::factory()->create(['consentimento_em' => now()]);
        $evento = Evento::factory()->create();

        $this->actingAs($this->secretaria())->post(route('whatsapp.conversas.store'), [
            'coralista_id' => $coralista->id,
            'texto' => 'Você confirma presença?',
            'referencia' => "evento:{$evento->id}",
        ])->assertRedirect();

        $envio = Envio::sole();
        $this->assertSame($coralista->id, $envio->coralista_id);
        $this->assertNull($envio->grupo_whatsapp_id);
        $this->assertTrue($envio->enviavel->is($evento));
    }

    public function test_sem_consentimento_nao_ha_conversa(): void
    {
        $coralista = Coralista::factory()->create(['consentimento_em' => null]);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->post(route('whatsapp.conversas.store'), [
            'coralista_id' => $coralista->id, 'texto' => 'Oi',
        ])->assertStatus(422);

        $this->actingAs($secretaria)->get(route('coralistas.show', $coralista))
            ->assertInertia(fn (Assert $page) => $page->where('coralista.whatsapp', null));
    }

    public function test_lider_so_chama_o_proprio_naipe(): void
    {
        [$s, $t] = Naipe::factory()->count(2)->create();
        $tenor = Coralista::factory()->create(['naipe_id' => $t->id, 'consentimento_em' => now()]);
        $soprano = Coralista::factory()->create(['naipe_id' => $s->id, 'consentimento_em' => now()]);
        $lider = User::factory()->chefeDe($s)->create();

        $this->actingAs($lider)->post(route('whatsapp.conversas.store'), [
            'coralista_id' => $tenor->id, 'texto' => 'Oi',
        ])->assertForbidden();

        $this->actingAs($lider)->post(route('whatsapp.conversas.store'), [
            'coralista_id' => $soprano->id, 'texto' => 'Oi',
        ])->assertRedirect();
    }

    public function test_lembrete_de_ensaio_fica_ligado_ao_ensaio(): void
    {
        $ensaio = Ensaio::factory()->create();
        $grupo = GrupoWhatsapp::create(['nome' => 'Geral', 'link_convite' => 'https://chat.whatsapp.com/abc']);

        $this->actingAs($this->secretaria())->post(route('whatsapp.envios.store'), [
            'grupo_whatsapp_id' => $grupo->id,
            'texto' => 'Lembrete de ensaio',
            'referencia' => "ensaio:{$ensaio->id}",
        ])->assertRedirect();

        $this->assertSame('ensaio', Envio::sole()->enviavel_type);
    }

    public function test_aniversariante_sem_consentimento_nao_tem_botao(): void
    {
        $com = Coralista::factory()->create(['data_nascimento' => today()->subYears(30), 'consentimento_em' => now()]);
        Coralista::factory()->create(['data_nascimento' => today()->subYears(40), 'consentimento_em' => null]);

        $this->actingAs($this->secretaria())->get(route('coralistas.aniversariantes'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('aniversariantes', fn ($lista) => collect($lista)->where('whatsapp', '!=', null)->pluck('id')->all() === [$com->id]));
    }
}
