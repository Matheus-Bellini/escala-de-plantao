<?php
namespace App\Models;

use App\Core\HttpException;

/**
 * Lançamento individual do plantão: o que a pessoa fez, em que dia e em que
 * horário (vira a base para as horas extras). Pode ter prints e arquivos anexos.
 */
class Lancamento extends Model
{
    protected static $colecao = 'lancamentos';
    protected static $nome = 'lançamento';
    protected static $campos = array(
        'membroId' => 'int',
        'data'     => 'string:10',   // AAAA-MM-DD
        'inicio'   => 'string:5',    // HH:MM
        'fim'      => 'string:5',    // HH:MM
        'desc'     => 'string:5000',
        'anexos'   => 'array',       // [{id, nome, tipo, tam}] (só o servidor altera)
        'criadoEm' => 'int',
    );
    protected static $obrigatorios = array('data', 'desc');

    const MAX_ANEXOS = 6;

    public function normalizar(array $dados, array $atual = null)
    {
        $doc = parent::normalizar($dados, $atual);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $doc['data']) || !checkdate((int) substr($doc['data'], 5, 2), (int) substr($doc['data'], 8, 2), (int) substr($doc['data'], 0, 4))) {
            throw new HttpException(422, 'Data inválida.');
        }
        foreach (array('inicio' => 'início', 'fim' => 'fim') as $campo => $rotulo) {
            if ($doc[$campo] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $doc[$campo])) {
                throw new HttpException(422, 'Horário de ' . $rotulo . ' inválido.');
            }
        }
        if (!is_array($doc['anexos'])) {
            $doc['anexos'] = array();
        }
        return $doc;
    }

    /** Pasta dos anexos (dentro de storage/, bloqueada para o navegador). */
    public static function pastaAnexos()
    {
        return RAIZ . '/storage/anexos';
    }
}
