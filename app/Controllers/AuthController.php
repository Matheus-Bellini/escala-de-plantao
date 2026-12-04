<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Servicos\MontadorEstado;

class AuthController extends Controller
{
    /** POST /api/entrar {email, senha, lembrar} */
    public function entrar()
    {
        $email = trim((string) $this->request->entrada('email', ''));
        $senha = (string) $this->request->entrada('senha', '');
        if ($email === '' || $senha === '') {
            throw new HttpException(422, 'Informe usuário e senha para continuar.');
        }
        $usuario = $this->auth()->entrar($email, $senha, (bool) $this->request->entrada('lembrar', false), $this->request->ip());

        $montador = new MontadorEstado($this->db());
        $estado = $montador->completo($usuario, $this->app->config('permitir_restaurar_exemplo'));
        $estado['csrf'] = $this->app->sessao()->csrf();
        return $this->json($estado);
    }

    /** POST /api/sair */
    public function sair()
    {
        $this->auth()->sair();
        $this->app->sessao()->iniciar(); // sessão nova, para poder entrar de novo sem recarregar
        return $this->json(array('ok' => true, 'csrf' => $this->app->sessao()->csrf()));
    }
}
