<?php
namespace App\Core;

/**
 * Base dos controllers: atalhos para request, auth, armazenamento e respostas.
 */
abstract class Controller
{
    protected $app;
    protected $request;

    public function __construct(Aplicacao $app)
    {
        $this->app = $app;
        $this->request = $app->request();
    }

    protected function db()
    {
        return $this->app->db();
    }

    protected function auth()
    {
        return $this->app->auth();
    }

    protected function json($dados, $status = 200)
    {
        return Response::json($dados, $status);
    }

    protected function view($nome, array $dados = array(), $status = 200)
    {
        return Response::html(View::renderizar($nome, $dados), $status);
    }

    protected function entrada()
    {
        return $this->request->json();
    }

    protected function proibido($mensagem = 'Você não tem permissão para fazer isso.')
    {
        throw new HttpException(403, $mensagem);
    }
}
