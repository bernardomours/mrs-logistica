<?php

namespace App\Services;

use App\Support\Numero;
use App\Support\Texto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Lê o "Contrato de Transporte de Carga" emitido pela Repom (PDF) e devolve os dados da viagem.
 * O frete que vale para o sistema é o **Valor líquido do frete** (frete inicial menos os descontos).
 */
class LeitorDeContratoRepom
{
    /**
     * @return array{codigo: string, data: string, motorista: string, cpf: string, placa: string, origem: string, destino: string,
     *     frete_inicial: ?string, valor_liquido: string}
     *
     * @throws ContratoRepomIlegivel
     */
    public function lerArquivo(string $caminho): array
    {
        try {
            $texto = (new Parser)->parseFile($caminho)->getText();
        } catch (Throwable) {
            throw new ContratoRepomIlegivel('Não foi possível ler o PDF.');
        }

        return $this->lerTexto($texto);
    }

    /**
     * @return array{codigo: string, data: string, motorista: string, cpf: string, placa: string, origem: string, destino: string,
     *     frete_inicial: ?string, valor_liquido: string}
     *
     * @throws ContratoRepomIlegivel
     */
    public function lerTexto(string $texto): array
    {
        if (! Str::contains($texto, 'Contrato de Transporte de Carga')) {
            throw new ContratoRepomIlegivel('O arquivo não é um contrato de transporte da Repom.');
        }

        $codigo = $this->campo($texto, '/C[oó]digo Viagem:\s*(\d+)/u');
        $data = $this->campo($texto, '/Data de Emiss[aã]o:\s*(\d{2}\/\d{2}\/\d{4})/u');
        $cpf = Texto::digitos($this->campo($texto, '/CPF Motorista:\s*([\d.\-]+)/u'));
        $liquido = $this->campo($texto, '/Valor l[ií]quido do frete:\s*R\$\s*(-?[\d.]+,\d{2})/u');

        if ($codigo === null || $data === null || $cpf === '' || $liquido === null) {
            throw new ContratoRepomIlegivel('Faltam dados no contrato (código, data de emissão, CPF do motorista ou valor líquido).');
        }

        $roteiro = (string) $this->campo($texto, '/Roteiro:\s*([^\n\r]+?)\s*(?:Retorno vazio|[\n\r])/u');
        [$origem, $destino] = array_pad(array_map('trim', explode(' / ', $roteiro, 2)), 2, '');

        $valorLiquido = Numero::paraDecimal($liquido);

        if ($valorLiquido === null || (float) $valorLiquido <= 0) {
            throw new ContratoRepomIlegivel('O valor líquido do frete está zerado ou negativo.');
        }

        $frete = $this->campo($texto, '/Frete Inicial:\s*R\$\s*([\d.]+,\d{2})/u');

        return [
            'codigo' => $codigo,
            'data' => CarbonImmutable::createFromFormat('!d/m/Y', $data)->toDateString(),
            'motorista' => trim((string) $this->campo($texto, '/Nome do motorista:\s*([^\n\r]+?)\s*(?:CPF Motorista|[\n\r])/u')),
            'cpf' => $cpf,
            'placa' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->campo($texto, '/Placa Ve[ií]culo:\s*([A-Za-z0-9\-]+)/u'))),
            'origem' => $origem,
            'destino' => $destino,
            'frete_inicial' => $frete !== null ? Numero::paraDecimal($frete) : null,
            'valor_liquido' => $valorLiquido,
        ];
    }

    private function campo(string $texto, string $padrao): ?string
    {
        return preg_match($padrao, $texto, $achado) === 1 ? trim($achado[1]) : null;
    }
}
