<?php

namespace App\Livewire\Portal;

use App\Actions\Abastecimentos\RecalcularCadeia;
use App\Actions\Abastecimentos\RegistrarAbastecimentoDoMotorista;
use App\Livewire\Concerns\ComArlaDaNota;
use App\Livewire\Concerns\ComFotoDaNota;
use App\Livewire\Concerns\ComoPortalDoMotorista;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Forms\AbastecimentoForm;
use App\Models\Posto;
use App\Models\Veiculo;
use App\Services\PerfilDoMotorista;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use App\Support\Numero;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * O motorista lança o próprio abastecimento com a foto da nota (que é lida e preenche os campos). Entra direto;
 * o escritório confere pela foto. O motorista e o veículo são sempre os dele (decididos no servidor).
 */
#[Layout('components.layouts.portal')]
#[Title('Registrar abastecimento')]
class RegistrarAbastecimento extends Component
{
    use ComArlaDaNota, ComFotoDaNota, ComoPortalDoMotorista, EmiteToast;

    public AbastecimentoForm $form;

    /** Desmarcado quando a nota só tem ARLA. */
    public bool $lancarCombustivel = true;

    public function mount(): void
    {
        $this->autorizarPortal();

        $this->form->data_abastecimento = now()->toDateString();
        $this->form->combustivel = 'diesel_s10';
    }

    public function updatedFormLitros(): void
    {
        $this->form->atualizarTripe('litros');
    }

    public function updatedFormPrecoLitro(): void
    {
        $this->form->atualizarTripe('preco_litro');
    }

    public function updatedFormValorTotal(): void
    {
        $this->form->atualizarTripe('valor_total');
    }

    public function updatedFormPostoId(): void
    {
        if ($this->form->posto_id !== '') {
            $this->postoNovo = null;
        }
    }

    public function registrar(): void
    {
        $this->autorizarPortal();

        $veiculo = $this->veiculo();

        if ($veiculo === null) {
            throw ValidationException::withMessages(['fotoNota' => 'Você ainda não tem um veículo ligado ao seu cadastro. Peça ao escritório para vincular o seu caminhão.']);
        }

        if ($this->fotoNota === null) {
            throw ValidationException::withMessages(['fotoNota' => 'Tire ou envie a foto da nota fiscal: ela fica guardada para a conferência do escritório.']);
        }

        // Os vínculos vêm do servidor; os campos da tela só levam data, valores e hodômetro.
        $this->form->veiculo_id = (string) $veiculo->id;
        $this->form->motorista_id = (string) $this->motorista()->id;

        $this->validate(['form.data_abastecimento' => ['required', 'date']]);

        if ($this->lancarCombustivel) {
            $this->form->validate();
        }

        $foto = $this->guardarFotoDaNota();
        $postoEscolhido = $this->form->posto_id;

        try {
            [$abastecimento, $arla] = DB::transaction(function () use ($foto, $postoEscolhido) {
                $postoId = $this->postoParaGravar($postoEscolhido);
                $dados = $this->form->dados();

                return app(RegistrarAbastecimentoDoMotorista::class)->handle(
                    Auth::user(),
                    ['data' => $this->form->data_abastecimento, 'posto_id' => $postoId, 'nota_fiscal' => $dados['nota_fiscal'], 'foto_nota' => (string) $foto],
                    $this->lancarCombustivel ? array_intersect_key($dados, array_flip(['litros', 'preco_litro', 'valor_total', 'odometro_km', 'km_anterior', 'tanque_cheio', 'combustivel'])) : null,
                    $this->lancarArla ? $this->dadosDoArlaDoPortal() : null,
                );
            });
        } catch (ValidationException $erro) {
            $this->descartarFotoGuardada($foto);

            throw $this->paraOsCampos($erro);
        } catch (Throwable $erro) {
            $this->descartarFotoGuardada($foto);

            throw $erro;
        }

        $this->toastNaProximaPagina(match (true) {
            $abastecimento !== null && $arla !== null => 'Abastecimento e ARLA lançados.',
            $abastecimento !== null => 'Abastecimento lançado.',
            default => 'ARLA lançado.',
        });

        $this->redirectRoute('portal.abastecimentos', navigate: true);
    }

    protected function autorizarFotoDaNota(): void
    {
        $this->autorizarPortal();
    }

