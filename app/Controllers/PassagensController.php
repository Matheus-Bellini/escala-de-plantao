<?php
namespace App\Controllers;

use App\Models\Passagem;

/** Passagem de plantão: quem está saindo do plantão escreve. */
class PassagensController extends RecursoController
{
    protected function modelo()
    {
        return new Passagem($this->db());
    }

    protected function antesDeCriar(array $dados)
    {
        if (!$this->ehAdmin() && (!isset($dados['fromId']) || (int) $dados['fromId'] !== $this->meuMembroId())) {
            $this->proibido('Só quem está saindo do plantão pode enviar a passagem.');
        }
        return $dados;
    }

    protected function antesDeAtualizar(array $atual, array $dados)
    {
        $this->exigirDono($atual);
        unset($dados['fromId']);
        return $dados;
    }

    protected function antesDeRemover(array $atual)
    {
        $this->exigirDono($atual);
    }

    private function exigirDono(array $passagem)
    {
        if (!$this->ehAdmin() && (int) $passagem['fromId'] !== $this->meuMembroId()) {
            $this->proibido('Essa passagem é de outra pessoa.');
        }
    }
}
