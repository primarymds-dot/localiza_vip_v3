<?php

namespace App\Http\Controllers;

use App\Support\LogoConfiguracao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class GeradorPWAController extends Controller
{

    public $arrayAparelhos  = [
        'windowns', 'android', 'ios'
    ];

    public $arrayTamanhos = [
        '16x16' => [16, 16],
        '20x20' => [20, 20],
        '24x24' => [24, 24],
        '30x30' => [30, 30],
        '32x32' => [32, 32],
        '36x36' => [36, 36],
        '40x40' => [40, 40],
        '44x44' => [44, 44],
        '48x48' => [48, 48],
        '50x50' => [50, 50],
        '55x55' => [55, 55],
        '60x60' => [60, 60],
        '63x63' => [63, 63],
        '64x64' => [64, 64],
        '66x66' => [66, 66],
        '71x71' => [71, 71],
        '72x72' => [72, 72],
        '75x75' => [75, 75],
        '80x80' => [80, 80],
        '88x88' => [88, 88],
        '89x89' => [89, 89],
        '96x96' => [96, 96],
        '100x100' => [100, 100],
        '107x107' => [107, 107],
        '142x142' => [142, 142],
        '150x150' => [150, 150],
        '176x176' => [176, 176],
        '180x180' => [180, 180],
        '188x188' => [188, 188],
        '192x192' => [192, 192],
        '200x200' => [200, 200],
        '225x225' => [225, 225],
        '256x256' => [256, 256],
        '284x284' => [284, 284],
        '300x300' => [300, 300],
        '310x150' => [310, 150],
        '310x310' => [310, 310],
        '388x188' => [388, 188],
        '388x388' => [388, 388],
        '465x225' => [465, 225],
        '465x465' => [465, 465],
        '600x600' => [600, 600],
        '620x300' => [620, 300],
        '620x620' => [620, 620],
        '775x375' => [775, 375],
        '930x450' => [930, 450],
        '1240x600' => [1240, 600],
        '1240x1240' => [1240, 1240],
        '2480x1200' => [2480, 1200],
    ];

    public function gerarManifest($credenciado)
    {

        $dominio = $credenciado->dominio;

        $icons = [];

        foreach ($this->arrayTamanhos as $key => $value) {
            $icons[] = [
                "src" => 'windowns/'.$key.'.png',
                "sizes" => $key
            ];
            $icons[] = [
                "src" => 'android/'.$key.'.png',
                "sizes" => $key
            ];
            $icons[] = [
                "src" => 'ios/'.$key.'.png',
                "sizes" => $key
            ];

        }

        $manifestData = array(
                'name' => $credenciado->nome,
                'short_name' => $credenciado->nome,
                'start_url' => ENV('APP_URL'),
                'display' => 'standalone',
                "background_color" => "#FFFFFF",
                "theme_color" => "#FFFFFF",
                "orientation" => "any",
                "icons" => $icons
            );

        $manifestJson = json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $filePath = "$dominio/config/manifest.json";

        Storage::put($filePath, $manifestJson);

    }

    public function gerador($credenciado, $imagem)
    {
        $credenciado = $credenciado->dominio;

        if($credenciado) {

            foreach ($this->arrayAparelhos as $aparelho) {

                foreach ($this->arrayTamanhos as $key => $value) {

                    $nomeFile = $key. '.png';
                    $local = $credenciado.'/config/'.$aparelho.'/';

                    $imagem->storeAs($local, $nomeFile);

                    Image::make($imagem)->resize($value[0], $value[1])->save('storage/'. $local . $nomeFile);

                }

            }

        }

    }


    public function gerarManifestMaster($configuracao)
    {
        LogoConfiguracao::gerarManifest($configuracao);
    }

    public function geradorMaster($configuracao, $imagem)
    {
        if ($configuracao && $imagem) {
            LogoConfiguracao::gerarIconesPwa($imagem);
        }
    }
}
