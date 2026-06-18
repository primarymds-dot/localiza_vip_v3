<?php

namespace App\Http\Controllers;

use App\Models\Historico_consulta;
use App\Models\User;
use App\Support\CobrancaConsultaModulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ApiBuscaDados extends Controller
{
    //
    public function validacoes($user, $modulo, $request)
    {

        if (!$user || !Hash::check($request->password, $user->password)) {

            return [
                'message' => 'Credenciais invalidas',
                'status' => 401
            ];
        }

        if ($user->status_vendedor == 'Desativado') {

            return [
                'message' => 'Você não tem permissão a API, contate o administrador do sistema',
                'status' => 400
            ];
        }

        if (($user->roles->first()?->name ?? '') != 'API') {

            return [
                'message' => 'Você não tem permissão a API',
                'status' => 400
            ];
        }

        $moduloNorm = Str::lower(trim($modulo));
        $permitidos = array_map('strval', $user->modulos_api ?? []);
        $permitidos = array_map(fn ($m) => Str::lower(trim((string) $m)), $permitidos);

        if (! in_array($moduloNorm, $permitidos, true)) {
            return [
                'message' => 'Você não tem permissão a esse módulo no plano de API',
                'status' => 400
            ];
        }

        if (($user->status_api ?? 'Inativo') !== 'Ativado') {
            return [
                'message' => 'Plano de API inativo, contate o administrador do sistema',
                'status' => 400
            ];
        }

        if (! $user->vencimento_api || $user->vencimento_api->isPast()) {
            return [
                'message' => 'Seu plano venceu, por favor, contate o administrador do sistema',
                'status' => 400
            ];
        }

        $limiteDia = (int) ($user->limite_api ?? 0);
        if ($limiteDia < 1) {
            return [
                'message' => 'Limite de requisições do plano API não foi configurado',
                'status' => 400
            ];
        }

        $requisicoesHoje = Historico_consulta::query()
            ->where('consultante_id', $user->id)
            ->where('painel_ou_api', 'API')
            ->whereDate('data', date('Y-m-d'))
            ->where(function ($query) {
                $query->where('status', 'Sucesso')
                    ->orWhere(function ($sub) {
                        $sub->whereNull('status')
                            ->where('mensagem', 'Sucesso');
                    });
            })
            ->count();

        if ($requisicoesHoje >= $limiteDia) {
            return [
                'message' => 'Você atingiu o limite de requisições diárias do plano, entre em contato para alterar o plano',
                'status' => 400
            ];
        }


        return [
            'status' => 200
        ];
    }

    public function consulta(Request $request)
    {
        $permissoes = ModulosController::permissoes();

        $validation = Validator::make($request->all(), [
            'email' => 'required|email|max:250',
            'password' => 'required|max:250',
            'modulo' => 'required|in:' . $permissoes,
            'campo' => 'required|string|min:1|max:250',
            'pagina' => 'nullable|integer|min:1|max:10000',
        ]);

        if ($validation->fails()) {
            $response['message'] = $validation->errors();
            return response($response, 400);
        }

        $modulo = $request->modulo;

        $user = User::where('email', $request->email)->first();

        $validar = $this->validacoes($user, $modulo, $request);

        if ($validar['status'] != 200) {
            return response([
                'message' => $validar['message']
            ], $validar['status']);
        }

        $campos = [
            'modulo' => $modulo,
            'campo' => $request->campo,
            'pagina' => $request->pagina ?? 1,
        ];


        try {
            $buscar = (new BuscarDadosController)->consulta($campos);
        } catch (\Throwable $e) {
            CobrancaConsultaModulo::registrarFalhaApi(
                $user,
                $modulo,
                CobrancaConsultaModulo::mensagemFalha([], $e)
            );

            return response([
                'message' => CobrancaConsultaModulo::mensagemFalha([], $e),
            ], 400);
        }

        if (! CobrancaConsultaModulo::respostaComDadosValidos($buscar)) {
            $mensagem = CobrancaConsultaModulo::mensagemFalha($buscar);

            CobrancaConsultaModulo::registrarFalhaApi($user, $modulo, $mensagem);

            return response([
                'message' => $mensagem,
            ], 400);
        }

        CobrancaConsultaModulo::registrarSucessoApi($user, $modulo);

        $response = [
            'message' => 'Sucesso',
            'dados' => $buscar['dados2'],
            'dadosTexto' => $buscar['dados']
        ];

        return response($response, 200);
    }

    public function consultaPoup(Request $request)
    {

        $campos = [
            'modulo' => $request->modulo,
            'campo' => $request->campo,
            'pagina' => $request->pagina ?? 1,
        ];

        try {
            $buscar = (new BuscarDadosController)->consulta($campos);
        } catch (\Throwable $e) {
            return response([
                'message' => CobrancaConsultaModulo::mensagemFalha([], $e),
            ], 400);
        }

        if (! CobrancaConsultaModulo::respostaComDadosValidos($buscar)) {
            return response([
                'message' => CobrancaConsultaModulo::mensagemFalha($buscar),
            ], 400);
        }

        $response = [
            'message' => 'Sucesso',
            'dados' => $buscar['dados2'],
            'dadosTexto' => $buscar['dados']
        ];

        return response($response, 200);
    }
}
