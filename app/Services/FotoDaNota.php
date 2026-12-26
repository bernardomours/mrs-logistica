<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda a foto da nota fiscal como comprovante do abastecimento ("VER NF"), no disco local (privado).
 * Fotos de celular são reduzidas e postas em pé para ocupar pouco espaço (algumas centenas de KB).
 */
class FotoDaNota
{
    public const PASTA = 'notas-fiscais';

    private const LADO_MAXIMO = 1800;

    /** @return string caminho no disco local */
    public function guardar(UploadedFile $foto): string
    {
        $pasta = self::PASTA.'/'.now()->format('Y/m');
        $disco = Storage::disk('local');
        $disco->makeDirectory($pasta);

        $reduzida = $this->reduzir((string) $foto->getRealPath());

        if ($reduzida !== null) {
            $caminho = $pasta.'/'.Str::uuid().'.jpg';
            $disco->put($caminho, $reduzida);

            return $caminho;
        }

        return $disco->putFileAs($pasta, $foto, Str::uuid().'.'.strtolower($foto->getClientOriginalExtension() ?: 'jpg'));
    }

    /** JPEG reduzido e em pé; nulo quando a imagem não pode ser aberta (guarda o original). */
    private function reduzir(string $caminho): ?string
    {
        $dados = @getimagesize($caminho);

        if ($dados === false || ! function_exists('imagecreatefromstring') || $dados[0] * $dados[1] > 40_000_000) {
            return null;
        }

        $original = @imagecreatefromstring((string) file_get_contents($caminho));

        if ($original === false) {
            return null;
        }

        [$largura, $altura] = $dados;
        $escala = min(1, self::LADO_MAXIMO / max($largura, $altura));
        $imagem = imagecreatetruecolor(max(1, (int) round($largura * $escala)), max(1, (int) round($altura * $escala)));
        imagefill($imagem, 0, 0, imagecolorallocate($imagem, 255, 255, 255));
        imagecopyresampled($imagem, $original, 0, 0, 0, 0, imagesx($imagem), imagesy($imagem), $largura, $altura);

        $rotacao = $dados['mime'] === 'image/jpeg' && function_exists('exif_read_data')
            ? ([3 => 180, 6 => 270, 8 => 90][@exif_read_data($caminho)['Orientation'] ?? 1] ?? 0)
            : 0;

        if ($rotacao !== 0) {
            $imagem = imagerotate($imagem, $rotacao, 0);
        }

        ob_start();
        imagejpeg($imagem, null, 80);

        return (string) ob_get_clean();
    }
}
