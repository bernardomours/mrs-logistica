<?php

namespace Tests\Feature\Administracao;

use App\Enums\AcessoDaFilial;
use App\Models\Filial;
use App\Models\User;
use App\Services\AcessoDoResponsavel;
use App\Support\CatalogoDePermissoes;
use App\Support\PapeisDoSistema;
use Database\Seeders\PapeisEPermissoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Perfis de acesso: três perfis fixos (Administrador, Filial, Motorista), tela somente de consulta. */
class PapeisTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_descreve_todas_as_permissoes_do_sistema_e_nada_a_mais(): void
    {
        $reais = PapeisEPermissoesSeeder::permissoes();
        $catalogo = array_keys(CatalogoDePermissoes::todas());

        $this->assertEqualsCanonicalizing($reais, $catalogo);
        $this->assertSame(count($catalogo), count(array_unique($catalogo)), 'permissão repetida em dois grupos');
    }

    public function test_tela_mostra_os_tres_perfis_e_a_matriz(): void
    {
        $admin = $this->usuarioComPapel('admin');

        $this->actingAs($admin)->get(route('papeis.index'))->assertOk()
            ->assertSee('Perfis de acesso')
            ->assertSee('Administrador')->assertSee('Filial')->assertSee('Motorista')
            ->assertSee('Visualizar e editar')
            ->assertDontSee('Novo papel');
    }

    public function test_so_o_administrador_acessa(): void
    {
        $this->actingAs($this->usuarioComPapel('filial', [Filial::factory()->create()]))
            ->get(route('papeis.index'))->assertForbidden();
    }

    public function test_seeder_cria_so_os_perfis_do_sistema_com_as_permissoes_fixas(): void
    {
        $this->semearPapeis();

        Role::findByName('filial')->syncPermissions(['viagens.ver']);
        Role::findByName('admin')->revokePermissionTo('papeis.gerenciar');

        $this->seed(PapeisEPermissoesSeeder::class);

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('papeis.gerenciar'));
        $this->assertTrue(Role::findByName('filial')->hasPermissionTo('motoristas.ver'));
        $this->assertFalse(Role::findByName('filial')->hasPermissionTo('viagens.criar'));
        $this->assertTrue(Role::findByName('filial_edicao')->hasPermissionTo('viagens.criar'));
        $this->assertEqualsCanonicalizing(['portal.acessar'], Role::findByName('motorista')->permissions->pluck('name')->all());
        $this->assertNull(Role::where('name', 'gestor')->first());
    }

    public function test_filial_com_visualizar_e_editar_libera_a_edicao_ao_responsavel(): void
    {
        $filial = Filial::factory()->create(['acesso_responsavel' => AcessoDaFilial::Visualizar]);
        $dono = $this->usuarioComPapel('filial', [$filial]);

        $this->assertTrue($dono->can('viagens.ver'));
        $this->assertFalse($dono->can('viagens.criar'));

        $filial->update(['acesso_responsavel' => AcessoDaFilial::Editar]);
        app(AcessoDoResponsavel::class)->sincronizarFilial($filial);

        $dono = User::find($dono->id);
        $this->assertTrue($dono->hasRole(PapeisDoSistema::FILIAL_EDICAO));
        $this->assertTrue($dono->can('viagens.criar'));
        $this->assertSame(PapeisDoSistema::FILIAL, $dono->perfil(), 'o papel interno não aparece como perfil');

        $filial->update(['acesso_responsavel' => AcessoDaFilial::Visualizar]);
        app(AcessoDoResponsavel::class)->sincronizarFilial($filial);

        $this->assertFalse(User::find($dono->id)->hasRole(PapeisDoSistema::FILIAL_EDICAO));
    }

    public function test_rotulos_dos_perfis_em_portugues(): void
    {
        $this->assertSame('Administrador', PapeisDoSistema::rotulo('admin'));
        $this->assertSame('Filial', PapeisDoSistema::rotulo('filial'));
        $this->assertSame('Motorista', PapeisDoSistema::rotulo('motorista'));
        $this->assertSame('Sem perfil', PapeisDoSistema::rotulo(null));
    }
}
