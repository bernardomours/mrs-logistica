<?php

namespace App\Services;

use App\Support\Numero;
use App\Support\Texto;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Throwable;

/**
 * Lê e gera a planilha de tarifas de rota. Aceita .xlsx, .xls e .csv; usa a primeira aba. Dois formatos:
 *
 *  - tabela de fretes: reconhecida pelo cabeçalho com "LOCAL DE COLETA", "LOCAL DE ENTREGA" e "VALOR";
 *    as demais colunas (implemento, embarcador, município) são ignoradas, o prefixo "FILIAL" sai da coleta
 *    e a entrega segue `frota.destinos_da_tabela_de_fretes`;
 *  - simples: coluna A = origem, B = destino, C = valor do frete.
 */
class PlanilhaTarifas
{
    public const MAX_LINHAS = 2000;

    /**
     * @return array<int, array{linha: int, origem: string, destino: string, valor: ?string, valor_original: string}>
     */
    public function ler(string $caminho, ?string $extensao = null): array
    {
        try {
            $tipo = ['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'][mb_strtolower((string) $extensao)] ?? null;
            $leitor = $tipo !== null ? IOFactory::createReader($tipo) : IOFactory::createReaderForFile($caminho);

            // A extensão informada precisa bater com o conteúdo (um texto qualquer chamado .xlsx não vale).
            if ($tipo !== null && ! $leitor->canRead($caminho)) {
                throw new \RuntimeException('Conteúdo diferente da extensão.');
            }

            if ($leitor instanceof Csv) {
                $leitor->setInputEncoding(Csv::guessEncoding($caminho));
            }

            $leitor->setReadDataOnly(true);
            $celulas = $leitor->load($caminho)->getSheet(0)->toArray(null, true, false, false);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'arquivo' => 'Não foi possível ler a planilha. Envie um arquivo .xlsx, .xls ou .csv válido.',
            ]);
        }

        $linhas = [];
        $tabela = $this->colunasDaTabelaDeFretes($celulas);

        foreach ($celulas as $indice => $celula) {
            if ($tabela !== null && $indice <= $tabela['cabecalho']) {
                continue;
            }

            [$origem, $destino, $valor] = [
                $celula[$tabela['origem'] ?? 0] ?? null,
                $celula[$tabela['destino'] ?? 1] ?? null,
                $celula[$tabela['valor'] ?? 2] ?? null,
            ];

            if ($this->vazia($origem) && $this->vazia($destino) && $this->vazia($valor)) {
                continue;
            }

            $linha = [
                'linha' => $indice + 1,
                'origem' => trim((string) $origem),
                'destino' => trim((string) $destino),
                'valor' => $this->converterValor($valor),
                'valor_original' => trim((string) $valor),
            ];

            if ($tabela !== null) {
                // O cabeçalho pode se repetir a cada bloco da tabela.
                if ($this->ehCabecalhoDaTabela($linha)) {
                    continue;
                }

                $linha['origem'] = $this->nomeDaColeta($linha['origem']);
                $linha['destino'] = $this->nomeDaEntrega($linha['destino']);
            } elseif ($linhas === [] && $this->ehCabecalho($linha)) {
                continue;
            }

            $linhas[] = $linha;
        }

        if (count($linhas) > self::MAX_LINHAS) {
            throw ValidationException::withMessages([
                'arquivo' => 'A planilha tem mais de '.self::MAX_LINHAS.' linhas. Divida o arquivo em partes menores.',
            ]);
        }

        return $linhas;
    }

    /** Planilha-modelo para download, no formato da tabela de fretes. */
    public function modelo(): Spreadsheet
    {
        $planilha = new Spreadsheet;
        $aba = $planilha->getActiveSheet()->setTitle('Tarifas');

        $aba->fromArray([
            ['IMPLEMENTO', 'EMBARCADOR', 'MUNICIPIO/UF', 'LOCAL DE COLETA', 'LOCAL DE ENTREGA', 'VALOR FRETE AGREGADOS (R$)'],
            ['CÂMARA FRIA 30 PALLETS', 'AGRICOLA FAMOSA SA', 'APODI - RN', 'FILIAL SÃO SABINO', 'PORTO DE NATAL', 4616.33],
            ['CÂMARA FRIA 30 PALLETS', 'AGRICOLA FAMOSA SA', 'APODI - RN', 'FILIAL SÃO SABINO', 'CROSS DOCKING ITAITI', 4394.74],
        ]);

        $aba->getStyle('A1:F1')->getFont()->setBold(true);
        $aba->getStyle('F2:F1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

        foreach (['A' => 28, 'B' => 24, 'C' => 20, 'D' => 28, 'E' => 26, 'F' => 30] as $coluna => $largura) {
            $aba->getColumnDimension($coluna)->setWidth($largura);
        }

        $aba->freezePane('A2');

        return $planilha;
    }

    /**
     * Procura o cabeçalho da tabela de fretes nas primeiras linhas (pode haver um título acima dele).
     *
     * @param  array<int, array<int, mixed>>  $celulas
     * @return array{cabecalho: int, origem: int, destino: int, valor: int}|null
     */
    private function colunasDaTabelaDeFretes(array $celulas): ?array
    {
        foreach (array_slice($celulas, 0, 20, true) as $indice => $celula) {
            $titulos = collect($celula)->map(fn (mixed $titulo) => Texto::chave((string) $titulo));
            $coluna = fn (string $palavra) => $titulos->search(fn (string $titulo) => str_contains($titulo, $palavra));

            [$origem, $destino, $valor] = [$coluna('COLETA'), $coluna('ENTREGA'), $coluna('VALOR')];

            // Três colunas diferentes: um título numa célula só não conta como cabeçalho.
            if ($origem !== false && $destino !== false && $valor !== false && count(array_unique([$origem, $destino, $valor])) === 3) {
                return ['cabecalho' => $indice, 'origem' => $origem, 'destino' => $destino, 'valor' => $valor];
            }
        }

        return null;
    }

    /** "FILIAL SÃO SABINO" → "SÃO SABINO" (é a fazenda do embarcador, não uma filial da transportadora). */
    private function nomeDaColeta(string $nome): string
    {
        return (string) preg_replace('/^FILIAL /iu', '', $this->semEspacosSobrando($nome));
    }

    /** "PORTO DE NATAL" → "NATAL"; "CROSS DOCKING ITAITI" → "FORTALEZA". Compara só letras e números. */
    private function nomeDaEntrega(string $nome): string
    {
        $compactar = fn (string $texto): string => (string) preg_replace('/[^A-Z0-9]/', '', Texto::chave($texto));

        foreach (config('frota.destinos_da_tabela_de_fretes') as $comeco => $destino) {
            if (str_starts_with($compactar($nome), $compactar($comeco))) {
                return $destino;
            }
        }

        return $this->semEspacosSobrando($nome);
    }

    private function semEspacosSobrando(string $texto): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    /** @param  array{origem: string, destino: string, valor: ?string}  $linha */
    private function ehCabecalhoDaTabela(array $linha): bool
    {
        return $linha['valor'] === null
            && str_contains(Texto::chave($linha['origem']), 'COLETA')
            && str_contains(Texto::chave($linha['destino']), 'ENTREGA');
    }

    private function vazia(mixed $valor): bool
    {
        return $valor === null || trim((string) $valor) === '';
    }

    /** Número da célula (já numérico) ou texto digitado em pt-BR → decimal com 2 casas. */
    private function converterValor(mixed $valor): ?string
    {
        if (is_int($valor) || is_float($valor)) {
            return number_format($valor, 2, '.', '');
        }

        return Numero::paraDecimal(is_string($valor) ? $valor : null);
    }

    /** @param  array{origem: string, destino: string, valor: ?string, valor_original: string}  $linha */
    private function ehCabecalho(array $linha): bool
    {
        return $linha['valor'] === null
            && (bool) preg_match('/origem|destino|valor|rota/i', $linha['origem'].' '.$linha['destino'].' '.$linha['valor_original']);
    }
}
