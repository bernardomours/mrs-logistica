<?php

namespace Tests\Feature\Operacao;

use Anthropic\Client;
use App\Actions\Abastecimentos\CriarAbastecimento;
use App\Actions\Motoristas\CriarAcessoDoMotorista;
use App\Livewire\Abastecimentos\Create as AbastecimentoCreate;
use App\Livewire\Arla\Create as ArlaCreate;
use App\Livewire\Arla\Index as ArlaIndex;
use App\Livewire\Portal\RegistrarAbastecimento;
use App\Models\Abastecimento;
use App\Models\CompraArla;
use App\Models\Filial;
use App\Models\Motorista;
use App\Models\Posto;
use App\Models\Scopes\FilialScope;
use App\Models\User;
use App\Models\Veiculo;
use App\Services\LeitorDeNotaDeAbastecimento;
use App\Services\Relatorios\ReceitasEDespesas;
use App\Services\ResumoSemanal;
use App\Support\PeriodoRelatorio;
use App\Support\SemanaIso;
use GuzzleHttp\Client as Http;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Leitor de nota fiscal de abastecimento (foto → campos), ARLA 32 lançado à parte, foto guardada como
 * comprovante ("Ver NF") e lançamento pelo motorista no portal. Os dados são os de uma nota real enviada.
 */
class NotaDeAbastecimentoTest extends TestCase
{
    use RefreshDatabase;

    private const CHAVE = '24261245527471000190650050000326461325431359';

    private const CPF = '52998224725';

    private Filial $filial;

    private Motorista $motorista;

    private Veiculo $veiculo;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 10:00:00'); // quarta-feira, semana 52

        Storage::fake('local');
        config(['services.anthropic.key' => 'chave-de-teste']);
        $this->withoutDefer();

