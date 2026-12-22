<?php

namespace Tests\Feature\Administracao;

use App\Livewire\Perfil\Index as Perfil;
use App\Models\Filial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Perfil do usuário: nome e senha editáveis; filial e perfil de acesso só para leitura. */
class PerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_mostra_nome_filial_e_perfil_de_acesso(): void
    {
        $filial = Filial::factory()->create(['nome' => 'Filial CCR']);
        $dono = $this->usuarioComPapel('filial', [$filial], ['name' => 'Carlos Dono']);

        $this->actingAs($dono)->get(route('perfil'))->assertOk()
            ->assertSee('Carlos Dono')->assertSee('Filial CCR')->assertSee('Filial')
            ->assertSee(route('termos'), false)->assertSee(route('privacidade'), false);
    }

    public function test_altera_o_proprio_nome(): void
    {
        $usuario = $this->usuarioComPapel('admin', [], ['name' => 'Nome Antigo']);

        Livewire::actingAs($usuario)->test(Perfil::class)
            ->set('nome', 'Nome Novo')->call('salvarNome')->assertHasNoErrors();

        $this->assertSame('Nome Novo', $usuario->fresh()->name);
    }

    public function test_troca_a_senha_conferindo_a_atual(): void
    {
        $usuario = $this->usuarioComPapel('admin', [], ['password' => 'Antiga123']);

        Livewire::actingAs($usuario)->test(Perfil::class)
            ->set('senha_atual', 'Errada123')->set('nova_senha', 'Nova12345')->set('nova_senha_confirmation', 'Nova12345')
            ->call('salvarSenha')->assertHasErrors('senha_atual');

        Livewire::actingAs($usuario)->test(Perfil::class)
            ->set('senha_atual', 'Antiga123')->set('nova_senha', 'Nova12345')->set('nova_senha_confirmation', 'Nova12345')
            ->call('salvarSenha')->assertHasNoErrors();

        $this->assertTrue(Hash::check('Nova12345', $usuario->fresh()->password));
    }

    public function test_motorista_e_levado_aos_dados_pessoais_do_portal(): void
    {
        $motorista = $this->usuarioComPapel('motorista');

        Livewire::actingAs($motorista)->test(Perfil::class)->assertRedirect(route('portal.dados'));
    }

    public function test_termos_e_politica_abrem_sem_login(): void
    {
        $this->get(route('termos'))->assertOk()->assertSee('Termos e condições de uso')->assertSee('[RAZÃO SOCIAL]');
        $this->get(route('privacidade'))->assertOk()->assertSee('Política de privacidade')->assertSee('LGPD');
    }
}
