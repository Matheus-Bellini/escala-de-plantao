<?php
namespace App\Controllers;

use App\Core\Controller;

/**
 * CRUD genérico em JSON. Cada controller filho diz qual model usa e
 * sobrescreve as checagens de permissão (por padrão, só a coordenação grava).
 *
 *   GET    /api/x        listar
 *   POST   /api/x        criar      -> {item: {...}}
 *   PUT    /api/x/{id}   atualizar  -> {item: {...}}
 *   DELETE /api/x/{id}   remover    -> {ok: true}
 */
abstract class RecursoController extends Controller
{
    /** @return \App\Models\Model */
    abstract protected function modelo();

    public function listar()
    {
        return $this->json($this->modelo()->todos());
    }

    public function criar()
    {
        $dados = $this->entrada();
        $dados = $this->antesDeCriar($dados);
        $item = $this->modelo()->criar($dados);
        $resposta = array('item' => $item);
        $resposta = $this->depoisDeCriar($item, $resposta);
        return $this->json($resposta, 201);
    }

    public function atualizar($id)
    {
        $modelo = $this->modelo();
        $atual = $modelo->buscarOuFalhar($id);
        $dados = $this->antesDeAtualizar($atual, $this->entrada());
        $item = $modelo->atualizar($id, $dados);
        $this->depoisDeAtualizar($atual, $item);
        return $this->json(array('item' => $item));
    }

    public function remover($id)
    {
        $modelo = $this->modelo();
        $atual = $modelo->buscar($id);
        if (!$atual) {
            return $this->json(array('ok' => true)); // já não existe: nada a fazer
        }
        $this->antesDeRemover($atual);
        $modelo->remover($id);
        $this->depoisDeRemover($atual);
        return $this->json(array('ok' => true));
    }

    // ---- ganchos para os filhos (permissões e efeitos colaterais) ----

    protected function antesDeCriar(array $dados)
    {
        $this->auth()->exigirAdmin();
        return $dados;
    }

    protected function depoisDeCriar(array $item, array $resposta)
    {
        return $resposta;
    }

    protected function antesDeAtualizar(array $atual, array $dados)
    {
        $this->auth()->exigirAdmin();
        return $dados;
    }

    protected function depoisDeAtualizar(array $antes, array $depois)
    {
    }

    protected function antesDeRemover(array $atual)
    {
        $this->auth()->exigirAdmin();
    }

    protected function depoisDeRemover(array $atual)
    {
    }

    protected function ehAdmin()
    {
        return $this->auth()->ehAdmin();
    }

    protected function meuMembroId()
    {
        return $this->auth()->membroId();
    }
}
