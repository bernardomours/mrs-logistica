<?php

namespace Tests\Feature\Cadastros;

use Anthropic\Client;
use App\Livewire\Tarifas\Importar;
use App\Models\Local;
use App\Models\TarifaRota;
use GuzzleHttp\Client as Http;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** A API da Claude é sempre simulada: nenhum teste sai para a internet. */
class ImportarTarifasPorFotoTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, mixed>> requisições feitas à API */
    private array $chamadas = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['services.anthropic.key' => 'chave-de-teste']);

        // A leitura roda depois da resposta; nos testes, na hora.
        $this->withoutDefer();
    }

    private function simularApi(Response ...$respostas): void
    {
        $pilha = HandlerStack::create(new MockHandler($respostas));
        $pilha->push(Middleware::history($this->chamadas));
        $http = new Http(['handler' => $pilha]);

        $this->app->bind(Client::class, fn () => new Client(
            apiKey: 'chave-de-teste',
            requestOptions: ['transporter' => $http, 'maxRetries' => 0],
        ));
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $linhas  coleta, entrega, valor
     * @param  array<int, string>  $observacoes
     */
    private function leitura(array $linhas, array $observacoes = [], string $motivo = 'end_turn'): Response
    {
        $json = json_encode([
            'linhas' => array_map(fn (array $l) => [
                'embarcador' => 'TERCEIROS', 'municipio' => '', 'coleta' => $l[0], 'entrega' => $l[1], 'valor' => $l[2],
            ], $linhas),
            'observacoes' => $observacoes,
        ]);

        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_teste', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'],
                ['type' => 'text', 'text' => $json],
            ],
            'stop_reason' => $motivo, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]));
    }

    private function enviarFoto(?UploadedFile $foto = null): Testable
    {
        return Livewire::actingAs($this->usuarioComPapel('admin'))->test(Importar::class)
            ->set('vigencia_inicio', '2026-12-01')
            ->set('foto', $foto ?? UploadedFile::fake()->image('tabela.png', 800, 600))
            ->call('lerFoto')
            ->call('verificarLeitura');
    }

    public function test_a_tela_espera_a_leitura_e_desiste_se_ela_nao_terminar(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $tela = Livewire::actingAs($this->usuarioComPapel('admin'))->test(Importar::class)
            ->set('foto', UploadedFile::fake()->image('tabela.png', 800, 600))
            ->call('lerFoto')
            ->assertSee('Lendo a foto')
            ->assertSet('analise', null);

        Cache::flush(); // como se o resultado ainda não tivesse chegado

        $tela->call('verificarLeitura')->assertHasNoErrors()->assertSee('Lendo a foto');

        $this->travel(7)->minutes();

        $tela->call('verificarLeitura')
            ->assertHasErrors('foto')
            ->assertSet('lendo', null)
            ->assertSee('demorou demais');
    }

    public function test_le_a_foto_mostra_a_conferencia_e_so_grava_ao_confirmar(): void
    {
        $this->simularApi($this->leitura([
            ['FILIAL SÃO SABINO', 'PORTO DE NATAL', 'R$ 4.616,33'],
            ['AGRODAN', 'CROSS DOCKING ITAITI', 'R$ 9.712,75'],
        ], ['Conferir o valor da AGRODAN.']));

        $tela = $this->enviarFoto()
            ->assertHasNoErrors()
            ->assertSet('mostrar', 'todas')
            ->assertSee('compare cada valor com a imagem')
            ->assertSee('Conferir o valor da AGRODAN.')
            ->assertSee('SÃO SABINO')
            ->assertSee('4.616,33')
            ->assertSee('FORTALEZA');

        $this->assertSame(0, TarifaRota::count());
        $this->assertCount(1, Storage::disk('local')->files('importacoes-foto'));

        $tela->call('confirmar')->assertRedirect(route('tarifas.index'));

        $this->assertEqualsCanonicalizing(['4616.33', '9712.75'], TarifaRota::pluck('valor_frete')->all());
        $this->assertEqualsCanonicalizing(['SÃO SABINO', 'NATAL', 'AGRODAN', 'FORTALEZA'], Local::pluck('nome')->all());
        $this->assertSame([], Storage::disk('local')->files('importacoes-foto'));
        $this->assertCount(1, $this->chamadas, 'A confirmação não pode chamar a API de novo.');
    }

    public function test_envia_a_imagem_no_formato_que_a_api_espera(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $this->enviarFoto()->assertHasNoErrors();

        $requisicao = $this->chamadas[0]['request'];
        $corpo = json_decode((string) $requisicao->getBody(), true);

        $this->assertSame('claude-opus-5-5', $corpo['model']);
        $this->assertSame('default', $corpo['fallbacks']);
        $this->assertSame('json_schema', $corpo['output_config']['format']['type']);
        $this->assertSame('low', $corpo['output_config']['effort']);
        $this->assertSame('image', $corpo['messages'][0]['content'][0]['type']);
        $this->assertSame('image/png', $corpo['messages'][0]['content'][0]['source']['media_type']);
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $requisicao->getHeaderLine('anthropic-beta'));
    }

    public function test_foto_grande_e_reduzida_antes_do_envio(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $this->enviarFoto(UploadedFile::fake()->image('grande.jpg', 4000, 3000))->assertHasNoErrors();

        $fonte = json_decode((string) $this->chamadas[0]['request']->getBody(), true)['messages'][0]['content'][0]['source'];
        [$largura, $altura] = getimagesizefromstring(base64_decode($fonte['data']));

        $this->assertSame('image/jpeg', $fonte['media_type']);
        $this->assertSame([2576, 1932], [$largura, $altura]);
    }

    public function test_valor_ilegivel_vira_erro_e_texto_da_imagem_nunca_vira_formula(): void
    {
        $this->simularApi($this->leitura([
            ['=1+1', 'PORTO DE NATAL', 'R$ 100,00'],
            ['ILEGÍVEL', 'PORTO DE NATAL', ''],
        ]));

        $this->enviarFoto()->assertHasNoErrors()->assertSet('analise.resumo.erro', 1)->assertSee('=1+1');
    }

    public function test_mudar_a_vigencia_refaz_a_conferencia_sem_ler_a_foto_de_novo(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $this->enviarFoto()
            ->set('vigencia_inicio', '2026-12-15')
            ->assertSet('analise.resumo.criar', 1);

        $this->assertCount(1, $this->chamadas);
    }

    public function test_cancelar_apaga_a_planilha_lida(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $this->enviarFoto()->call('cancelar')->assertSet('analise', null)->assertSet('planilhaDaFoto', null);

        $this->assertSame([], Storage::disk('local')->files('importacoes-foto'));
    }

    public function test_baixa_a_planilha_lida_para_corrigir(): void
    {
        $this->simularApi($this->leitura([['A', 'B', '10,00']]));

        $this->enviarFoto()->call('baixarPlanilhaDaFoto')->assertFileDownloaded('tabela-lida-da-foto.xlsx');
    }

    public function test_avisa_quando_a_imagem_nao_tem_tabela(): void
    {
        $this->simularApi($this->leitura([]));

        $this->enviarFoto()->assertHasErrors('foto')->assertSet('analise', null);
    }

    public function test_avisa_quando_o_servico_recusa_a_leitura(): void
    {
        $this->simularApi($this->leitura([], motivo: 'refusal'));

        $this->enviarFoto()->assertHasErrors('foto')->assertSee('recusada pelo serviço');
    }

    public function test_avisa_quando_a_chave_e_recusada(): void
    {
        $this->simularApi(new Response(401, ['Content-Type' => 'application/json'], json_encode([
            'type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key'],
        ])));

        $this->enviarFoto()->assertHasErrors('foto')->assertSee('ANTHROPIC_API_KEY');
    }

    public function test_sem_a_chave_o_recurso_fica_desligado(): void
    {
        config(['services.anthropic.key' => null]);
        $this->simularApi();

        $this->enviarFoto()->assertHasErrors('foto')->assertSee('ainda não está ligada');

        $this->assertSame([], $this->chamadas);
    }

    public function test_recusa_arquivo_que_nao_e_imagem(): void
    {
        $this->simularApi();

        $this->enviarFoto(UploadedFile::fake()->create('contrato.pdf', 10))->assertHasErrors('foto');

        $this->assertSame([], $this->chamadas);
    }
}
