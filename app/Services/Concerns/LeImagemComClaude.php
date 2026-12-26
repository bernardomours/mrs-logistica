<?php

namespace App\Services\Concerns;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\PermissionDeniedException;

/**
 * Peças comuns às leituras de foto pela API da Claude (tabela de fretes, nota de abastecimento): prepara a imagem
 * (reduz, corrige a rotação do celular) e faz a chamada com saída em JSON, traduzindo as falhas em mensagens.
 */
trait LeImagemComClaude
{
    /** Lado maior da imagem enviada; fotos maiores são reduzidas antes. */
    private int $ladoMaximo = 2576;

    private int $bytesMaximos = 3_500_000;

    private int $pixelsMaximos = 40_000_000;

    /** Sem a chave da API no `.env`, a leitura por foto fica desligada. */
    public function disponivel(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    abstract private function falhar(string $mensagem): never;

    /**
     * Envia a imagem e devolve o JSON da resposta já decodificado.
     *
     * @param  array<string, mixed>  $esquema
     * @return array<string, mixed>
     */
    private function lerComClaude(string $tipo, string $conteudo, string $instrucoes, string $pedido, array $esquema, int $maxTokens, string $mensagemSeGrandeDemais): array
    {
        // A leitura pode passar do tempo padrão de uma página (30 s).
        if (! app()->runningInConsole()) {
            set_time_limit(200);
        }

        try {
            $resposta = app(Client::class)->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: $maxTokens,
                system: $instrucoes,
                messages: [['role' => 'user', 'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $tipo, 'data' => base64_encode($conteudo)]],
                    ['type' => 'text', 'text' => $pedido],
                ]]],
                // Transcrever não pede raciocínio longo: responde mais rápido e custa menos.
                outputConfig: ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $esquema]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException|PermissionDeniedException $erro) {
            report($erro);
            $this->falhar('A chave da API da Claude foi recusada. Peça ao administrador para conferir a ANTHROPIC_API_KEY.');
        } catch (AnthropicException $erro) {
            report($erro);
            $this->falhar('Não foi possível ler a foto agora. Tente de novo em alguns minutos; se continuar, confira o crédito da conta da API.');
        }

        if ($resposta->stopReason === 'refusal') {
            $this->falhar('A leitura dessa imagem foi recusada pelo serviço.');
        }

        if ($resposta->stopReason === 'max_tokens') {
            $this->falhar($mensagemSeGrandeDemais);
        }

        $json = '';

        foreach ($resposta->content as $bloco) {
            // Quando outro modelo assume a resposta, o que veio antes é descartado.
            if ($bloco->type === 'fallback') {
                $json = '';
            } elseif ($bloco->type === 'text') {
                $json .= $bloco->text;
            }
        }

        $dados = json_decode($json, true);

        if (! is_array($dados)) {
            $this->falhar('A leitura da foto veio incompleta. Tente de novo.');
        }

        return $dados;
    }

    /**
     * Reduz fotos grandes e corrige a rotação gravada pelo celular.
     *
     * @return array{0: string, 1: string} tipo e conteúdo da imagem
     */
    private function prepararImagem(string $caminho): array
    {
        $dados = @getimagesize($caminho);

        if ($dados === false || ! in_array($dados['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $this->falhar('Envie a foto em JPG, PNG ou WEBP.');
        }

        [$largura, $altura] = $dados;
        $rotacao = $this->rotacaoDaFoto($caminho, $dados['mime']);

        if (max($largura, $altura) <= $this->ladoMaximo && filesize($caminho) <= $this->bytesMaximos && $rotacao === 0) {
            return [$dados['mime'], (string) file_get_contents($caminho)];
        }

        if ($largura * $altura > $this->pixelsMaximos) {
            $this->falhar('A foto é grande demais. Envie em uma resolução menor ou um print da tela.');
        }

        $original = @imagecreatefromstring((string) file_get_contents($caminho));

        if ($original === false) {
            $this->falhar('Não foi possível abrir a foto. Envie outra imagem.');
        }

        $escala = min(1, $this->ladoMaximo / max($largura, $altura));
        $reduzida = imagecreatetruecolor((int) round($largura * $escala), (int) round($altura * $escala));
        imagefill($reduzida, 0, 0, imagecolorallocate($reduzida, 255, 255, 255));
        imagecopyresampled($reduzida, $original, 0, 0, 0, 0, imagesx($reduzida), imagesy($reduzida), $largura, $altura);

        if ($rotacao !== 0) {
            $reduzida = imagerotate($reduzida, $rotacao, 0);
        }

        ob_start();
        imagejpeg($reduzida, null, 90);

        return ['image/jpeg', (string) ob_get_clean()];
    }

    /** Graus (sentido anti-horário) para pôr em pé uma foto de celular. */
    private function rotacaoDaFoto(string $caminho, string $tipo): int
    {
        if ($tipo !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return 0;
        }

        return [3 => 180, 6 => 270, 8 => 90][@exif_read_data($caminho)['Orientation'] ?? 1] ?? 0;
    }
}
