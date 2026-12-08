<?php

namespace App\Actions\Tarifas;

use App\Services\LeitorDeTabelaPorFoto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lê a foto depois que a página já recebeu a resposta: a leitura pode passar do tempo que o servidor
 * web espera por uma requisição (erro 504). A tela consulta o resultado no cache até ele aparecer.
 */
class LerFotoDeTarifas
{
    public function __construct(private LeitorDeTabelaPorFoto $leitor) {}

    public static function chaveDoResultado(string $planilha): string
    {
        return 'leitura-de-foto:'.$planilha;
    }

    /**
     * @param  string  $foto  caminho completo da imagem enviada
     * @param  string  $planilha  caminho, no disco local, da planilha a gravar
     */
    public function handle(string $foto, string $planilha): void
    {
        ignore_user_abort(true);

        $resultado = ['observacoes' => [], 'erro' => null];

        try {
            $resultado['observacoes'] = $this->leitor->converter($foto, Storage::disk('local')->path($planilha));
        } catch (ValidationException $erro) {
            $resultado['erro'] = $erro->validator->errors()->first();
        } catch (Throwable $erro) {
            report($erro);
            $resultado['erro'] = 'Não foi possível ler a foto agora. Tente de novo.';
        }

        Cache::put(self::chaveDoResultado($planilha), $resultado, now()->addHour());
    }
}
