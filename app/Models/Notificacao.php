<?php
namespace App\Models;

/**
 * Notificação do sino. 'aud' diz para quem é: 'all', 'admin' ou o id de um membro.
 */
class Notificacao extends Model
{
    const LIMITE = 60;

    protected static $colecao = 'notificacoes';
    protected static $nome = 'notificação';
    protected static $campos = array(
        'icon' => 'string:40',
        'hue'  => 'int',
        'text' => 'string:500',
        'at'   => 'int',
        'read' => 'bool',
        'to'   => 'string:40',
        'aud'  => 'mixed',
    );
    protected static $obrigatorios = array('text');

    public function todos()
    {
        $lista = parent::todos();
        usort($lista, function ($a, $b) {
            return $b['at'] - $a['at'];
        });
        return $lista;
    }

    public function criarSemTransacao(array $dados)
    {
        $doc = parent::criarSemTransacao($dados);
        // Guarda só as mais recentes
        $lista = $this->todos();
        for ($i = self::LIMITE; $i < count($lista); $i++) {
            $this->db->remover(static::$colecao, $lista[$i]['id']);
        }
        return $doc;
    }
}
