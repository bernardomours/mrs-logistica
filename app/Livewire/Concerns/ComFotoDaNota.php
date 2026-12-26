<?php

namespace App\Livewire\Concerns;

use App\Actions\Abastecimentos\LerNotaDeAbastecimento;
use App\Actions\Postos\EncontrarOuCriarPosto;
use App\Services\FotoDaNota;
use App\Services\LeitorDeNotaDeAbastecimento;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

use function Illuminate\Support\defer;

/**
 * Foto da nota fiscal no lançamento de abastecimento ou ARLA: guarda a foto como comprovante ("VER NF") e,
 * se a leitura estiver ligada, lê a nota pela API e preenche os campos para a pessoa conferir.
 */
trait ComFotoDaNota
{
    use WithFileUploads;

    /** Cada leitura é cobrada pela API: limite por usuário e por hora. */
    private int $leiturasDeNotaPorHora = 30;

    private int $esperaMaximaDaNota = 240;

    public $fotoNota = null;

    /** Leitura em andamento (identificador no cache). Travada: o navegador não escolhe o que o servidor lê. */
    #[Locked]
    public ?string $lendoNota = null;

    #[Locked]
    public int $lendoNotaDesde = 0;

    /** @var array<string, mixed>|null o que foi lido da nota (só exibição; o que vale é o que está nos campos) */
    #[Locked]
    public ?array $notaLida = null;

    /** @var array{nome: string, cnpj: ?string, cidade: ?string, uf: ?string}|null posto lido que ainda não está cadastrado */
    #[Locked]
    public ?array $postoNovo = null;

    /** Permissão para ler e anexar a nota nesta tela. */
    abstract protected function autorizarFotoDaNota(): void;

    /** @param  array<string, mixed>  $dados  resultado de `LeitorDeNotaDeAbastecimento::ler` */
    abstract protected function aplicarNotaLida(array $dados): void;

    public function updatedFotoNota(): void
    {
        $this->resetErrorBag('fotoNota');
        $this->validateOnly('fotoNota', ['fotoNota' => $this->regraDaFoto()]);
        $this->reset('notaLida', 'lendoNota', 'lendoNotaDesde');
    }

    public function lerNota(): void
    {
        $this->autorizarFotoDaNota();
        $this->validate(['fotoNota' => ['required', ...$this->regraDaFoto()]]);

        if (! app(LeitorDeNotaDeAbastecimento::class)->disponivel()) {
            throw ValidationException::withMessages(['fotoNota' => 'A leitura automática não está ligada. A foto fica anexada; preencha os campos à mão.']);
        }

        $limite = 'ler-nota-de-abastecimento:'.Auth::id();

        if (RateLimiter::tooManyAttempts($limite, $this->leiturasDeNotaPorHora)) {
            throw ValidationException::withMessages(['fotoNota' => 'Muitas notas lidas na última hora. Preencha os campos à mão ou tente mais tarde.']);
        }

        RateLimiter::hit($limite, 3600);

        $leitura = (string) Str::uuid();
        $this->lendoNota = $leitura;
        $this->lendoNotaDesde = now()->timestamp;
        $this->notaLida = null;

        $foto = (string) $this->fotoNota->getRealPath();

        defer(fn () => app(LerNotaDeAbastecimento::class)->handle($foto, $leitura));
    }

    /** Chamado pela tela de tempos em tempos enquanto a nota é lida. */
    public function verificarLeituraNota(): void
    {
        $this->autorizarFotoDaNota();

        if ($this->lendoNota === null) {
            return;
        }

        $resultado = Cache::pull(LerNotaDeAbastecimento::chaveDoResultado($this->lendoNota));

        if ($resultado === null) {
            if (now()->timestamp - $this->lendoNotaDesde < $this->esperaMaximaDaNota) {
                return;
            }

            $resultado = ['dados' => null, 'erro' => 'A leitura demorou demais e foi interrompida. Tente de novo ou preencha à mão.'];
        }

        $this->reset('lendoNota', 'lendoNotaDesde');

        if ($resultado['erro'] !== null) {
            $this->addError('fotoNota', $resultado['erro']);

            return;
        }

        $this->notaLida = $resultado['dados'];
        $this->aplicarNotaLida($resultado['dados']);
    }

    public function cancelarLeituraNota(): void
    {
        if ($this->lendoNota !== null) {
            Cache::forget(LerNotaDeAbastecimento::chaveDoResultado($this->lendoNota));
        }

        $this->reset('lendoNota', 'lendoNotaDesde');
    }

    /** Guarda a foto enviada (se houver) e devolve o caminho para gravar no lançamento. */
    protected function guardarFotoDaNota(): ?string
    {
        if ($this->fotoNota === null) {
            return null;
        }

        $this->validate(['fotoNota' => $this->regraDaFoto()]);

        return app(FotoDaNota::class)->guardar($this->fotoNota);
    }

    /** O posto escolhido ou, se a nota trouxe um posto novo, o posto cadastrado agora. */
    protected function postoParaGravar(string $postoEscolhido): ?int
    {
        if ($postoEscolhido !== '') {
            return (int) $postoEscolhido;
        }

        return $this->postoNovo !== null ? app(EncontrarOuCriarPosto::class)->handle($this->postoNovo)?->id : null;
    }

    /** Posto lido da nota: o já cadastrado (id) ou guarda os dados para cadastrar ao salvar. */
    protected function postoDaNota(array $posto): string
    {
        $this->postoNovo = null;

        if (($posto['id'] ?? null) !== null) {
            return (string) $posto['id'];
        }

        if (filled($posto['nome'] ?? null)) {
            $this->postoNovo = ['nome' => $posto['nome'], 'cnpj' => $posto['cnpj'] ?? null, 'cidade' => $posto['cidade'] ?? null, 'uf' => $posto['uf'] ?? null];
        }

        return '';
    }

    /** Apaga a foto guardada quando o lançamento não chegou a ser gravado. */
    protected function descartarFotoGuardada(?string $caminho): void
    {
        if ($caminho !== null) {
            Storage::disk('local')->delete($caminho);
        }
    }

    protected function leituraDeNotaDisponivel(): bool
    {
        return app(LeitorDeNotaDeAbastecimento::class)->disponivel();
    }

    /** @return array<int, string> */
    private function regraDaFoto(): array
    {
        return ['nullable', 'file', 'extensions:jpg,jpeg,png,webp', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
    }
}
