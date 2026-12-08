<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;

/**
 * Páginas do sistema. Todas usam a mesma tela (app/Views/app); a URL só diz
 * qual página abrir: /dashboard, /escala, /registros...
 */
class PaginaController extends Controller
{
    const PAGINAS = array('login', 'consulta', 'inicio', 'dashboard', 'escala', 'solicitacoes', 'registros', 'relatorios', 'equipe', 'perfil', 'ferias', 'configuracoes', 'lancamentos');

    public function inicio()
    {
        return $this->renderizar(null);
    }

    public function abrir($pagina)
    {
        if (!in_array($pagina, self::PAGINAS, true)) {
            throw new HttpException(404, 'Página não encontrada.');
        }
        return $this->renderizar($pagina);
    }

    private function renderizar($pagina)
    {
        return $this->view('app/layout', array(
            'base' => $this->app->base(),
            'pagina' => $pagina,
            'csrf' => $this->app->sessao()->csrf(),
            'suporte' => $this->app->config('suporte')['telefone'],
            'nomeApp' => $this->app->config('app')['nome'],
        ));
    }
}