        $this->filial = Filial::factory()->create();
        $this->motorista = Motorista::factory()->for($this->filial)->create(['nome' => 'Stenyo Emes', 'cpf' => self::CPF]);
        $this->veiculo = Veiculo::factory()->for($this->filial)->create(['placa' => 'QRW8J33', 'motorista_padrao_id' => $this->motorista->id, 'odometro_inicial' => '660000.0']);
        $this->admin = $this->usuarioComPapel('admin');
    }

    /** Resposta da API com a transcrição da nota (por padrão a nota de 22/12: diesel S10 + 2 galões de ARLA). */
    private function simularLeitura(array $sobrescrever = []): void
    {
        $nota = $sobrescrever + [
            'posto' => ['nome_fantasia' => 'POSTO DM V', 'razao_social' => 'ANGICOS COMERCIAL DE COMBUSTIVEIS LTDA', 'cnpj' => '45.527.471/0001-90', 'cidade' => 'ANGICOS', 'uf' => 'RN'],
            'data_emissao' => '2026-12-22',
            'chave_acesso' => '2426 1245 5274 7100 0190 6500 5000 0326 4613 2543 1359',
            'placa' => '',
            'km' => '',
            'escrito_a_mao' => 'Stênio Emes',
            'itens' => [
                ['descricao' => 'DIESEL S10 #DS10#', 'tipo' => 'diesel_s10', 'quantidade' => '737,91', 'unidade' => 'L', 'valor_unitario' => '5,99', 'valor_total' => '4.420,08'],
                ['descricao' => 'ARLA IPE 32 20L', 'tipo' => 'arla_32', 'quantidade' => '2,00', 'unidade' => 'UN', 'valor_unitario' => '93,00', 'valor_total' => '186,00'],
            ],
            'valor_total_nota' => '4.606,08',
            'observacoes' => [],
        ];

        $resposta = new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_teste', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
            'content' => [['type' => 'text', 'text' => json_encode($nota)]],
            'stop_reason' => 'end_turn', 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]));

        $http = new Http(['handler' => HandlerStack::create(new MockHandler([$resposta]))]);

        $this->app->bind(Client::class, fn () => new Client(apiKey: 'chave-de-teste', requestOptions: ['transporter' => $http, 'maxRetries' => 0]));
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->image('nota.jpg', 900, 1600);
    }

    private function acessoDoMotorista(): User
    {
        return app(CriarAcessoDoMotorista::class)->handle($this->motorista, $this->admin);
    }

    public function test_a_leitura_converte_a_nota_em_valores_do_sistema(): void
    {
        $this->simularLeitura();
        $foto = $this->foto();

        $nota = app(LeitorDeNotaDeAbastecimento::class)->ler($foto->getRealPath());

        $this->assertSame('2026-12-22', $nota['data']);
        $this->assertSame(self::CHAVE, $nota['chave']);
        $this->assertSame(['id' => null, 'nome' => 'POSTO DM V', 'cnpj' => '45527471000190', 'cidade' => 'ANGICOS', 'uf' => 'RN'], $nota['posto']);
        $this->assertSame(['tipo' => 'diesel_s10', 'descricao' => 'DIESEL S10 #DS10#', 'litros' => '737.910', 'preco_litro' => '5.990', 'valor_total' => '4420.08'], $nota['combustivel']);
        // 2 galões de 20 L.
        $this->assertSame('40.000', $nota['arla']['litros']);
        $this->assertSame('UN', $nota['arla']['unidade']);
        $this->assertSame('186.00', $nota['arla']['valor_total']);
        $this->assertSame('Stênio Emes', $nota['escrito_a_mao']);
    }

    public function test_o_posto_ja_cadastrado_e_reconhecido_pelo_cnpj(): void
    {
        $posto = Posto::factory()->create(['nome' => 'Posto Angicos', 'cnpj' => '45527471000190']);
        $this->simularLeitura();

        $foto = $this->foto();
        $nota = app(LeitorDeNotaDeAbastecimento::class)->ler($foto->getRealPath());

        $this->assertSame($posto->id, $nota['posto']['id']);
    }

    public function test_o_escritorio_le_a_nota_e_lanca_o_abastecimento_e_o_arla_a_parte(): void
    {
        $this->simularLeitura();

        Livewire::actingAs($this->admin)->test(AbastecimentoCreate::class)
            ->set('form.veiculo_id', (string) $this->veiculo->id)
            ->set('fotoNota', $this->foto())
            ->call('lerNota')
            ->call('verificarLeituraNota')
            ->assertSet('form.litros', '737,910')
            ->assertSet('form.valor_total', '4420,08')
            ->assertSet('form.combustivel', 'diesel_s10')
            ->assertSet('form.data_abastecimento', '2026-12-22')
            ->assertSet('form.nota_fiscal', self::CHAVE)
            ->assertSet('lancarArla', true)
            ->assertSet('arlaQuantidade', '2,000')
            ->assertSee('POSTO DM V')
            ->set('form.odometro_km', '661429,0')
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertRedirect(route('abastecimentos.index'));

        $abastecimento = Abastecimento::query()->sole();
        $arla = CompraArla::query()->sole();
        $posto = Posto::query()->sole();

        $this->assertSame('POSTO DM V', $posto->nome);
        $this->assertSame('45527471000190', $posto->cnpj);
        $this->assertSame('4420.08', (string) $abastecimento->valor_total);
        $this->assertSame($posto->id, $abastecimento->posto_id);
        $this->assertSame(self::CHAVE, $abastecimento->nota_fiscal);
        Storage::disk('local')->assertExists($abastecimento->foto_nota);

        $this->assertSame('186.00', (string) $arla->valor_total);
        $this->assertSame('40.000', (string) $arla->litros);
        $this->assertSame($abastecimento->foto_nota, $arla->foto_nota);
        $this->assertSame($this->veiculo->id, $arla->veiculo_id);
    }

    public function test_a_placa_impressa_na_nota_escolhe_o_veiculo(): void
    {
        $this->simularLeitura(['placa' => 'QRW8J33']);

        Livewire::actingAs($this->admin)->test(AbastecimentoCreate::class)
            ->set('fotoNota', $this->foto())
            ->call('lerNota')
            ->call('verificarLeituraNota')
            ->assertSet('form.veiculo_id', (string) $this->veiculo->id)
            ->assertSet('form.motorista_id', (string) $this->motorista->id);
    }

    public function test_a_mesma_nota_nao_entra_duas_vezes(): void
    {
        $dados = [
            'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id, 'data_abastecimento' => '2026-12-22',
            'litros' => '737.910', 'preco_litro' => '5.990', 'odometro_km' => '661429.0', 'nota_fiscal' => self::CHAVE,
        ];
        app(CriarAbastecimento::class)->handle($dados, $this->admin);

        $this->expectException(ValidationException::class);
        app(CriarAbastecimento::class)->handle(['odometro_km' => '662000.0'] + $dados, $this->admin);
    }

    public function test_sem_a_chave_da_api_a_foto_e_guardada_e_os_campos_sao_digitados(): void
    {
        config(['services.anthropic.key' => null]);

        Livewire::actingAs($this->admin)->test(AbastecimentoCreate::class)
            ->set('fotoNota', $this->foto())
            ->call('lerNota')
            ->assertHasErrors('fotoNota')
            ->set('form.veiculo_id', (string) $this->veiculo->id)
            ->set('form.data_abastecimento', '2026-12-22')
            ->set('form.litros', '500')
            ->set('form.preco_litro', '5,99')
            ->set('form.odometro_km', '661000')
            ->call('salvar')
            ->assertHasNoErrors();

        Storage::disk('local')->assertExists(Abastecimento::query()->sole()->foto_nota);
    }

    public function test_arla_fica_fora_do_acerto_e_entra_nas_despesas(): void
    {
        app(CriarAbastecimento::class)->handle([
            'motorista_id' => $this->motorista->id, 'veiculo_id' => $this->veiculo->id, 'data_abastecimento' => '2026-12-22',
            'litros' => '737.910', 'preco_litro' => '5.990', 'valor_total' => '4420.08', 'odometro_km' => '661429.0',
        ], $this->admin);
        CompraArla::factory()->create([
            'filial_id' => $this->filial->id, 'veiculo_id' => $this->veiculo->id, 'motorista_id' => $this->motorista->id,
            'data_compra' => '2026-12-22', 'valor_total' => '186.00',
        ]);

        $resumo = app(ResumoSemanal::class)->paraMotorista($this->motorista, SemanaIso::deData('2026-12-22'));
        $this->assertSame('4420.08', $resumo->abastecimento);

        $this->actingAs($this->admin);
        $linha = app(ReceitasEDespesas::class)->linhas(PeriodoRelatorio::deAtalho('personalizado', '2026-12-01', '2026-12-31'))->sole();
        $this->assertSame('186.00', $linha['arla']);
        $this->assertSame('4606.08', $linha['despesas']);
    }

    public function test_o_escritorio_lanca_arla_sozinho_pela_nota(): void
    {
        $this->simularLeitura(['itens' => [
            ['descricao' => 'ARLA IPE 32 20L', 'tipo' => 'arla_32', 'quantidade' => '1,00', 'unidade' => 'UN', 'valor_unitario' => '93,00', 'valor_total' => '93,00'],
        ]]);

        Livewire::actingAs($this->admin)->test(ArlaCreate::class)
            ->set('fotoNota', $this->foto())
            ->call('lerNota')
            ->call('verificarLeituraNota')
            ->assertSet('form.quantidade', '1,000')
            ->set('form.veiculo_id', (string) $this->veiculo->id)
            ->set('form.motorista_id', (string) $this->motorista->id)
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertRedirect(route('arla.index'));

        $compra = CompraArla::query()->sole();
        $this->assertSame('20.000', (string) $compra->litros);
        $this->assertSame(self::CHAVE, $compra->nota_fiscal);
        $this->assertNotNull($compra->foto_nota);

        Livewire::actingAs($this->admin)->test(ArlaIndex::class)->assertSee('Ver NF')->assertSee('93,00');
    }

    public function test_quem_so_consulta_nao_lanca_arla(): void
    {
        $consulta = $this->usuarioComPapel('consulta', [$this->filial]);

        $this->actingAs($consulta)->get(route('arla.create'))->assertForbidden();
    }

    public function test_o_motorista_lanca_pelo_portal_com_a_foto_e_entra_direto(): void
    {
        $acesso = $this->acessoDoMotorista();
        $this->simularLeitura();

        Livewire::actingAs($acesso)->test(RegistrarAbastecimento::class)
            ->set('fotoNota', $this->foto())
            ->call('lerNota')
            ->call('verificarLeituraNota')
            ->assertSet('form.litros', '737,910')
            ->set('form.odometro_km', '661429')
            ->call('registrar')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.abastecimentos'));

        $abastecimento = Abastecimento::withoutGlobalScope(FilialScope::class)->sole();
        $this->assertSame($this->veiculo->id, $abastecimento->veiculo_id);
        $this->assertSame($this->motorista->id, $abastecimento->motorista_id);
        $this->assertSame($acesso->id, $abastecimento->created_by);
        $this->assertSame('1429.0', (string) $abastecimento->km_rodados);
        $this->assertNotNull($abastecimento->foto_nota);
        $this->assertSame(1, CompraArla::withoutGlobalScope(FilialScope::class)->count());

        // O escritório vê a foto para conferir; o motorista também vê a dele.
        $this->actingAs($this->admin)->get(route('notas-fiscais.abastecimento', $abastecimento->id))->assertOk();
        $this->actingAs($acesso)->get(route('notas-fiscais.abastecimento', $abastecimento->id))->assertOk();
    }

    public function test_o_motorista_nao_lanca_sem_foto_nem_fora_da_janela(): void
    {
        $acesso = $this->acessoDoMotorista();

        Livewire::actingAs($acesso)->test(RegistrarAbastecimento::class)
            ->set('form.litros', '500')->set('form.preco_litro', '5,99')->set('form.odometro_km', '661000')
            ->call('registrar')
            ->assertHasErrors('fotoNota');

        Livewire::actingAs($acesso)->test(RegistrarAbastecimento::class)
            ->set('fotoNota', $this->foto())
            ->set('form.data_abastecimento', '2026-12-01')
            ->set('form.litros', '500')->set('form.preco_litro', '5,99')->set('form.odometro_km', '661000')
            ->call('registrar')
            ->assertHasErrors('form.data_abastecimento');

        $this->assertSame(0, Abastecimento::withoutGlobalScope(FilialScope::class)->count());
        $this->assertSame([], Storage::disk('local')->allFiles('notas-fiscais'));
    }

    public function test_a_foto_da_nota_nao_aparece_para_outra_filial_nem_outro_motorista(): void
    {
        $abastecimento = Abastecimento::factory()->daFilial($this->filial)->create(['foto_nota' => 'notas-fiscais/2026/12/teste.jpg']);
        Storage::disk('local')->put('notas-fiscais/2026/12/teste.jpg', 'imagem');

        $deOutraFilial = $this->usuarioComPapel('operacional', [Filial::factory()->create()]);
        $outroMotorista = $this->acessoDoMotorista(); // não é o motorista deste abastecimento

        $this->actingAs($deOutraFilial)->get(route('notas-fiscais.abastecimento', $abastecimento->id))->assertNotFound();
        $this->actingAs($outroMotorista)->get(route('notas-fiscais.abastecimento', $abastecimento->id))->assertNotFound();
        $this->actingAs($this->admin)->get(route('notas-fiscais.abastecimento', $abastecimento->id))->assertOk();
    }
}
