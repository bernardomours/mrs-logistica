<?php

namespace App\Livewire\Tarifas;

use App\Actions\Tarifas\AnalisarPlanilhaTarifas;
use App\Actions\Tarifas\ImportarTarifas;
use App\Actions\Tarifas\LerFotoDeTarifas;
use App\Livewire\Concerns\EmiteToast;
use App\Models\TarifaRota;
use App\Services\LeitorDeTabelaPorFoto;
use App\Services\PlanilhaTarifas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function Illuminate\Support\defer;

#[Layout('components.layouts.app')]
#[Title('Importar tarifas de rota')]
class Importar extends Component
{
    use EmiteToast, WithFileUploads;

    private const PASTA_DAS_LEITURAS = 'importacoes-foto';

    /** Cada leitura de foto é cobrada pela API: limite por usuário e por hora. */
    private const LEITURAS_POR_HORA = 20;

    /** Depois disso a tela desiste de esperar (a API tem até duas tentativas de 150 segundos). */
    private const ESPERA_MAXIMA_EM_SEGUNDOS = 360;

    /** @var TemporaryUploadedFile|null */
    public $arquivo = null;

    /** @var TemporaryUploadedFile|null */
    public $foto = null;

    /** Planilha gerada a partir da foto. Travada: o navegador não escolhe qual arquivo o servidor lê. */
    #[Locked]
    public ?string $planilhaDaFoto = null;

    /** @var array<int, string> Pontos que a leitura da foto marcou para conferir. */
    #[Locked]
    public array $observacoes = [];

    /** Planilha que está sendo montada em segundo plano a partir da foto. */
    #[Locked]
    public ?string $lendo = null;

    #[Locked]
    public ?int $lendoDesde = null;

    /** Troca a chave dos campos de arquivo para que apareçam vazios. */
    public int $versaoDosCampos = 0;

    public string $vigencia_inicio = '';

    public bool $encerrar_ausentes = false;

    /** Resultado da análise (somente para exibir; a importação reanalisa no servidor). */
    public ?array $analise = null;

    /** Filtro da pré-visualização: todas | mudancas | erros. */
    public string $mostrar = 'mudancas';

