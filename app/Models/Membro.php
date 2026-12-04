<?php
namespace App\Models;

/** Colaborador que entra no rodízio de plantão. */
class Membro extends Model
{
    protected static $colecao = 'membros';
    protected static $nome = 'colaborador';
    protected static $campos = array(
        'name'  => 'string:120',
        'ini'   => 'string:4',
        'role'  => 'string:120',
        'level' => array('N2', 'N1', 'N3'),
        'hue'   => 'int',
        'email' => 'string:160',
        'phone' => 'string:40',
        'login' => 'string:80',  // usuário de acesso, ex.: matheus.bellini (além do e-mail)
        'foto'  => 'string:200', // caminho em public/, ex.: fotos/membro-3-a1b2c3d4.jpg (só muda pela rota de foto)
    );
    protected static $obrigatorios = array('name');

    /** Campos que o próprio plantonista pode mudar no "Meu Perfil". */
    public static function camposDoProprio()
    {
        return array('name', 'ini', 'email', 'phone', 'role');
    }

    /**
     * Versão para a consulta pública (sem login): sem e-mail e com o número do
     * suporte no lugar do celular pessoal.
     */
    public static function publico(array $m, $telefoneSuporte)
    {
        unset($m['email'], $m['login']);
        $m['phone'] = (string) $telefoneSuporte;
        return $m;
    }
}
