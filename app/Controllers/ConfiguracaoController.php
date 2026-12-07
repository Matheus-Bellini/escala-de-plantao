<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Configuracao;

/** Configurações da coordenação (rota já exige perfil admin). */
class ConfiguracaoController extends Controller
{
    /** PUT /api/config/checklist {itens: [{id, text}]} */
    public function checklist()
    {
        $config = new Configuracao($this->db());
        return $this->json(array('itens' => $config->salvarChecklist($this->request->entrada('itens'))));
    }
}