    public function mount(): void
    {
        Gate::authorize('importar', TarifaRota::class);

        $this->vigencia_inicio = now()->toDateString();
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'arquivo' => [Rule::requiredIf($this->planilhaDaFoto === null), 'nullable', 'file', 'extensions:xlsx,xls,csv', 'max:5120'],
            'vigencia_inicio' => ['required', 'date'],
            'encerrar_ausentes' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'arquivo' => 'planilha',
            'foto' => 'foto',
            'vigencia_inicio' => 'início da vigência',
        ];
    }

    /** Qualquer mudança nos parâmetros invalida a pré-visualização anterior. */
    public function updated(string $propriedade): void
    {
        if (! in_array($propriedade, ['arquivo', 'foto', 'vigencia_inicio', 'encerrar_ausentes'], true)) {
            return;
        }

        $this->analise = null;

        if ($propriedade === 'arquivo' || $propriedade === 'foto') {
            // Vale um arquivo de cada vez.
            $this->descartarLeituraDaFoto();
            $this->reset($propriedade === 'arquivo' ? 'foto' : 'arquivo');
            $this->resetErrorBag(['arquivo', 'foto']);
        } elseif ($this->planilhaDaFoto !== null && strtotime($this->vigencia_inicio) !== false) {
            // A foto já foi lida: refaz só a conferência, sem chamar a API de novo.
            $this->analisar();
        }
    }

    public function lerFoto(): void
    {
        Gate::authorize('importar', TarifaRota::class);

        $this->validate([
            'foto' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
            'vigencia_inicio' => ['required', 'date'],
        ]);

        $limite = 'ler-foto-de-tarifas:'.Auth::id();

        if (RateLimiter::tooManyAttempts($limite, self::LEITURAS_POR_HORA)) {
            throw ValidationException::withMessages(['foto' => 'Muitas fotos lidas na última hora. Tente de novo mais tarde.']);
        }

        $this->descartarLeituraDaFoto();
        $this->apagarLeiturasAntigas();

        $disco = Storage::disk('local');
        $disco->makeDirectory(self::PASTA_DAS_LEITURAS);
        $destino = self::PASTA_DAS_LEITURAS.'/'.Str::uuid().'.xlsx';

        RateLimiter::hit($limite, 3600);
        $this->analise = null;
        $this->lendo = $destino;
        $this->lendoDesde = now()->timestamp;

        $foto = $this->foto->getRealPath();

        defer(fn () => app(LerFotoDeTarifas::class)->handle($foto, $destino));
    }

    /** Chamado pela tela de tempos em tempos enquanto a foto é lida. */
    public function verificarLeitura(): void
    {
        Gate::authorize('importar', TarifaRota::class);

        if ($this->lendo === null) {
            return;
        }

        $resultado = Cache::pull(LerFotoDeTarifas::chaveDoResultado($this->lendo));

        if ($resultado === null) {
            if (now()->timestamp - $this->lendoDesde < self::ESPERA_MAXIMA_EM_SEGUNDOS) {
                return;
            }

            $resultado = ['observacoes' => [], 'erro' => 'A leitura demorou demais e foi interrompida. Tente de novo ou importe uma planilha.'];
        }

        if ($resultado['erro'] !== null) {
            $this->descartarLeituraDaFoto();
            $this->addError('foto', $resultado['erro']);

            return;
        }

        $this->planilhaDaFoto = $this->lendo;
        $this->observacoes = $resultado['observacoes'];
        $this->reset('lendo', 'lendoDesde');

        $this->analisar();
    }

    public function analisar(): void
    {
        Gate::authorize('importar', TarifaRota::class);
        $this->validate();

        $this->analise = app(AnalisarPlanilhaTarifas::class)->handle(
            $this->linhasDaPlanilha(),
            null,
            $this->vigencia_inicio,
            $this->encerrar_ausentes,
        );

        $this->mostrar = match (true) {
            // Na leitura por foto todas as linhas precisam ser conferidas.
            $this->planilhaDaFoto !== null => 'todas',
            $this->analise['resumo']['erro'] > 0 && $this->totalDeMudancas() === 0 => 'erros',
            default => 'mudancas',
        };
    }

    public function confirmar(): void
    {
        Gate::authorize('importar', TarifaRota::class);
        $this->validate();

        $resumo = app(ImportarTarifas::class)->handle(
            $this->linhasDaPlanilha(),
            null,
            $this->vigencia_inicio,
            $this->encerrar_ausentes,
            Auth::user(),
        );

        $this->descartarLeituraDaFoto();

        $partes = array_filter([
            $resumo['criadas'] ? "{$resumo['criadas']} criada(s)" : null,
            $resumo['atualizadas'] ? "{$resumo['atualizadas']} atualizada(s)" : null,
            $resumo['encerradas'] ? "{$resumo['encerradas']} encerrada(s)" : null,
            $resumo['sem_alteracao'] ? "{$resumo['sem_alteracao']} sem alteração" : null,
            $resumo['locais_criados'] ? "{$resumo['locais_criados']} local(is) novo(s)" : null,
            $resumo['erros'] ? "{$resumo['erros']} linha(s) ignorada(s) por erro" : null,
        ]);

        $this->toastNaProximaPagina('Importação concluída: '.($partes === [] ? 'nada para alterar.' : implode(', ', $partes).'.'));

        $this->redirectRoute('tarifas.index', navigate: true);
    }

    /** A planilha montada a partir da foto, para corrigir à mão e enviar de novo. */
    public function baixarPlanilhaDaFoto(): StreamedResponse
    {
        Gate::authorize('importar', TarifaRota::class);

        abort_if($this->planilhaDaFoto === null || ! Storage::disk('local')->exists($this->planilhaDaFoto), 404);

        return Storage::disk('local')->download($this->planilhaDaFoto, 'tabela-lida-da-foto.xlsx');
    }

    public function cancelar(): void
    {
        $this->descartarLeituraDaFoto();
        $this->reset('arquivo', 'foto', 'analise');
        $this->resetErrorBag();
        $this->versaoDosCampos++;
    }

    public function totalDeMudancas(): int
    {
        $resumo = $this->analise['resumo'] ?? [];

        return ($resumo['criar'] ?? 0) + ($resumo['atualizar'] ?? 0) + ($resumo['a_encerrar'] ?? 0);
    }

    public function render(): View
    {
        $linhas = collect($this->analise['linhas'] ?? [])
            ->when($this->mostrar === 'mudancas', fn ($c) => $c->whereIn('acao', ['criar', 'atualizar']))
            ->when($this->mostrar === 'erros', fn ($c) => $c->where('acao', 'erro'))
            ->values();

        return view('livewire.tarifas.importar', [
            'linhasVisiveis' => $linhas->take(300),
            'linhasOcultas' => max(0, $linhas->count() - 300),
            'leituraPorFotoDisponivel' => app(LeitorDeTabelaPorFoto::class)->disponivel(),
        ]);
    }

    /** @return array<int, array{linha: int, origem: string, destino: string, valor: ?string, valor_original: string}> */
    private function linhasDaPlanilha(): array
    {
        $planilhas = app(PlanilhaTarifas::class);

        if ($this->arquivo !== null) {
            return $planilhas->ler($this->arquivo->getRealPath(), $this->arquivo->getClientOriginalExtension());
        }

        if (! Storage::disk('local')->exists((string) $this->planilhaDaFoto)) {
            throw ValidationException::withMessages(['foto' => 'A leitura da foto expirou. Envie a foto de novo.']);
        }

        return $planilhas->ler(Storage::disk('local')->path($this->planilhaDaFoto), 'xlsx');
    }

    /** Apaga a planilha lida e deixa de esperar uma leitura em andamento. */
    private function descartarLeituraDaFoto(): void
    {
        foreach (array_filter([$this->planilhaDaFoto, $this->lendo]) as $planilha) {
            Storage::disk('local')->delete($planilha);
            Cache::forget(LerFotoDeTarifas::chaveDoResultado($planilha));
        }

        $this->reset('planilhaDaFoto', 'observacoes', 'lendo', 'lendoDesde');
    }

    /** Leituras abandonadas (página fechada sem confirmar) saem depois de um dia. */
    private function apagarLeiturasAntigas(): void
    {
        $disco = Storage::disk('local');

        foreach ($disco->files(self::PASTA_DAS_LEITURAS) as $caminho) {
            if ($disco->lastModified($caminho) < now()->subDay()->timestamp) {
                $disco->delete($caminho);
            }
        }
    }
}
