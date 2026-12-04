<?php
namespace App\Models;

use App\Core\HttpException;

/**
 * Conta de acesso. Perfis:
 *   admin       -> coordenação (tudo)
 *   plantonista -> ligado a um membro do rodízio (membroId)
 *
 * 'dados' guarda o perfil exibido (nome, telefone, cargo...) do admin.
 * 'prefs', 'twofa' e 'estado' guardam preferências e o estado pessoal do
 * plantonista (checklist do turno, rascunho da passagem...).
 */
class Usuario extends Model
{
    protected static $colecao = 'usuarios';
    protected static $nome = 'usuário';
    protected static $campos = array(
        'nome'            => 'string:120',
        'email'           => 'string:160',
        'usuario'         => 'string:80', // login curto (nome.sobrenome); vazio = parte do e-mail antes do @
        'senhaHash'       => 'string',
        'perfil'          => array('plantonista', 'admin'),
        'membroId'        => 'int?',
        'deveTrocarSenha' => 'bool',
        'dados'           => 'array',
        'prefs'           => 'array',
        'twofa'           => 'bool',
        'estado'          => 'array',
        'criadoEm'        => 'int',
    );
    protected static $obrigatorios = array('email', 'senhaHash');

    const SENHA_MINIMA = 8;

    public function porEmail($email)
    {
        $email = self::normalizarEmail($email);
        foreach ($this->todos() as $u) {
            if (self::normalizarEmail($u['email']) === $email) {
                return $u;
            }
        }
        return null;
    }

    /**
     * Conta pelo que a pessoa digitou no login: e-mail completo ou usuário
     * (nome.sobrenome). Sem usuário cadastrado, vale a parte do e-mail antes do @.
     */
    public function porLogin($login)
    {
        $login = trim((string) $login);
        if ($login === '') {
            return null;
        }
        if (strpos($login, '@') !== false) {
            return $this->porEmail($login);
        }
        $alvo = self::normalizarUsuario($login);
        foreach ($this->todos() as $u) {
            if (self::usuarioDe($u) === $alvo) {
                return $u;
            }
        }
        return null;
    }

    /** Usuário efetivo da conta. */
    public static function usuarioDe(array $u)
    {
        $usuario = isset($u['usuario']) ? self::normalizarUsuario($u['usuario']) : '';
        if ($usuario === '') {
            $email = self::normalizarEmail($u['email']);
            $usuario = (string) substr($email, 0, (int) strpos($email . '@', '@'));
        }
        return $usuario;
    }

    public static function normalizarUsuario($usuario)
    {
        $usuario = strtolower(trim((string) $usuario));
        $usuario = strtr($usuario, array('á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', ' ' => '.'));
        return preg_replace('/[^a-z0-9._-]/', '', $usuario);
    }

    public function usuarioEmUso($usuario, $exceto = null)
    {
        $alvo = self::normalizarUsuario($usuario);
        if ($alvo === '') {
            return false;
        }
        foreach ($this->todos() as $u) {
            if ((int) $u['id'] !== (int) $exceto && self::usuarioDe($u) === $alvo) {
                return true;
            }
        }
        return false;
    }

    public function porMembro($membroId)
    {
        foreach ($this->todos() as $u) {
            if ($u['membroId'] !== null && (int) $u['membroId'] === (int) $membroId) {
                return $u;
            }
        }
        return null;
    }

    /** Primeiro admin: é quem aparece como "Coordenação" para os plantonistas. */
    public function coordenacao()
    {
        foreach ($this->todos() as $u) {
            if ($u['perfil'] === 'admin') {
                return $u;
            }
        }
        return null;
    }

    public function emailEmUso($email, $exceto = null)
    {
        $u = $this->porEmail($email);
        return $u && (int) $u['id'] !== (int) $exceto;
    }

    public static function normalizarEmail($email)
    {
        return strtolower(trim((string) $email));
    }

    public static function hash($senha)
    {
        return password_hash($senha, PASSWORD_DEFAULT);
    }

    public static function validarSenhaNova($senha)
    {
        if (!is_string($senha) || strlen($senha) < self::SENHA_MINIMA) {
            throw new HttpException(422, 'A senha precisa ter pelo menos ' . self::SENHA_MINIMA . ' caracteres.');
        }
        if (strlen($senha) > 200) {
            throw new HttpException(422, 'Senha longa demais.');
        }
    }

    /** Senha temporária legível (sem 0/O, 1/l) para passar ao colaborador. */
    public static function senhaTemporaria()
    {
        $letras = 'abcdefghjkmnpqrstuvwxyz23456789';
        $senha = '';
        for ($i = 0; $i < 10; $i++) {
            $senha .= $letras[random_int(0, strlen($letras) - 1)];
        }
        return $senha;
    }

    /** O que o front pode ver do usuário logado (nunca o hash da senha). */
    public static function publico(array $u)
    {
        return array(
            'id' => $u['id'],
            'nome' => $u['nome'],
            'email' => $u['email'],
            'usuario' => self::usuarioDe($u),
            'perfil' => $u['perfil'],
            'membroId' => $u['membroId'],
            'deveTrocarSenha' => (bool) $u['deveTrocarSenha'],
        );
    }
}
