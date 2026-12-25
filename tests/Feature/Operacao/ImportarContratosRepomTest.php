<?php

namespace Tests\Feature\Operacao;

use App\Actions\Viagens\AnalisarContratosRepom;
use App\Actions\Viagens\ImportarContratosRepom;
use App\Enums\ViagemStatus;
use App\Livewire\Viagens\Importar;
use App\Livewire\Viagens\Index as ViagensIndex;
use App\Models\FechamentoSemanal;
use App\Models\Filial;
use App\Models\Local;
use App\Models\Motorista;
use App\Models\TarifaRota;
use App\Models\User;
use App\Models\Veiculo;
use App\Models\Viagem;
use App\Services\ContratoRepomIlegivel;
use App\Services\LeitorDeContratoRepom;
use App\Support\SemanaIso;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** Importação de viagens pelos contratos Repom em PDF: o frete gravado é o valor líquido. */
class ImportarContratosRepomTest extends TestCase
{
    use RefreshDatabase;

    private const CPF = '52998224725';

    private Filial $filial;

    private Motorista $motorista;

    private Veiculo $veiculo;

    private Local $saoSabino;

    private Local $rusbana;

    private Local $natal;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-17 10:00:00'); // quinta-feira, semana 51

        $this->filial = Filial::factory()->create();
        $this->motorista = Motorista::factory()->for($this->filial)->create(['nome' => 'Pedro Sousa', 'cpf' => self::CPF, 'comissao_percentual' => '12.00']);
        $this->veiculo = Veiculo::factory()->for($this->filial)->create(['placa' => 'OXT4F09', 'motorista_padrao_id' => $this->motorista->id]);
        $this->saoSabino = Local::factory()->create(['nome' => 'São Sabino']);
        $this->rusbana = Local::factory()->create(['nome' => 'Rusbana']);
        $this->natal = Local::factory()->create(['nome' => 'Natal']);
        $this->admin = $this->usuarioComPapel('admin');
    }

    /** Texto no formato em que o leitor de PDF devolve o contrato da Repom. */
    private function texto(array $c = []): string
    {
        $c += [
            'codigo' => '13496786', 'data' => '16/12/2026', 'cpf' => '529.982.247-25', 'placa' => 'OXT4F09',
            'roteiro' => 'Mossoró - RN / Natal - RN', 'bruto' => '4.616,33', 'liquido' => '4.491,69',
        ];

        return <<<TXT
        Contrato de Transporte de Carga
        (Não negociável)
        Código Contrato: 14859311|Código Viagem: {$c['codigo']}|CIOT: 5200558527413422
        Dados da viagem\tData de Emissão: {$c['data']} 22:38:32
        Roteiro: {$c['roteiro']}
        Retorno vazio: Sim
        Nome do motorista: PEDRO SOUSA
        CPF Motorista: {$c['cpf']}
        Placa Carreta: TAK9I78
        Placa Veículo: {$c['placa']}
        Composição do frete
        Frete Inicial:\tR$ {$c['bruto']}
        Adiantamento:\t- R$ 0,00
         Descontos:\tR$ -124,64
        Provisao SEST\tR$ -13,85
        Valor líquido do frete:\tR$ {$c['liquido']}
        Postos de apoio no Roteiro
        TXT;
    }

    /** @return array{arquivo: string, dados: array<string, mixed>, erro: null} */
    private function contrato(array $c = []): array
    {
        return ['arquivo' => 'contrato.pdf', 'dados' => app(LeitorDeContratoRepom::class)->lerTexto($this->texto($c)), 'erro' => null];
    }

    /** Um PDF de verdade com o conteúdo do contrato. */
    private function pdf(array $c = [], string $nome = 'contrato.pdf'): UploadedFile
    {
        $html = '<html><body>'.collect(explode("\n", $this->texto($c)))
            ->map(fn ($l) => '<p>'.e(str_replace("\t", ' ', $l)).'</p>')->implode('').'</body></html>';

        return UploadedFile::fake()->createWithContent($nome, Pdf::loadHTML($html)->output());
    }

    private function tarifa(Local $origem, string $valor): TarifaRota
    {
        return TarifaRota::factory()->create([
            'origem_local_id' => $origem->id, 'destino_local_id' => $this->natal->id, 'valor_frete' => $valor, 'vigencia_inicio' => '2026-01-01',
        ]);
    }

    public function test_le_os_dados_do_contrato_e_o_valor_liquido(): void
    {
        $dados = app(LeitorDeContratoRepom::class)->lerTexto($this->texto());

        $this->assertSame('13496786', $dados['codigo']);
        $this->assertSame('2026-12-16', $dados['data']);
        $this->assertSame(self::CPF, $dados['cpf']);
        $this->assertSame('OXT4F09', $dados['placa']);
        $this->assertSame('Mossoró - RN', $dados['origem']);
        $this->assertSame('Natal - RN', $dados['destino']);
        $this->assertSame('4616.33', $dados['frete_inicial']);
        $this->assertSame('4491.69', $dados['valor_liquido']);
    }

    public function test_le_um_arquivo_pdf(): void
    {
        $arquivo = $this->pdf(['liquido' => '7.337,14']); // o arquivo temporário vive enquanto o objeto existir
        $dados = app(LeitorDeContratoRepom::class)->lerArquivo($arquivo->getRealPath());

        $this->assertSame('13496786', $dados['codigo']);
        $this->assertSame('7337.14', $dados['valor_liquido']);
        $this->assertSame(self::CPF, $dados['cpf']);
    }

    public function test_recusa_arquivo_que_nao_e_contrato(): void
    {
        $this->expectException(ContratoRepomIlegivel::class);

        app(LeitorDeContratoRepom::class)->lerTexto('Nota fiscal qualquer');
    }

    public function test_cria_viagem_concluida_com_o_valor_liquido_e_a_rota_da_tarifa(): void
    {
        $tarifa = $this->tarifa($this->saoSabino, '4616.33');

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato()], [], $this->admin);

        $this->assertSame(1, $resultado['criadas']);
        $viagem = Viagem::sole();
        $this->assertSame('4491.69', (string) $viagem->valor_frete);
        $this->assertSame('539.00', (string) $viagem->comissao_valor);
        $this->assertSame(ViagemStatus::Concluida, $viagem->status);
        $this->assertSame('2026-12-16', $viagem->data_viagem->toDateString());
        $this->assertSame('13496786', $viagem->codigo_viagem_repom);
        $this->assertSame([$this->saoSabino->id, $this->natal->id], [$viagem->origem_local_id, $viagem->destino_local_id]);
        $this->assertSame($this->veiculo->id, $viagem->veiculo_id);
        $this->assertSame($tarifa->id, $viagem->tarifa_rota_id);
    }

    public function test_valor_liquido_tem_prioridade_e_o_empate_avisa(): void
    {
        $this->tarifa($this->rusbana, '4491.69');
        $this->tarifa($this->saoSabino, '4491.69');
        Viagem::factory()->count(2)->create(['origem_local_id' => $this->saoSabino->id, 'destino_local_id' => $this->natal->id]);

        $linha = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin)['linhas'][0];

        $this->assertSame($this->saoSabino->id, $linha['sugestao']['origem_local_id']);
        $this->assertStringContainsString('Rusbana', implode(' ', $linha['avisos']));
    }

    public function test_sem_tarifa_pede_a_rota(): void
    {
        $analise = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin);

        $this->assertNull($analise['linhas'][0]['sugestao']['origem_local_id']);

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato()], [], $this->admin);
        $this->assertSame(0, $resultado['criadas']);
        $this->assertCount(1, $resultado['erros']);

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato()], [
            'c13496786' => ['incluir' => true, 'viagem' => 'nova', 'origem' => (string) $this->rusbana->id, 'destino' => (string) $this->natal->id],
        ], $this->admin);
        $this->assertSame(1, $resultado['criadas']);
        $this->assertSame($this->rusbana->id, Viagem::sole()->origem_local_id);
    }

    public function test_atualiza_a_viagem_registrada_pelo_motorista_no_mesmo_dia(): void
    {
        $doMotorista = Viagem::factory()->create([
            'filial_id' => $this->filial->id, 'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id,
            'origem_local_id' => $this->rusbana->id, 'destino_local_id' => $this->natal->id,
            'data_viagem' => '2026-12-16', 'valor_frete' => '4616.33', 'comissao_percentual' => '12.00', 'comissao_valor' => '553.96',
            'status' => ViagemStatus::Pendente, 'observacoes' => 'Carga de melão',
        ]);

        $linha = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin)['linhas'][0];
        $this->assertSame($doMotorista->id, $linha['sugestao']['viagem_id']);

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato()], [], $this->admin);

        $this->assertSame(['criadas' => 0, 'atualizadas' => 1], ['criadas' => $resultado['criadas'], 'atualizadas' => $resultado['atualizadas']]);
        $doMotorista->refresh();
        $this->assertSame(1, Viagem::count());
        $this->assertSame('4491.69', (string) $doMotorista->valor_frete);
        $this->assertSame('539.00', (string) $doMotorista->comissao_valor);
        $this->assertSame(ViagemStatus::Concluida, $doMotorista->status);
        $this->assertSame($this->rusbana->id, $doMotorista->origem_local_id);
        $this->assertSame('13496786', $doMotorista->codigo_viagem_repom);
        $this->assertSame('Carga de melão', $doMotorista->observacoes);
    }

    public function test_viagem_de_dia_vizinho_so_e_sugerida_se_o_valor_bater(): void
    {
        $base = [
            'filial_id' => $this->filial->id, 'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id,
            'origem_local_id' => $this->saoSabino->id, 'destino_local_id' => $this->natal->id, 'status' => ViagemStatus::Pendente,
        ];
        Viagem::factory()->create($base + ['data_viagem' => '2026-12-15', 'valor_frete' => '3939.26']);

        $linha = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin)['linhas'][0];
        $this->assertNull($linha['sugestao']['viagem_id']);
        $this->assertCount(1, $linha['candidatas']);

        $vizinha = Viagem::factory()->create($base + ['data_viagem' => '2026-12-17', 'valor_frete' => '4616.33']);
        $linha = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin)['linhas'][0];
        $this->assertSame($vizinha->id, $linha['sugestao']['viagem_id']);
    }

    public function test_contrato_ja_importado_ou_repetido_e_ignorado(): void
    {
        $this->tarifa($this->saoSabino, '4616.33');

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato(), $this->contrato()], [], $this->admin);
        $this->assertSame([1, 1], [$resultado['criadas'], $resultado['ignoradas']]);

        $analise = app(AnalisarContratosRepom::class)->handle([$this->contrato()], $this->admin);
        $this->assertSame('ja_importado', $analise['linhas'][0]['situacao']);

        app(ImportarContratosRepom::class)->handle([$this->contrato()], [], $this->admin);
        $this->assertSame(1, Viagem::count());
    }

    public function test_motorista_nao_cadastrado_e_semana_fechada_sao_erros(): void
    {
        $this->tarifa($this->saoSabino, '4616.33');
        FechamentoSemanal::factory()->doMotorista($this->motorista)->daSemana(SemanaIso::de(2026, 50))->create();

        $analise = app(AnalisarContratosRepom::class)->handle([
            $this->contrato(['codigo' => '1', 'cpf' => '111.444.777-35']),
            $this->contrato(['codigo' => '2', 'data' => '10/12/2026']),
        ], $this->admin);

        $this->assertSame(['erro', 'erro'], array_column($analise['linhas'], 'situacao'));
        $this->assertSame(2, $analise['resumo']['erro']);
    }

    public function test_escolha_adulterada_nao_grava(): void
    {
        $this->tarifa($this->saoSabino, '4616.33');
        $outra = Viagem::factory()->create(['data_viagem' => '2026-12-16']);

        $resultado = app(ImportarContratosRepom::class)->handle([$this->contrato()], [
            'c13496786' => ['incluir' => true, 'viagem' => (string) $outra->id, 'origem' => (string) $this->saoSabino->id, 'destino' => (string) $this->natal->id],
        ], $this->admin);

        $this->assertSame(0, $resultado['atualizadas']);
        $this->assertCount(1, $resultado['erros']);
        $this->assertNull($outra->fresh()->codigo_viagem_repom);
    }

    public function test_tela_le_os_pdfs_e_grava(): void
    {
        $this->tarifa($this->saoSabino, '4616.33');

        Livewire::actingAs($this->admin)->test(Importar::class)
            ->set('arquivos', [$this->pdf(), $this->pdf(['codigo' => '13549378', 'liquido' => '2.910,62', 'bruto' => '2.991,38'], 'outro.pdf')])
            ->call('analisar')
            ->assertSee('Pedro Sousa')
            ->assertSee('4.491,69')
            ->assertSet('analise.resumo.nova', 2)
            ->set('escolhas.c13549378.incluir', false)
            ->call('confirmar')
            ->assertSet('resultado.criadas', 1);

        $this->assertSame('4491.69', (string) Viagem::sole()->valor_frete);
    }

    public function test_somente_quem_pode_importar_acessa(): void
    {
        $responsavel = $this->usuarioComPapel('filial', [$this->filial]);

        Livewire::actingAs($responsavel)->test(Importar::class)->assertForbidden();
        Livewire::actingAs($responsavel)->test(ViagensIndex::class)->assertDontSee('Importar PDFs');
        Livewire::actingAs($this->admin)->test(ViagensIndex::class)->assertSee('Importar PDFs');
        $this->actingAs($this->admin)->get(route('viagens.importar'))->assertOk();
    }
}
