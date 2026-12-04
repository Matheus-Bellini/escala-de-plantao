<?php
namespace App\Models;

/** Passagem de plantão (resumo da semana para o próximo plantonista). */
class Passagem extends Model
{
    protected static $colecao = 'passagens';
    protected static $nome = 'passagem';
    protected static $campos = array(
        'week'   => 'int',
        'fromId' => 'int',
        'toId'   => 'int',
        'text'   => 'string:10000',
        'at'     => 'int',
    );
    protected static $obrigatorios = array('text');
}
