<?php

namespace Tests\Feature;

use App\Enums\Canal;
use App\Enums\Perfil;
use App\Models\Envio;
use App\Models\GrupoWhatsapp;
use App\Models\Naipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WhatsappTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://chat.whatsapp.com/AbCdEfGhIj1234567890Kl';

    private function secretaria(): User
    {
        return User::factory()->create(['perfil' => Perfil::Secretaria]);
    }

    public function test_secretaria_cadastra_grupo(): void
    {
        $this->actingAs($this->secretaria())->post(route('whatsapp.grupos.store'), [
            'nome' => 'Coral – Geral',
            'descricao' => 'Todos os coralistas',
            'link_convite' => '  '.self::LINK.'  ',
            'ativo' => '1',
        ])->assertRedirect(route('whatsapp.grupos.index'));

        $grupo = GrupoWhatsapp::sole();
        $this->assertSame(self::LINK, $grupo->link_convite);
        $this->assertTrue($grupo->ativo);
    }

    public function test_link_precisa_ser_convite_do_whatsapp_e_nome_unico(): void
    {
        GrupoWhatsapp::factory()->create(['nome' => 'Líderes']);

        $this->actingAs($this->secretaria())->post(route('whatsapp.grupos.store'), [
            'nome' => 'Líderes',
            'link_convite' => 'https://exemplo.com/grupo',
        ])->assertSessionHasErrors(['nome', 'link_convite']);
    }

    public function test_envio_fica_registrado_no_historico(): void
    {
        $grupo = GrupoWhatsapp::factory()->create(['nome' => 'Líderes']);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->post(route('whatsapp.envios.store'), [
            'grupo_whatsapp_id' => $grupo->id,
            'texto' => 'Reunião de líderes amanhã às 19h.',
        ])->assertSessionHas('sucesso', 'Mensagem copiada. Cole no grupo Líderes e envie.');

        $envio = Envio::sole();
        $this->assertSame(Canal::Whatsapp, $envio->canal);
        $this->assertSame($grupo->id, $envio->grupo_whatsapp_id);
        $this->assertSame($secretaria->id, $envio->user_id);
        $this->assertNull($envio->enviavel_type);

        $this->actingAs($secretaria)->get(route('whatsapp.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('grupos', 1)
                ->where('envios.data.0.grupo', 'Líderes')
                ->where('envios.data.0.texto', 'Reunião de líderes amanhã às 19h.'));
    }

    public function test_grupo_inativo_nao_aparece_nem_recebe(): void
    {
        $inativo = GrupoWhatsapp::factory()->create(['ativo' => false]);
        $secretaria = $this->secretaria();

        $this->actingAs($secretaria)->get(route('whatsapp.index'))
            ->assertInertia(fn (Assert $page) => $page->has('grupos', 0));

        $this->actingAs($secretaria)->post(route('whatsapp.envios.store'), [
            'grupo_whatsapp_id' => $inativo->id,
            'texto' => 'Oi',
        ])->assertSessionHasErrors('grupo_whatsapp_id');
    }

    public function test_grupo_com_envios_nao_e_excluido(): void
    {
        $grupo = GrupoWhatsapp::factory()->create();
        $secretaria = $this->secretaria();
        $this->actingAs($secretaria)->post(route('whatsapp.envios.store'), ['grupo_whatsapp_id' => $grupo->id, 'texto' => 'Oi']);

        $this->actingAs($secretaria)->delete(route('whatsapp.grupos.destroy', $grupo))->assertSessionHas('erro');
        $this->assertNotNull($grupo->fresh());

        $vazio = GrupoWhatsapp::factory()->create();
        $this->actingAs($secretaria)->delete(route('whatsapp.grupos.destroy', $vazio))->assertSessionHas('sucesso');
        $this->assertNull($vazio->fresh());
    }

    public function test_lider_de_naipe_nao_envia_nem_cadastra(): void
    {
        $chefe = User::factory()->chefeDe(Naipe::factory()->create())->create();
        $grupo = GrupoWhatsapp::factory()->create();

        $this->actingAs($chefe)->get(route('whatsapp.index'))->assertForbidden();
        $this->actingAs($chefe)->get(route('whatsapp.grupos.index'))->assertForbidden();
        $this->actingAs($chefe)->post(route('whatsapp.envios.store'), ['grupo_whatsapp_id' => $grupo->id, 'texto' => 'Oi'])
            ->assertForbidden();
    }
}
