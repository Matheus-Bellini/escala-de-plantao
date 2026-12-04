<?php
namespace App\Controllers;

use App\Models\Registro;

/** Chamados, ocorrências e anotações: coordenação e plantonistas podem gravar. */
class RegistrosController extends RecursoController
{
    protected function modelo()
    {
        return new Registro($this->db());
    }

    protected function antesDeCriar(array $dados)
    {
        $dados['_autor'] = $this->autor();
        return $dados;
    }

    protected function antesDeAtualizar(array $atual, array $dados)
    {
        $dados['_autor'] = $this->autor();
        return $dados;
    }

    /** Nome de quem está logado: vai para o autor e para o histórico. */
    private function autor()
    {
        $u = $this->auth()->usuario();
        if (is_array($u['dados']) && !empty($u['dados']['name'])) {
            return $u['dados']['name'];
        }
        return $u['nome'];
    }

    protected function antesDeRemover(array $atual)
    {
    }
}
