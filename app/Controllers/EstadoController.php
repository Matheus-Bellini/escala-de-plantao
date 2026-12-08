<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Servicos\MontadorEstado;

class EstadoController extends Controller
{
    /**
     * GET /up e /health — monitoramento (Dokploy, IIS, verificação de produção).
     * Confere se os dados podem ser lidos e se as pastas de gravação aceitam escrita.
     */
    public function saude()
    {
        $this->db()->valor('instalado');
        $pastas = array('storage/dados', 'storage/sessoes', 'storage/logs');
        $semEscrita = array();
        foreach ($pastas as $pasta) {
            if (!is_writable(RAIZ . '/' . $pasta)) {
                $semEscrita[] = $pasta;
            }
        }
        if ($semEscrita) {
            return $this->json(array('ok' => false, 'status' => 'erro', 'motivo' => 'sem permissão de gravação'), 503);
        }
        return $this->json(array('ok' => true, 'status' => 'ok'));
    }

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
