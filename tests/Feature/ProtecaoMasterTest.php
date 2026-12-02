<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtecaoMasterTest extends TestCase
{
    use RefreshDatabase;

    private function master(): User
    {
        return User::factory()->admin()->create(['master' => true]);
    }

    public function test_master_nao_pode_ser_rebaixado(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->master()->update(['perfil' => Perfil::Regente]);
    }

    public function test_master_nao_pode_ser_desativado(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->master()->forceFill(['ativo' => false])->save();
    }

    public function test_master_nao_perde_a_marca(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->master()->forceFill(['master' => false])->save();
    }

    public function test_master_nao_pode_ser_excluido(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->master()->delete();
    }

    public function test_master_pode_mudar_nome_e_email(): void
    {
        $master = $this->master();
        $master->update(['name' => 'Novo Nome', 'email' => 'novo@teste.local']);

        $this->assertSame('Novo Nome', $master->fresh()->name);
    }

    public function test_so_existe_um_master(): void
    {
        $this->master();

        $this->expectException(QueryException::class);
        User::factory()->admin()->create(['master' => true]);
    }

    public function test_outro_admin_pode_ser_rebaixado(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->update(['perfil' => Perfil::Regente]);

        $this->assertSame(Perfil::Regente, $admin->fresh()->perfil);
    }
}
