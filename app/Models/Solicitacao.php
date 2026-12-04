<?php
namespace App\Models;

/** Pedido de troca de semana ou de férias, aprovado pela coordenação. */
class Solicitacao extends Model
{
    protected static $colecao = 'solicitacoes';
    protected static $nome = 'solicitação';
    protected static $campos = array(
        'kind'      => array('swap', 'vac'),
        'byId'      => 'int',
        'weekA'     => 'int?',
        'weekB'     => 'int?',
        'withId'    => 'int?',
        'start'     => 'int?',
        'end'       => 'int?',
        'note'      => 'string:1000',
        'status'    => array('pending', 'approved', 'rejected'),
        'at'        => 'int',
        'decidedAt' => 'int?',
    );
    protected static $obrigatorios = array('byId');

    /** Mais recentes primeiro (o front mostra nessa ordem). */
    public function todos()
    {
        $lista = parent::todos();
        usort($lista, function ($a, $b) {
            return $b['at'] - $a['at'];
        });
        return $lista;
    }
}
