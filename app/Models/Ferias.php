<?php
namespace App\Models;

use App\Core\HttpException;

/**
 * Férias de um colaborador. start/end são dias contados a partir de 05/01/2026,
 * o mesmo formato que o front usa para calcular a escala.
 */
class Ferias extends Model
{
    protected static $colecao = 'ferias';
    protected static $nome = 'férias';
    protected static $campos = array(
        'memberId' => 'int',
        'start'    => 'int',
        'end'      => 'int',
    );
    protected static $obrigatorios = array('memberId');

    public function normalizar(array $dados, array $atual = null)
    {
        $doc = parent::normalizar($dados, $atual);
        if ($doc['end'] < $doc['start']) {
            throw new HttpException(422, 'A data final das férias deve ser depois da inicial.');
        }
        return $doc;
    }
}
