<?php

namespace App\Http\Controllers;

use App\Models\NotificacaoGlobal;
use App\Support\NotificacaoGlobalDepuracao;
use App\Support\NotificacaoGlobalSessao;
use Illuminate\Support\Facades\Validator;

class NotificacaoGlobalController extends Controller
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function salvar(array $dados): NotificacaoGlobal
    {
        $recebidoFormulario = $dados;

        $dados['ativo'] = NotificacaoGlobal::normalizarBooleano($dados['ativo'] ?? false);
        $dados['publico_alvo'] = NotificacaoGlobal::normalizarPublicoAlvo($dados['publico_alvo'] ?? []);

        $validado = Validator::make($dados, [
            'ativo' => 'boolean',
            'titulo' => 'nullable|string|max:250',
            'conteudo' => 'nullable|string|max:5000',
            'cor' => 'required|in:primary,success,warning,danger,info',
            'publico_alvo' => 'nullable|array',
            'publico_alvo.*' => 'in:Master,Vendedor,Revendedor,Sub-Revendedor,Cliente,todos',
        ], [
            'cor.in' => 'Selecione uma cor de alerta válida.',
            'publico_alvo.*.in' => 'Público-alvo inválido.',
        ], [
            'titulo' => 'Título',
            'conteudo' => 'Conteúdo',
            'cor' => 'Cor do alerta',
            'publico_alvo' => 'Público-alvo',
        ])->validate();

        $publico = NotificacaoGlobal::normalizarPublicoAlvo($validado['publico_alvo'] ?? []);

        if (in_array('todos', $publico, true)) {
            $publico = ['todos'];
        }

        $validado['publico_alvo'] = array_values(array_unique($publico));
        $validado['ativo'] = NotificacaoGlobal::normalizarBooleano($validado['ativo'] ?? false);

        if ($validado['ativo']) {
            Validator::make($validado, [
                'titulo' => 'required|string|max:250',
                'conteudo' => 'required|string|max:5000',
                'publico_alvo' => 'required|array|min:1',
            ], [], [
                'titulo' => 'Título',
                'conteudo' => 'Conteúdo',
                'publico_alvo' => 'Público-alvo',
            ])->validate();
        }

        NotificacaoGlobalDepuracao::registrarSalvamentoValidado($recebidoFormulario, $validado);

        return NotificacaoGlobal::salvarOuAtualizar($validado);
    }

    public function fechar()
    {
        NotificacaoGlobalSessao::fechar();

        return response()->json(['ok' => true]);
    }
}
