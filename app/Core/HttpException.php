<?php
namespace App\Core;

/**
 * Erro com código HTTP. Lançar em qualquer camada:
 *   throw new HttpException(403, 'Sem permissão.');
 */
class HttpException extends \RuntimeException
{
    private $status;
    private $extra;

    public function __construct($status, $mensagem, array $extra = array())
    {
        parent::__construct($mensagem, $status);
        $this->status = (int) $status;
        $this->extra = $extra;
    }

    public function status()
    {
        return $this->status;
    }

    public function extra()
    {
        return $this->extra;
    }
}
