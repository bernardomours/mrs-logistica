<?php

namespace Tests\Feature\Operacao;

use App\Actions\Fechamentos\FecharSemana;
use App\Actions\Motoristas\CriarAcessoDoMotorista;
use App\Actions\Viagens\ConfirmarViagem;
use App\Actions\Viagens\RegistrarViagemDoMotorista;
use App\Enums\ViagemStatus;
use App\Livewire\Dashboard\Index as DashboardAdmin;
use App\Livewire\Portal\Dashboard as PortalDashboard;
use App\Livewire\Portal\RegistrarViagem;
use App\Livewire\Portal\Viagens as PortalViagens;
use App\Livewire\Viagens\Index as ViagensIndex;
use App\Models\FechamentoSemanal;
use App\Models\Filial;
use App\Models\Local;
use App\Models\Motorista;
use App\Models\Scopes\FilialScope;
use App\Models\TarifaRota;
use App\Models\User;
use App\Models\Veiculo;
use App\Models\Viagem;
use App\Services\ResumoSemanal;
use App\Support\SemanaIso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** O motorista registra viagens pelo portal; elas ficam aguardando a conferência do escritório (RN-21). */
class RegistrarViagemDoMotoristaTest extends TestCase
{
    use RefreshDatabase;

    private const CPF = '52998224725';

    private Filial $filial;

    private Motorista $motorista;

    private Veiculo $veiculo;

    private Local $origem;

    private Local $destino;

    private User $admin;

    private User $acesso;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-18 10:00:00'); // quarta-feira, semana 47

