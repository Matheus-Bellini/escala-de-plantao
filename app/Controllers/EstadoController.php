<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Servicos\Instalador;
use App\Servicos\MontadorEstado;

class EstadoController extends Controller
{
    /** GET /api/estado — tudo o que a tela precisa para o usuário logado. */
    public function estado()
    {
        $montador = new MontadorEstado($this->db());
        $estado = $montador->completo($this->auth()->usuario(), $this->app->config('permitir_restaurar_exemplo'));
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

    /** POST /api/restaurar-exemplo — apaga os dados e recria os de exemplo. */
    public function restaurar()
    {
        if (!$this->app->config('permitir_restaurar_exemplo')) {
            $this->proibido('A restauração está desativada em config/config.php.');
        }
        $instalacao = $this->app->config('instalacao');
        $instalacao['dados_exemplo'] = true;
        $instalador = new Instalador($this->db(), $instalacao, $this->app->config('app')['fuso']);
        $instalador->restaurar();
        return $this->estado();
    }
}