    protected function aplicarNotaLida(array $dados): void
    {
        $f = $this->form;

        if ($dados['data'] !== null) {
            $f->data_abastecimento = $dados['data'];
        }

        if ($dados['chave'] !== null) {
            $f->nota_fiscal = $dados['chave'];
        }

        $f->posto_id = $this->postoDaNota($dados['posto']);
        $this->lancarCombustivel = $dados['combustivel'] !== null;

        if (($c = $dados['combustivel']) !== null) {
            $f->combustivel = $c['tipo'];
            $f->litros = Numero::paraCampo($c['litros'], 3);
            $f->preco_litro = Numero::paraCampo($c['preco_litro'], 3);
            $f->valor_total = Numero::paraCampo($c['valor_total']);
            $f->editados = ['litros', 'valor_total'];
        }

        if ($dados['km'] !== null && $f->odometro_km === '') {
            $f->odometro_km = Numero::paraCampo($dados['km'], 1);
        }

        $this->preencherArla($dados['arla']);
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $veiculo = $this->veiculo();

        return view('livewire.portal.registrar-abastecimento', [
            'veiculo' => $veiculo,
            'postos' => Posto::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'combustiveis' => config('frota.combustiveis'),
            'dataMinima' => app(TravaDeSemana::class)->inicioDaJanelaDoMotorista()->toDateString(),
            'previa' => $this->previa($veiculo),
            'leituraDisponivel' => $this->leituraDeNotaDisponivel(),
        ]);
    }

    private function veiculo(): ?Veiculo
    {
        return app(PerfilDoMotorista::class)->veiculoDoMotorista($this->motorista());
    }

    /** @return array<string, ?string> */
    private function dadosDoArlaDoPortal(): array
    {
        $this->validate(['arlaQuantidade' => ['required', 'string', 'max:20']], [], ['arlaQuantidade' => 'quantidade de ARLA']);

        return [
            'quantidade' => Numero::paraDecimal($this->arlaQuantidade, 3),
            'unidade' => $this->arlaUnidade === 'L' ? 'L' : 'UN',
            'litros_por_unidade' => Numero::paraDecimal($this->arlaLitrosPorUnidade, 3),
            'valor_unitario' => Numero::paraDecimal($this->arlaValorUnitario, 3),
            'valor_total' => Numero::paraDecimal($this->arlaValorTotal, 2),
        ];
    }

    /** "abastecimento.campo" → "form.campo"; "arla.campo" → campos de ARLA da tela. */
    private function paraOsCampos(ValidationException $erro): ValidationException
    {
        $arla = ['quantidade' => 'arlaQuantidade', 'valor_unitario' => 'arlaValorUnitario', 'valor_total' => 'arlaValorTotal'];
        $mensagens = [];

        foreach ($erro->errors() as $campo => $lista) {
            $chave = match (true) {
                str_starts_with($campo, 'abastecimento.') => 'form.'.substr($campo, 14),
                str_starts_with($campo, 'arla.nota_fiscal') => 'form.nota_fiscal',
                str_starts_with($campo, 'arla.') => $arla[substr($campo, 5)] ?? 'arlaValorTotal',
                default => $campo,
            };
            $mensagens[$chave] = $lista;
        }

        return ValidationException::withMessages($mensagens);
    }

    /**
     * Km inicial automático (último hodômetro do caminhão) e a média que vai dar, só para conferir.
     *
     * @return array{referencia: ?string, precisa_km_inicial: bool, rodados: ?string, media: ?string}
     */
    private function previa(?Veiculo $veiculo): array
    {
        $resultado = ['referencia' => null, 'precisa_km_inicial' => false, 'rodados' => null, 'media' => null];

        if ($veiculo === null) {
            return $resultado;
        }

        $odometro = Numero::paraDecimal($this->form->odometro_km, 1);
        $automatica = app(RecalcularCadeia::class)->referenciaPara($veiculo, $odometro ?? '9999999.9');
        $resultado['precisa_km_inicial'] = $automatica === null;
        $resultado['referencia'] = $automatica ?? Numero::paraDecimal($this->form->km_anterior, 1);

        if ($odometro !== null && $resultado['referencia'] !== null && Dinheiro::comparar($odometro, $resultado['referencia'], 1) >= 0) {
            $resultado['rodados'] = Dinheiro::subtrair($odometro, $resultado['referencia'], 1);
            $litros = Numero::paraDecimal($this->form->litros, 3);

            if ($litros !== null && Dinheiro::comparar($resultado['rodados'], '0', 1) > 0) {
                $resultado['media'] = Dinheiro::dividir($resultado['rodados'], $litros, 4);
            }
        }

        return $resultado;
    }
}
