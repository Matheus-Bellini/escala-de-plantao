<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Servicos\MontadorEstado;

class EstadoController extends Controller
{
    /** GET /api/estado — tudo o que a tela precisa para o usuário logado. */
    public function estado()
    {
        $montador = new MontadorEstado($this->db());
        $estado = $montador->completo($this->auth()->usuario());
        $estado['csrf'] = $this->app->sessao()->csrf();
        return $this->json($estado);
    }

    /** GET /api/publico — consulta "quem está de plantão" sem login. */
    public function publico()
    {
        $montador = new MontadorEstado($this->db());
        $estado = $montador->publico($this->app->config('suporte')['telefone']);
        $estado['csrf'] = $this->app->sessao()->csrf();
        return $this->json($estado);
    }
}
