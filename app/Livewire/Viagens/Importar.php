<?php

namespace App\Livewire\Viagens;

use App\Actions\Viagens\AnalisarContratosRepom;
use App\Actions\Viagens\ImportarContratosRepom;
use App\Livewire\Concerns\EmiteToast;
use App\Models\Local;
use App\Models\Viagem;
use App\Services\ContratoRepomIlegivel;
use App\Services\LeitorDeContratoRepom;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Importação das viagens a partir dos contratos Repom em PDF: lê os arquivos, mostra a conferência
 * (rota sugerida, viagem já lançada a atualizar) e grava com o valor líquido do frete.
 */
#[Layout('components.layouts.app')]
#[Title('Importar viagens')]
class Importar extends Component
{
    use EmiteToast, WithFileUploads;

    private const MAXIMO_DE_ARQUIVOS = 100;

    /** @var array<int, TemporaryUploadedFile> */
    public array $arquivos = [];

    /**
     * Dados lidos dos PDFs. Travado: a importação usa só o que o servidor leu.
     *
     * @var array<int, array{arquivo: string, dados: ?array<string, mixed>, erro: ?string}>
     */
    #[Locked]
    public array $contratos = [];

    /** Resultado da conferência (só para exibir; a importação reanalisa no servidor). */
    public ?array $analise = null;

    /** @var array<string, array{incluir: bool, viagem: string, origem: string, destino: string}> */
    public array $escolhas = [];

    /** Resultado da última importação. */
    public ?array $resultado = null;

    public int $versaoDoCampo = 0;

    public function mount(): void
    {
        Gate::authorize('importar', Viagem::class);
    }

    public function updatedArquivos(): void
    {
        $this->reset('contratos', 'analise', 'escolhas', 'resultado');
        $this->resetErrorBag();
    }

    public function analisar(LeitorDeContratoRepom $leitor): void
    {
        Gate::authorize('importar', Viagem::class);

        $this->validate([
            'arquivos' => ['required', 'array', 'max:'.self::MAXIMO_DE_ARQUIVOS],
            'arquivos.*' => ['file', 'extensions:pdf', 'max:5120'],
        ], [], ['arquivos' => 'contratos', 'arquivos.*' => 'contrato']);

        $this->contratos = collect($this->arquivos)->map(function (TemporaryUploadedFile $arquivo) use ($leitor) {
            try {
                return ['arquivo' => $arquivo->getClientOriginalName(), 'dados' => $leitor->lerArquivo($arquivo->getRealPath()), 'erro' => null];
            } catch (ContratoRepomIlegivel $erro) {
                return ['arquivo' => $arquivo->getClientOriginalName(), 'dados' => null, 'erro' => $erro->getMessage()];
            }
        })->all();

        $this->conferir();
    }

    /** Ao trocar entre "nova viagem" e uma viagem já lançada, a rota acompanha a escolha. */
    public function updatedEscolhas(mixed $valor, string $chave): void
    {
        [$linhaChave, $campo] = array_pad(explode('.', $chave, 2), 2, null);

        if ($campo !== 'viagem') {
            return;
        }

        $linha = collect($this->analise['linhas'] ?? [])->firstWhere('chave', $linhaChave);

        if ($linha === null) {
            return;
        }

        $candidata = collect($linha['candidatas'])->firstWhere('id', (int) $valor);
        $rota = $candidata ?? $linha['rota_da_tarifa'];

        $this->escolhas[$linhaChave]['origem'] = (string) ($rota['origem_local_id'] ?? '');
        $this->escolhas[$linhaChave]['destino'] = (string) ($rota['destino_local_id'] ?? '');
    }

    public function confirmar(ImportarContratosRepom $importar): void
    {
        Gate::authorize('importar', Viagem::class);

        if ($this->contratos === []) {
            return;
        }

        $this->resultado = $importar->handle($this->contratos, $this->escolhas, Auth::user());

        $partes = array_filter([
            $this->resultado['criadas'] ? "{$this->resultado['criadas']} criada(s)" : null,
            $this->resultado['atualizadas'] ? "{$this->resultado['atualizadas']} atualizada(s)" : null,
            $this->resultado['erros'] ? count($this->resultado['erros']).' com erro' : null,
        ]);

        $this->toast('Importação concluída: '.($partes === [] ? 'nada para gravar.' : implode(', ', $partes).'.'));

        // Mostra a situação atual (já importados aparecem como tal).
        $this->conferir();
    }

    public function cancelar(): void
    {
        $this->reset('arquivos', 'contratos', 'analise', 'escolhas', 'resultado');
        $this->resetErrorBag();
        $this->versaoDoCampo++;
    }

    public function render(): View
    {
        return view('livewire.viagens.importar', [
            'locais' => Local::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'aGravar' => collect($this->analise['linhas'] ?? [])
                ->filter(fn ($l) => $l['situacao'] === 'importar' && ($this->escolhas[$l['chave']]['incluir'] ?? false))
                ->count(),
        ]);
    }

    private function conferir(): void
    {
        $this->analise = app(AnalisarContratosRepom::class)->handle($this->contratos, Auth::user());

        $this->escolhas = collect($this->analise['linhas'])
            ->filter(fn ($l) => $l['situacao'] === 'importar')
            ->mapWithKeys(fn ($l) => [$l['chave'] => [
                'incluir' => true,
                'viagem' => $l['sugestao']['viagem_id'] !== null ? (string) $l['sugestao']['viagem_id'] : 'nova',
                'origem' => (string) ($l['sugestao']['origem_local_id'] ?? ''),
                'destino' => (string) ($l['sugestao']['destino_local_id'] ?? ''),
            ]])
            ->all();
    }
}
