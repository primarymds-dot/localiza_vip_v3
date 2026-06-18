<?php

namespace App\Support;

class LogoFundoTransparente
{
    public static function possuiFundoTransparente(string $caminho): bool
    {
        if (! is_file($caminho) || ! extension_loaded('gd')) {
            return false;
        }

        $imagem = @imagecreatefrompng($caminho);

        if (! $imagem) {
            return false;
        }

        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $cantos = [
            [0, 0],
            [$largura - 1, 0],
            [0, $altura - 1],
            [$largura - 1, $altura - 1],
        ];

        foreach ($cantos as [$x, $y]) {
            if (self::alphaDePixel(imagecolorat($imagem, $x, $y)) < 100) {
                imagedestroy($imagem);

                return false;
            }
        }

        imagedestroy($imagem);

        return true;
    }

    public static function removerFundoPreto(string $origem, ?string $destino = null, int $tolerancia = 28): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $destino ??= $origem;

        $imagem = @imagecreatefrompng($origem);

        if (! $imagem) {
            return false;
        }

        $largura = imagesx($imagem);
        $altura = imagesy($imagem);

        $saida = imagecreatetruecolor($largura, $altura);

        if (! $saida) {
            imagedestroy($imagem);

            return false;
        }

        imagealphablending($saida, false);
        imagesavealpha($saida, true);

        $transparente = imagecolorallocatealpha($saida, 0, 0, 0, 127);
        imagefill($saida, 0, 0, $transparente);

        for ($y = 0; $y < $altura; $y++) {
            for ($x = 0; $x < $largura; $x++) {
                $rgba = imagecolorat($imagem, $x, $y);
                $alpha = self::alphaDePixel($rgba);

                if ($alpha >= 100) {
                    continue;
                }

                imagesetpixel(
                    $saida,
                    $x,
                    $y,
                    imagecolorallocatealpha(
                        $saida,
                        ($rgba >> 16) & 0xFF,
                        ($rgba >> 8) & 0xFF,
                        $rgba & 0xFF,
                        $alpha
                    )
                );
            }
        }

        imagedestroy($imagem);

        self::preencherFundoConectado($saida, $tolerancia);
        self::preencherFundoConectado($saida, $tolerancia, (int) ($largura / 2), (int) ($altura / 2));
        self::removerPretoPuro($saida);

        imagesavealpha($saida, true);

        $dir = dirname($destino);

        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $ok = imagepng($saida, $destino, 9);
        imagedestroy($saida);

        return $ok;
    }

    private static function preencherFundoConectado(
        \GdImage $imagem,
        int $tolerancia,
        ?int $sementeX = null,
        ?int $sementeY = null
    ): void {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $visitado = [];
        $fila = [];

        if ($sementeX !== null && $sementeY !== null) {
            $fila[] = [$sementeX, $sementeY];
        } else {
            for ($x = 0; $x < $largura; $x++) {
                $fila[] = [$x, 0];
                $fila[] = [$x, $altura - 1];
            }

            for ($y = 0; $y < $altura; $y++) {
                $fila[] = [0, $y];
                $fila[] = [$largura - 1, $y];
            }
        }

        $transparente = imagecolorallocatealpha($imagem, 0, 0, 0, 127);

        while ($fila !== []) {
            [$x, $y] = array_pop($fila);

            if ($x < 0 || $y < 0 || $x >= $largura || $y >= $altura) {
                continue;
            }

            $chave = $x . ':' . $y;

            if (isset($visitado[$chave])) {
                continue;
            }

            $visitado[$chave] = true;
            $rgba = imagecolorat($imagem, $x, $y);

            if (! self::ehPixelDeFundo($rgba, $tolerancia)) {
                continue;
            }

            imagesetpixel($imagem, $x, $y, $transparente);

            $fila[] = [$x + 1, $y];
            $fila[] = [$x - 1, $y];
            $fila[] = [$x, $y + 1];
            $fila[] = [$x, $y - 1];
        }
    }

    private static function removerPretoPuro(\GdImage $imagem, int $limite = 14): void
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $transparente = imagecolorallocatealpha($imagem, 0, 0, 0, 127);

        for ($y = 0; $y < $altura; $y++) {
            for ($x = 0; $x < $largura; $x++) {
                $rgba = imagecolorat($imagem, $x, $y);

                if (self::alphaDePixel($rgba) >= 100) {
                    continue;
                }

                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                if ($r <= $limite && $g <= $limite && $b <= $limite) {
                    imagesetpixel($imagem, $x, $y, $transparente);
                }
            }
        }
    }

    private static function ehPixelDeFundo(int $rgba, int $tolerancia): bool
    {
        if (self::alphaDePixel($rgba) >= 100) {
            return false;
        }

        $r = ($rgba >> 16) & 0xFF;
        $g = ($rgba >> 8) & 0xFF;
        $b = $rgba & 0xFF;

        return $r <= $tolerancia && $g <= $tolerancia && $b <= $tolerancia;
    }

    private static function alphaDePixel(int $rgba): int
    {
        return ($rgba & 0x7F000000) >> 24;
    }
}
