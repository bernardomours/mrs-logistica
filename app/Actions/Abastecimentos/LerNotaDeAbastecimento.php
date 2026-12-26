<?php

namespace App\Actions\Abastecimentos;

use App\Services\LeitorDeNotaDeAbastecimento;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lê a foto da nota depois que a página já recebeu a resposta (a leitura pode passar do tempo que o servidor
 * web espera, erro 504). A tela consulta o resultado no cache até ele aparecer.
 */
class LerNotaDeAbastecimento
{
    public function __construct(private LeitorDeNotaDeAbastecimento $leitor) {}

    public static function chaveDoResultado(string $leitura): string
    {
        return 'leitura-de-nota:'.$leitura;
    }

    /**
     * @param  string  $foto  caminho completo da imagem
     * @param  string  $leitura  identificador da leitura (vira a chave no cache)
     */
    public function handle(string $foto, string $leitura): void
    {
        ignore_user_abort(true);

        $resultado = ['dados' => null, 'erro' => null];

        try {
            $resultado['dados'] = $this->leitor->ler($foto);
        } catch (ValidationException $erro) {
            $resultado['erro'] = $erro->validator->errors()->first();
        } catch (Throwable $erro) {
            report($erro);
            $resultado['erro'] = 'Não foi possível ler a nota agora. Tente de novo ou preencha os campos à mão.';
        }

        Cache::put(self::chaveDoResultado($leitura), $resultado, now()->addHour());
    }
}
