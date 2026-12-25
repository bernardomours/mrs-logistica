<?php

namespace App\Actions\Viagens;

use App\Enums\ViagemStatus;
use App\Models\Motorista;
use App\Models\Scopes\FilialScope;
use App\Models\TarifaRota;
use App\Models\User;
use App\Models\Veiculo;
use App\Models\Viagem;
use App\Services\FilialAtual;
use App\Services\PerfilDoMotorista;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use App\Support\Texto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Confere os contratos Repom lidos dos PDFs antes de gravar (nada é salvo aqui):
 * acha o motorista pelo CPF e o veículo pela placa, sugere a rota pela tarifa vigente com o mesmo valor
 * (líquido ou bruto) e procura viagem do motorista já lançada (ex.: pelo portal) para atualizar em vez de duplicar.
 * O frete gravado é sempre o valor líquido do contrato.
 */
class AnalisarContratosRepom
{
    /** Uma viagem já lançada até 1 dia antes ou depois da emissão do contrato pode ser a mesma. */
    private const DIAS_DE_TOLERANCIA = 1;

    /** @var array<string, int>|null Quantas viagens já usaram cada rota ("origem-destino"). */
    private ?array $usoDasRotas = null;

    public function __construct(
        private readonly FilialAtual $filiais,
        private readonly PerfilDoMotorista $perfil,
        private readonly TravaDeSemana $trava,
    ) {}

    /**
     * @param  array<int, array{arquivo: string, dados: ?array<string, mixed>, erro: ?string}>  $contratos
     * @return array{linhas: array<int, array<string, mixed>>, resumo: array<string, int>}
     */
    public function handle(array $contratos, User $usuario): array
    {
        $linhas = [];
        $codigosVistos = [];
        $viagensEscolhidas = [];

        usort($contratos, fn ($a, $b) => [($a['dados']['data'] ?? ''), $a['arquivo']] <=> [($b['dados']['data'] ?? ''), $b['arquivo']]);

        foreach ($contratos as $indice => $contrato) {
            $linha = $this->linhaBase($contrato, $indice);

            if ($contrato['erro'] !== null || $contrato['dados'] === null) {
                $linhas[] = ['situacao' => 'erro', 'mensagem' => $contrato['erro'] ?? 'Contrato ilegível.'] + $linha;

                continue;
            }

            $dados = $contrato['dados'];

            if (isset($codigosVistos[$dados['codigo']])) {
                $linhas[] = ['situacao' => 'repetido', 'mensagem' => 'Contrato repetido neste envio.'] + $linha;

                continue;
            }

            $codigosVistos[$dados['codigo']] = true;
            $linhas[] = $this->analisarContrato($dados, $linha, $usuario, $viagensEscolhidas);
        }

        $resumo = ['nova' => 0, 'atualizar' => 0, 'ja_importado' => 0, 'repetido' => 0, 'erro' => 0];

        foreach ($linhas as $linha) {
            $chave = $linha['situacao'] === 'importar' ? ($linha['sugestao']['viagem_id'] ? 'atualizar' : 'nova') : $linha['situacao'];
            $resumo[$chave]++;
        }

        return ['linhas' => $linhas, 'resumo' => $resumo];
    }

