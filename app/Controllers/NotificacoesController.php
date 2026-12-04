<?php
namespace App\Controllers;

use App\Models\Notificacao;

/** Notificações do sino: qualquer pessoa logada cria e marca como lida; só a coordenação apaga. */
class NotificacoesController extends RecursoController
{
    protected function modelo()
    {
        return new Notificacao($this->db());
    }

    protected function antesDeCriar(array $dados)
    {
        return $dados;
    }

    /** Quem não é coordenação só pode marcar como lida. */
    protected function antesDeAtualizar(array $atual, array $dados)
    {
        if (!$this->ehAdmin()) {
            $dados = array_intersect_key($dados, array('read' => true));
        }
        return $dados;
    }

    protected function antesDeRemover(array $atual)
    {
        $this->auth()->exigirAdmin();
    }
}