        $this->filial = Filial::factory()->create();
        $this->motorista = Motorista::factory()->for($this->filial)->create(['nome' => 'Stenyo Silva', 'cpf' => self::CPF, 'comissao_percentual' => '6.00']);
        $this->veiculo = Veiculo::factory()->for($this->filial)->create(['placa' => 'AAA1A11', 'motorista_padrao_id' => $this->motorista->id]);
        $this->origem = Local::factory()->create(['nome' => 'São Sabino/Apodi']);
        $this->destino = Local::factory()->create(['nome' => 'Natal/RN']);
        $this->admin = $this->usuarioComPapel('admin');
        $this->acesso = app(CriarAcessoDoMotorista::class)->handle($this->motorista, $this->admin);
    }

    private function tarifa(string $valor = '4491.69'): TarifaRota
    {
        return TarifaRota::factory()->create([
            'origem_local_id' => $this->origem->id, 'destino_local_id' => $this->destino->id,
            'valor_frete' => $valor, 'vigencia_inicio' => '2026-01-01',
        ]);
    }

    /** @return array{data_viagem: string, origem_local_id: int, destino_local_id: int} */
    private function dados(array $sobrescrever = []): array
    {
        return $sobrescrever + ['data_viagem' => '2026-11-17', 'origem_local_id' => $this->origem->id, 'destino_local_id' => $this->destino->id];
    }

    /** Viagens sem o escopo de filial (o usuário logado nos testes é um motorista, sem filiais no pivô). */
    private function todasAsViagens(): Builder
    {
        return Viagem::withoutGlobalScope(FilialScope::class);
    }

    private function registrar(array $dados = []): Viagem
    {
        return app(RegistrarViagemDoMotorista::class)->handle($this->acesso, $this->dados($dados));
    }

    // ----- Registro -----

    public function test_motorista_registra_viagem_que_fica_aguardando_conferencia(): void
    {
        $tarifa = $this->tarifa();

        Livewire::actingAs($this->acesso)->test(RegistrarViagem::class)
            ->assertSet('form.data_viagem', '2026-11-18')
            ->set('form.data_viagem', '2026-11-17')
            ->set('form.origem_local_id', (string) $this->origem->id)
            ->set('form.destino_local_id', (string) $this->destino->id)
            ->call('registrar')
            ->assertHasNoErrors()->assertRedirect(route('portal.viagens'));

        $viagem = $this->todasAsViagens()->sole();
        $this->assertSame(ViagemStatus::Pendente, $viagem->status);
        $this->assertSame($this->motorista->id, $viagem->motorista_id);
        $this->assertSame($this->veiculo->id, $viagem->veiculo_id);
        $this->assertSame($this->filial->id, $viagem->filial_id);
        $this->assertSame($tarifa->id, $viagem->tarifa_rota_id);
        $this->assertSame('4491.69', (string) $viagem->valor_frete);
        $this->assertSame('6.00', (string) $viagem->comissao_percentual);
        $this->assertSame('269.50', (string) $viagem->comissao_valor);
        $this->assertSame($this->acesso->id, $viagem->created_by);
        $this->assertNull($viagem->observacoes);
    }

    public function test_viagem_pendente_nao_entra_nos_totais_e_aparece_na_lista_do_motorista(): void
    {
        $this->tarifa();
        $this->registrar();

        $resumo = app(ResumoSemanal::class)->paraMotorista($this->motorista, SemanaIso::deData('2026-11-17'));
        $this->assertSame('0.00', (string) $resumo->faturamento);
        $this->assertSame('0.00', (string) $resumo->comissao);
        $this->assertSame(1, $resumo->viagensPendentes);

        Livewire::actingAs($this->acesso)->test(PortalViagens::class)
            ->assertSee('Aguardando conferência')->assertSee('São Sabino/Apodi')->assertSee('Natal/RN')
            ->assertSee('Registrar viagem');
    }

    public function test_rota_sem_tarifa_entra_com_frete_a_definir(): void
    {
        $viagem = $this->registrar();

        $this->assertSame('0.00', (string) $viagem->valor_frete);
        $this->assertSame('0.00', (string) $viagem->comissao_valor);
        $this->assertNull($viagem->tarifa_rota_id);

        Livewire::actingAs($this->acesso)->test(PortalViagens::class)->assertSee('Frete a definir pelo escritório');
    }

    public function test_previa_mostra_frete_e_comissao_da_tarifa_ou_o_aviso_de_sem_tarifa(): void
    {
        $componente = Livewire::actingAs($this->acesso)->test(RegistrarViagem::class)
            ->set('form.origem_local_id', (string) $this->origem->id)
            ->set('form.destino_local_id', (string) $this->destino->id)
            ->assertSee('Rota sem tarifa');

        $this->tarifa();
        $componente->set('form.data_viagem', '2026-11-17')->assertSee('4.491,69')->assertSee('269,50');
    }

    public function test_so_o_veiculo_do_proprio_motorista_e_usado(): void
    {
        $outroVeiculo = Veiculo::factory()->for($this->filial)->create(['placa' => 'ZZZ9Z99']);

        $viagem = $this->registrar();

        $this->assertSame($this->veiculo->id, $viagem->veiculo_id);
        $this->assertNotSame($outroVeiculo->id, $viagem->veiculo_id);
        Livewire::actingAs($this->acesso)->test(RegistrarViagem::class)->assertSee('AAA-1A11')->assertDontSee('ZZZ-9Z99');
    }

    public function test_sem_veiculo_ligado_nao_registra(): void
    {
        $this->veiculo->update(['motorista_padrao_id' => null]);

        try {
            $this->registrar();
            $this->fail('deveria recusar');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('veiculo', $e->errors());
        }

        Livewire::actingAs($this->acesso)->test(RegistrarViagem::class)
            ->assertSee('Nenhum veículo ligado')
            ->set('form.origem_local_id', (string) $this->origem->id)->set('form.destino_local_id', (string) $this->destino->id)
            ->call('registrar')->assertHasErrors('form.veiculo');

        $this->assertSame(0, $this->todasAsViagens()->count());
    }

    public function test_sem_veiculo_padrao_usa_o_ultimo_que_o_motorista_usou(): void
    {
        $this->veiculo->update(['motorista_padrao_id' => null]);
        Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id,
            'data_viagem' => '2026-11-10',
        ]);

        $this->assertSame($this->veiculo->id, $this->registrar()->veiculo_id);
    }

    public function test_validacoes_de_data_e_rota(): void
    {
        $casos = [
            'data futura' => [['data_viagem' => '2026-11-19'], 'data_viagem'],
            'origem igual ao destino' => [['destino_local_id' => $this->origem->id], 'destino_local_id'],
        ];

        foreach ($casos as $nome => [$dados, $campo]) {
            try {
                $this->registrar($dados);
                $this->fail("{$nome}: deveria recusar");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($campo, $e->errors(), $nome);
            }
        }

        $inativo = Local::factory()->create(['ativo' => false]);
        try {
            $this->registrar(['destino_local_id' => $inativo->id]);
            $this->fail('local inativo deveria ser recusado');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('origem_local_id', $e->errors());
        }

        $this->assertSame(0, $this->todasAsViagens()->count());
    }

    public function test_formulario_recusa_data_futura_e_campos_vazios(): void
    {
        Livewire::actingAs($this->acesso)->test(RegistrarViagem::class)
            ->set('form.data_viagem', '2026-11-30')->call('registrar')
            ->assertHasErrors(['form.data_viagem', 'form.origem_local_id', 'form.destino_local_id']);
    }

    public function test_viagem_repetida_no_mesmo_dia_e_rota_e_recusada_mas_cancelada_nao_conta(): void
    {
        $primeira = $this->registrar();

        try {
            $this->registrar();
            $this->fail('deveria recusar a repetida');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data_viagem', $e->errors());
        }

        $primeira->update(['status' => ViagemStatus::Cancelada]);

        $this->assertNotSame($primeira->id, $this->registrar()->id);
    }

    public function test_semana_fechada_nao_aceita_registro(): void
    {
        FechamentoSemanal::factory()->doMotorista($this->motorista)->daSemana(SemanaIso::deData('2026-11-17'))->create();

        $this->expectException(ValidationException::class);

        $this->registrar();
    }

    public function test_motorista_so_lanca_viagem_da_semana_anterior_ou_da_atual(): void
    {
        // Hoje é quarta, semana 47: a semana 46 (09 a 15/11) ainda é aceita; a 45 não.
        $anterior = $this->registrar(['data_viagem' => '2026-11-12']);
        $this->assertSame('2026-11-12', $anterior->data_viagem->toDateString());

        try {
            $this->registrar(['data_viagem' => '2026-11-06']);
            $this->fail('Registrar em semana encerrada deveria ser recusado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data_viagem', $e->errors());
        }

        $this->assertSame(1, $this->todasAsViagens()->count());

        $this->actingAs($this->acesso)->get(route('portal.viagens.registrar'))->assertOk()->assertSee('min="2026-11-09"', false);
    }

    // ----- Edição pelo motorista -----

    public function test_motorista_edita_a_propria_viagem_que_volta_para_conferencia(): void
    {
        $this->tarifa();
        $viagem = $this->registrar();
        app(ConfirmarViagem::class)->handle($viagem, $this->admin);
        $outroDestino = Local::factory()->create(['nome' => 'Mossoró/RN']);

        Livewire::actingAs($this->acesso)->test(RegistrarViagem::class, ['viagem' => $viagem->id])
            ->assertSee('Editar viagem')
            ->assertSet('form.destino_local_id', (string) $this->destino->id)
            ->set('form.destino_local_id', (string) $outroDestino->id)
            ->call('registrar')->assertHasNoErrors()->assertRedirect(route('portal.viagens'));

        $viagem->refresh();
        $this->assertSame(ViagemStatus::Pendente, $viagem->status);
        $this->assertSame($outroDestino->id, $viagem->destino_local_id);
        $this->assertSame('0.00', (string) $viagem->valor_frete, 'rota sem tarifa: frete a definir');
        $this->assertSame($this->acesso->id, $viagem->updated_by);
    }

    public function test_motorista_nao_edita_viagem_fora_da_janela_nem_de_outro_motorista(): void
    {
        $antiga = Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id,
            'data_viagem' => '2026-11-04', 'status' => ViagemStatus::Concluida,
        ]);
        $outroMotorista = Motorista::factory()->for($this->filial)->create();
        $deOutro = Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $outroMotorista->id, 'veiculo_id' => $this->veiculo->id,
            'data_viagem' => '2026-11-17', 'status' => ViagemStatus::Concluida,
        ]);

        $this->actingAs($this->acesso)->get(route('portal.viagens.editar', $antiga))->assertNotFound();
        $this->actingAs($this->acesso)->get(route('portal.viagens.editar', $deOutro))->assertNotFound();
    }

    public function test_lista_do_portal_mostra_editar_so_nas_viagens_editaveis(): void
    {
        $viagem = $this->registrar();

        $this->actingAs($this->acesso)->get(route('portal.viagens'))->assertOk()
            ->assertSee(route('portal.viagens.editar', $viagem), false);

        Viagem::withoutGlobalScope(FilialScope::class)->whereKey($viagem->id)->update(['data_viagem' => '2026-11-04']);

        $this->actingAs($this->acesso)->get(route('portal.viagens', ['semana' => '2026-W45']))->assertOk()
            ->assertDontSee(route('portal.viagens.editar', $viagem), false);
    }

    // ----- Segurança -----

    public function test_todo_motorista_do_portal_acessa_e_registra_sem_permissao_extra(): void
    {
        $this->assertSame(['portal.acessar'], $this->acesso->getAllPermissions()->pluck('name')->all());

        $this->actingAs($this->acesso)->get(route('portal.viagens.registrar'))->assertOk();
        $this->actingAs($this->acesso)->get(route('portal.viagens'))->assertOk()->assertSee('Registrar viagem');
        $this->actingAs($this->acesso)->get(route('portal.dashboard'))->assertOk()->assertSee('Registrar viagem');
    }

    public function test_usuario_sem_acesso_ao_portal_nao_registra(): void
    {
        $this->acesso->roles()->detach();
        $this->acesso->syncPermissions([]);

        $semAcesso = $this->acesso->fresh();
        $this->actingAs($semAcesso)->get(route('portal.viagens.registrar'))->assertForbidden();
    }

    public function test_usuario_do_painel_nao_registra_viagem_do_motorista(): void
    {
        $this->actingAs($this->admin)->get(route('portal.viagens.registrar'))->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(RegistrarViagemDoMotorista::class)->handle($this->usuarioComPapel('operacional'), $this->dados());
    }

    public function test_motorista_inativo_nao_registra(): void
    {
        $this->motorista->update(['ativo' => false]);

        $this->expectException(AuthorizationException::class);
        $this->registrar();
    }

    public function test_motorista_nao_edita_cancela_nem_exclui_pelo_portal(): void
    {
        foreach (['editar', 'cancelar', 'excluir', 'atualizar', 'confirmar'] as $metodo) {
            $this->assertFalse(method_exists(PortalViagens::class, $metodo), "Portal\\Viagens não deve ter {$metodo}()");
            $this->assertFalse(method_exists(RegistrarViagem::class, $metodo), "Portal\\RegistrarViagem não deve ter {$metodo}()");
        }

        $viagem = $this->registrar();

        // Fora do escopo de filial a viagem some (404); sem permissão a lista responde 403.
        $this->assertContains($this->actingAs($this->acesso)->get(route('viagens.edit', $viagem))->status(), [403, 404]);
        $this->actingAs($this->acesso)->get(route('viagens.index'))->assertForbidden();
    }

    public function test_motorista_so_ve_as_proprias_viagens(): void
    {
        $outro = Motorista::factory()->for($this->filial)->create(['nome' => 'Fantasma Rival']);
        $outroVeiculo = Veiculo::factory()->for($this->filial)->create();
        Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $outro->id, 'veiculo_id' => $outroVeiculo->id, 'data_viagem' => '2026-11-17',
            'status' => ViagemStatus::Pendente, 'origem_local_id' => Local::factory()->create(['nome' => 'Rota Secreta']),
        ]);
        $this->registrar();

        Livewire::actingAs($this->acesso)->test(PortalViagens::class)
            ->assertSee('São Sabino/Apodi')->assertDontSee('Rota Secreta');
    }

    public function test_menu_do_portal_tem_viagens_e_dashboard_tem_o_atalho(): void
    {
        $this->actingAs($this->acesso)->get(route('portal.dashboard'))
            ->assertOk()->assertSee(route('portal.viagens'), false)->assertSee(route('portal.viagens.registrar'), false);
    }

    // ----- Conferência pelo escritório -----

    public function test_escritorio_confirma_e_a_viagem_passa_a_somar(): void
    {
        $this->tarifa();
        $viagem = $this->registrar();

        $confirmada = app(ConfirmarViagem::class)->handle($viagem, $this->admin);

        $this->assertSame(ViagemStatus::Concluida, $confirmada->status);
        $this->assertSame($this->admin->id, $confirmada->updated_by);
        $resumo = app(ResumoSemanal::class)->paraMotorista($this->motorista, SemanaIso::deData('2026-11-17'));
        $this->assertSame('4491.69', (string) $resumo->faturamento);
        $this->assertSame('269.50', (string) $resumo->comissao);
        $this->assertSame(0, $resumo->viagensPendentes);
    }

    public function test_nao_confirma_sem_frete_definido_ate_o_escritorio_editar(): void
    {
        $viagem = $this->registrar();

        try {
            app(ConfirmarViagem::class)->handle($viagem, $this->admin);
            $this->fail('deveria exigir o frete');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('valor_frete', $e->errors());
        }

        $viagem->update(['valor_frete' => '1000.00']);
        $this->assertSame('60.00', (string) app(ConfirmarViagem::class)->handle($viagem->fresh(), $this->admin)->comissao_valor);
    }

    public function test_so_confirma_viagem_pendente_com_permissao_e_semana_aberta(): void
    {
        $this->tarifa();
        $viagem = $this->registrar();
        $concluida = Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id,
            'data_viagem' => '2026-11-12', 'status' => ViagemStatus::Concluida,
        ]);

        try {
            app(ConfirmarViagem::class)->handle($concluida, $this->admin);
            $this->fail('já concluída');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        try {
            app(ConfirmarViagem::class)->handle($viagem, $this->usuarioComPapel('consulta', [$this->filial]));
            $this->fail('sem permissão');
        } catch (AuthorizationException) {
            $this->assertSame(ViagemStatus::Pendente, $viagem->fresh()->status);
        }

        FechamentoSemanal::factory()->doMotorista($this->motorista)->daSemana(SemanaIso::deData('2026-11-17'))->create();
        $this->expectException(ValidationException::class);
        app(ConfirmarViagem::class)->handle($viagem, $this->admin);
    }

    public function test_lista_do_escritorio_mostra_aguardando_conferencia_e_confirma(): void
    {
        $this->tarifa();
        $viagem = $this->registrar();

        Livewire::actingAs($this->admin)->test(ViagensIndex::class)
            ->assertSee('aguarda conferência')->assertSee('Aguardando conferência')->assertSee('Confirmar')
            ->set('status', 'pendente')->assertSee('São Sabino/Apodi')
            ->call('confirmar', $viagem->id)->assertDispatched('toast');

        $this->assertSame(ViagemStatus::Concluida, $viagem->fresh()->status);
    }

    public function test_lista_avisa_quando_o_frete_ainda_precisa_ser_definido(): void
    {
        $viagem = $this->registrar();

        Livewire::actingAs($this->admin)->test(ViagensIndex::class)
            ->assertSee('A definir')
            ->call('confirmar', $viagem->id)->assertDispatched('toast');

        $this->assertSame(ViagemStatus::Pendente, $viagem->fresh()->status);
    }

    public function test_dashboard_do_escritorio_alerta_das_viagens_aguardando(): void
    {
        $this->registrar();

        Livewire::actingAs($this->admin)->test(DashboardAdmin::class)
            ->assertSee('viagem aguarda')->assertSee('conferência')->assertSee('Conferir');
    }

    public function test_semana_com_viagem_pendente_nao_fecha(): void
    {
        $this->tarifa();
        $viagem = $this->registrar();

        try {
            app(FecharSemana::class)->handle($this->motorista, SemanaIso::deData('2026-11-17'), $this->admin);
            $this->fail('deveria bloquear');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('aguardando conferência', $e->errors()['semana'][0]);
        }

        app(ConfirmarViagem::class)->handle($viagem, $this->admin);
        $this->assertSame('4491.69', (string) app(FecharSemana::class)->handle($this->motorista, SemanaIso::deData('2026-11-17'), $this->admin)->total_faturamento);
    }

    public function test_dashboard_do_motorista_nao_soma_a_pendente_na_comissao(): void
    {
        $this->tarifa();
        $this->registrar();

        Livewire::actingAs($this->acesso)->test(PortalDashboard::class)
            ->set('semana', '2026-W47')
            ->assertSee('Aguardando conferência')->assertSee('Registrar viagem');
    }
}
