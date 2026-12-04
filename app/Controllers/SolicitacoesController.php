<?php
namespace App\Controllers;

use App\Models\Solicitacao;

/** Pedidos de troca/férias: o plantonista pede, a coordenação decide. */
class SolicitacoesController extends RecursoController
{
    protected function modelo()
    {
        return new Solicitacao($this->db());
    }

    protected function antesDeCriar(array $dados)
    {
        if (!$this->ehAdmin()) {
            if (!isset($dados['byId']) || (int) $dados['byId'] !== $this->meuMembroId()) {
                $this->proibido('Você só pode fazer pedidos em seu nome.');
            }
            $dados['status'] = 'pending';
            $dados['decidedAt'] = null;
        }
        return $dados;
    }
    // atualizar (aprovar/recusar) e remover: padrão, só coordenação
}