    /**
     * @param  array{arquivo: string, dados: ?array<string, mixed>, erro: ?string}  $contrato
     * @return array<string, mixed>
     */
    private function linhaBase(array $contrato, int $indice): array
    {
        $dados = $contrato['dados'] ?? [];

        return [
            'chave' => isset($dados['codigo']) ? 'c'.$dados['codigo'] : 'a'.$indice,
            'arquivo' => $contrato['arquivo'],
            'codigo' => $dados['codigo'] ?? null,
            'data' => $dados['data'] ?? null,
            'motorista_contrato' => $dados['motorista'] ?? null,
            'roteiro' => isset($dados['origem']) ? trim($dados['origem'].' / '.$dados['destino'], ' /') : null,
            'frete_inicial' => $dados['frete_inicial'] ?? null,
            'valor_liquido' => $dados['valor_liquido'] ?? null,
            'motorista_id' => null,
            'motorista' => null,
            'veiculo_id' => null,
            'placa' => null,
            'aviso_veiculo' => null,
            'rota_da_tarifa' => ['origem_local_id' => null, 'destino_local_id' => null],
            'avisos' => [],
            'candidatas' => [],
            'sugestao' => ['viagem_id' => null, 'origem_local_id' => null, 'destino_local_id' => null],
            'situacao' => 'erro',
            'mensagem' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<string, mixed>  $linha
     * @param  array<int, true>  $viagensEscolhidas  viagens já sugeridas a outro contrato deste envio
     * @return array<string, mixed>
     */
    private function analisarContrato(array $dados, array $linha, User $usuario, array &$viagensEscolhidas): array
    {
        $existente = Viagem::withoutGlobalScope(FilialScope::class)->with(['origem', 'destino'])
            ->where('codigo_viagem_repom', $dados['codigo'])->first();

        if ($existente !== null) {
            return ['situacao' => 'ja_importado', 'mensagem' => sprintf(
                'Já importado: viagem de %s, %s.', $existente->data_viagem->format('d/m/Y'), $this->rota($existente),
            )] + $linha;
        }

        $motorista = Motorista::withoutGlobalScope(FilialScope::class)->where('cpf', $dados['cpf'])->first();

        if ($motorista === null) {
            return ['mensagem' => 'Motorista com CPF '.Texto::cpf($dados['cpf']).' não está cadastrado.'] + $linha;
        }

        $linha['motorista_id'] = $motorista->id;
        $linha['motorista'] = $motorista->nome;

        if (! $this->filiais->podeAcessar($motorista->filial_id, $usuario)) {
            return ['mensagem' => 'Você não tem acesso à filial deste motorista.'] + $linha;
        }

        if ($this->trava->semanaFechada($motorista->id, $dados['data'])) {
            return ['mensagem' => 'A semana desta data já está fechada para o motorista.'] + $linha;
        }

        $rota = $this->sugerirRota($dados);
        $linha['avisos'] = array_filter([$rota['aviso']]);
        $linha['candidatas'] = $this->candidatas($motorista, $dados, $usuario);

        // Veículo de uma viagem nova (a viagem atualizada mantém o dela).
        [$veiculo, $avisoVeiculo] = $motorista->ativo ? $this->veiculo($motorista, $dados['placa']) : [null, null];
        $linha['veiculo_id'] = $veiculo?->id;
        $linha['placa'] = $veiculo?->placa;
        $linha['aviso_veiculo'] = $avisoVeiculo;

        $escolhida = $this->escolherCandidata($linha['candidatas'], $dados, $rota, $viagensEscolhidas);

        if ($escolhida !== null) {
            $viagensEscolhidas[$escolhida['id']] = true;
            $linha['sugestao'] = [
                'viagem_id' => $escolhida['id'],
                'origem_local_id' => $escolhida['origem_local_id'],
                'destino_local_id' => $escolhida['destino_local_id'],
            ];
        } else {
            if (! $motorista->ativo) {
                return ['mensagem' => 'Este motorista está inativo.'] + $linha;
            }

            if ($veiculo === null) {
                return ['mensagem' => 'Nenhum veículo ativo da filial para este motorista (placa '.$dados['placa'].').'] + $linha;
            }

            $linha['sugestao'] = ['viagem_id' => null, 'origem_local_id' => $rota['origem'], 'destino_local_id' => $rota['destino']];
        }

        $linha['rota_da_tarifa'] = ['origem_local_id' => $rota['origem'], 'destino_local_id' => $rota['destino']];

        return ['situacao' => 'importar', 'mensagem' => null] + $linha;
    }

    /**
     * Viagens do motorista que podem ser a deste contrato: perto da data, ainda sem contrato, não canceladas
     * e que o usuário pode alterar.
     *
     * @param  array<string, mixed>  $dados
     * @return array<int, array<string, mixed>>
     */
    private function candidatas(Motorista $motorista, array $dados, User $usuario): array
    {
        $data = CarbonImmutable::parse($dados['data']);

        return Viagem::withoutGlobalScope(FilialScope::class)->with(['origem', 'destino', 'veiculo' => fn ($q) => $q->withoutGlobalScope(FilialScope::class)])
            ->where('motorista_id', $motorista->id)
            ->whereNull('codigo_viagem_repom')
            ->where('status', '!=', ViagemStatus::Cancelada->value)
            ->whereDate('data_viagem', '>=', $data->subDays(self::DIAS_DE_TOLERANCIA)->toDateString())
            ->whereDate('data_viagem', '<=', $data->addDays(self::DIAS_DE_TOLERANCIA)->toDateString())
            ->orderBy('data_viagem')->orderBy('id')
            ->get()
            ->filter(fn (Viagem $viagem) => $this->podeAlterar($viagem, $usuario))
            ->map(fn (Viagem $viagem) => [
                'id' => $viagem->id,
                'data' => $viagem->data_viagem->toDateString(),
                'rota' => $this->rota($viagem),
                'valor_frete' => (string) $viagem->valor_frete,
                'status' => $viagem->status->rotulo(),
                'origem_local_id' => $viagem->origem_local_id,
                'destino_local_id' => $viagem->destino_local_id,
                'veiculo_id' => $viagem->veiculo_id,
                'placa' => $viagem->veiculo?->placa,
            ])
            ->values()
            ->all();
    }

    /** As mesmas regras da ViagemPolicy::update, com o usuário explícito (não depende da sessão). */
    private function podeAlterar(Viagem $viagem, User $usuario): bool
    {
        return $usuario->can('viagens.editar')
            && $this->filiais->podeAcessar($viagem->filial_id, $usuario)
            && ! $this->trava->semanaFechada($viagem->motorista_id, $viagem->data_viagem)
            && (! $this->trava->viagemTravadaPorData($viagem) || $this->trava->podeAlterarSemanaEncerrada($usuario));
    }

    /**
     * Mesmo dia: a melhor candidata (valor igual primeiro, depois rota igual à da tarifa).
     * Dia vizinho: só se o valor ou a rota baterem.
     *
     * @param  array<int, array<string, mixed>>  $candidatas
     * @param  array<string, mixed>  $dados
     * @param  array{origem: ?int, destino: ?int, aviso: ?string}  $rota
     * @param  array<int, true>  $viagensEscolhidas
     * @return array<string, mixed>|null
     */
    private function escolherCandidata(array $candidatas, array $dados, array $rota, array $viagensEscolhidas): ?array
    {
        $avaliadas = collect($candidatas)
            ->reject(fn ($c) => isset($viagensEscolhidas[$c['id']]))
            ->map(function ($c) use ($dados, $rota) {
                $valorIgual = $this->valorIgual($c['valor_frete'], $dados);
                $rotaIgual = $rota['origem'] !== null && $c['origem_local_id'] === $rota['origem'] && $c['destino_local_id'] === $rota['destino'];
                $mesmoDia = $c['data'] === $dados['data'];

                return $c + ['pontos' => [$mesmoDia ? 0 : 1, $valorIgual ? 0 : 1, $rotaIgual ? 0 : 1], 'serve' => $mesmoDia || $valorIgual || $rotaIgual];
            })
            ->filter(fn ($c) => $c['serve'])
            ->sortBy(fn ($c) => $c['pontos'])
            ->first();

        return $avaliadas;
    }

    /** @param  array<string, mixed>  $dados */
    private function valorIgual(string $valor, array $dados): bool
    {
        return Dinheiro::comparar($valor, $dados['valor_liquido']) === 0
            || ($dados['frete_inicial'] !== null && Dinheiro::comparar($valor, $dados['frete_inicial']) === 0);
    }

    /**
     * Rota da tarifa vigente com o mesmo valor do contrato (líquido antes do bruto). Com mais de uma, desempata pela
     * cidade do roteiro no nome do local e depois pela rota mais usada, avisando para conferir.
     *
     * @param  array<string, mixed>  $dados
     * @return array{origem: ?int, destino: ?int, aviso: ?string}
     */
    private function sugerirRota(array $dados): array
    {
        $tarifas = TarifaRota::query()->vigentesEm($dados['data'])->whereNull('cliente_id')->with(['origem', 'destino'])->get();

        $porValor = fn (?string $valor): Collection => $valor === null ? collect() : $tarifas
            ->filter(fn (TarifaRota $t) => Dinheiro::comparar((string) $t->valor_frete, $valor) === 0)
            ->unique(fn (TarifaRota $t) => $t->origem_local_id.'-'.$t->destino_local_id);

        $iguais = $porValor($dados['valor_liquido']);

        if ($iguais->isEmpty()) {
            $iguais = $porValor($dados['frete_inicial']);
        }

        if ($iguais->isEmpty()) {
            return ['origem' => null, 'destino' => null, 'aviso' => 'Nenhuma tarifa com este valor: escolha a rota.'];
        }

        $cidadeOrigem = $this->cidade($dados['origem']);
        $cidadeDestino = $this->cidade($dados['destino']);
        $uso = $this->usoDasRotas();

        $ordenadas = $iguais->sortBy(fn (TarifaRota $t) => [
            -((int) $this->localNaCidade($t->origem?->nome_chave, $cidadeOrigem) + (int) $this->localNaCidade($t->destino?->nome_chave, $cidadeDestino)),
            -($uso[$t->origem_local_id.'-'.$t->destino_local_id] ?? 0),
            $t->id,
        ])->values();

        $melhor = $ordenadas->first();
        $outras = $ordenadas->slice(1)->map(fn (TarifaRota $t) => $t->origem?->nome.' → '.$t->destino?->nome)->implode('; ');

        return [
            'origem' => $melhor->origem_local_id,
            'destino' => $melhor->destino_local_id,
            'aviso' => $outras !== '' ? 'Outras rotas com o mesmo valor: '.$outras.'. Confira.' : null,
        ];
    }

    /** "Icapuí - CE" => "ICAPUI" */
    private function cidade(string $roteiro): string
    {
        return Texto::chave(trim(explode(' - ', $roteiro)[0]));
    }

    private function localNaCidade(?string $chaveDoLocal, string $cidade): bool
    {
        return $chaveDoLocal !== null && $cidade !== '' && str_starts_with($chaveDoLocal, $cidade);
    }

    /** @return array<string, int> */
    private function usoDasRotas(): array
    {
        return $this->usoDasRotas ??= Viagem::withoutGlobalScope(FilialScope::class)
            ->selectRaw('origem_local_id, destino_local_id, count(*) as total')
            ->groupBy('origem_local_id', 'destino_local_id')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->origem_local_id.'-'.$r->destino_local_id => (int) $r->total])
            ->all();
    }

    /**
     * Veículo da placa do contrato (ativo, na filial do motorista); sem ele, o veículo do motorista, com aviso.
     *
     * @return array{0: ?Veiculo, 1: ?string}
     */
    private function veiculo(Motorista $motorista, string $placa): array
    {
        $pelaPlaca = $placa === '' ? null : Veiculo::withoutGlobalScope(FilialScope::class)
            ->where('placa', $placa)->where('filial_id', $motorista->filial_id)->where('ativo', true)->first();

        if ($pelaPlaca !== null) {
            return [$pelaPlaca, null];
        }

        $doMotorista = $this->perfil->veiculoDoMotorista($motorista);

        return [$doMotorista, $doMotorista === null ? null : sprintf(
            'Placa %s do contrato não está cadastrada na filial; usado o veículo %s.', $placa ?: '(sem placa)', $doMotorista->placa,
        )];
    }

    private function rota(Viagem $viagem): string
    {
        return ($viagem->origem?->nome ?? '?').' → '.($viagem->destino?->nome ?? '?');
    }
}
