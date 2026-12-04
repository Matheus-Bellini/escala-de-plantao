<?php
namespace App\Core;

use App\Models\Usuario;
use App\Storage\StorageInterface;

/**
 * Login, logout e "quem está logado".
 * Também limita tentativas de senha erradas por IP (5 a cada 10 minutos).
 */
class Auth
{
    const MAX_TENTATIVAS = 5;
    const JANELA_SEGUNDOS = 600;

    private $sessao;
    private $usuarios;
    private $db;
    private $usuario = false;

    public function __construct(Sessao $sessao, StorageInterface $db)
    {
        $this->sessao = $sessao;
        $this->db = $db;
        $this->usuarios = new Usuario($db);
    }

    /** Usuário logado (array) ou null. */
    public function usuario()
    {
        if ($this->usuario === false) {
            $this->usuario = null;
            $id = $this->sessao->get('usuario_id');
            if ($id !== null) {
                $u = $this->usuarios->buscar($id);
                // Se a senha mudou em outro lugar, sessões antigas caem
                if ($u && hash_equals((string) $this->sessao->get('usuario_marca'), $this->marca($u))) {
                    $this->usuario = $u;
                } else {
                    $this->sessao->remover('usuario_id');
                }
            }
        }
        return $this->usuario;
    }

    public function logado()
    {
        return $this->usuario() !== null;
    }

    public function ehAdmin()
    {
        $u = $this->usuario();
        return $u && $u['perfil'] === 'admin';
    }

    /** Id do membro ligado ao usuário logado (plantonista), ou null. */
    public function membroId()
    {
        $u = $this->usuario();
        return $u && $u['membroId'] !== null ? (int) $u['membroId'] : null;
    }

    public function exigirLogin()
    {
        if (!$this->logado()) {
            throw new HttpException(401, 'Sua sessão expirou. Entre novamente.');
        }
        return $this->usuario();
    }

    public function exigirAdmin()
    {
        $this->exigirLogin();
        if (!$this->ehAdmin()) {
            throw new HttpException(403, 'Apenas a coordenação pode fazer isso.');
        }
    }

    public function entrar($email, $senha, $lembrar, $ip)
    {
        $this->verificarBloqueio($ip);
        $u = $this->usuarios->porLogin($email); // e-mail ou usuário (nome.sobrenome)
        if (!$u || !password_verify((string) $senha, $u['senhaHash'])) {
            $this->registrarFalha($ip);
            usleep(random_int(300000, 800000)); // atrasa robôs
            throw new HttpException(401, 'Usuário ou senha incorretos.');
        }
        $this->limparFalhas($ip);
        if (password_needs_rehash($u['senhaHash'], PASSWORD_DEFAULT)) {
            $u = $this->usuarios->atualizar($u['id'], array('senhaHash' => Usuario::hash($senha)));
        }
        $this->sessao->renovar($lembrar);
        $this->iniciarSessaoDe($u);
        return $u;
    }

    /** Grava o usuário na sessão (também usado depois de trocar a senha). */
    public function iniciarSessaoDe(array $u)
    {
        $this->sessao->set('usuario_id', $u['id']);
        $this->sessao->set('usuario_marca', $this->marca($u));
        $this->usuario = $u;
    }

    public function sair()
    {
        $this->usuario = null;
        $this->sessao->destruir();
    }

    /** Marca derivada do hash da senha: muda quando a senha muda. */
    private function marca(array $u)
    {
        return substr(hash('sha256', $u['senhaHash']), 0, 16);
    }

    private function verificarBloqueio($ip)
    {
        $tentativas = $this->db->valor('tentativas_login', array());
        $chave = md5($ip);
        if (isset($tentativas[$chave])) {
            $t = $tentativas[$chave];
            if ($t['n'] >= self::MAX_TENTATIVAS && time() - $t['desde'] < self::JANELA_SEGUNDOS) {
                $min = (int) ceil((self::JANELA_SEGUNDOS - (time() - $t['desde'])) / 60);
                throw new HttpException(429, 'Muitas tentativas com senha errada. Tente de novo em ' . $min . ' min.');
            }
        }
    }

    private function registrarFalha($ip)
    {
        $db = $this->db;
        $chave = md5($ip);
        $janela = self::JANELA_SEGUNDOS;
        $db->transacao(function () use ($db, $chave, $janela) {
            $tentativas = $db->valor('tentativas_login', array());
            $agora = time();
            foreach ($tentativas as $k => $t) { // limpa entradas velhas
                if ($agora - $t['desde'] >= $janela) {
                    unset($tentativas[$k]);
                }
            }
            if (!isset($tentativas[$chave])) {
                $tentativas[$chave] = array('n' => 0, 'desde' => $agora);
            }
            $tentativas[$chave]['n']++;
            $db->definirValor('tentativas_login', $tentativas);
        });
    }

    private function limparFalhas($ip)
    {
        $tentativas = $this->db->valor('tentativas_login', array());
        $chave = md5($ip);
        if (isset($tentativas[$chave])) {
            unset($tentativas[$chave]);
            $this->db->definirValor('tentativas_login', $tentativas);
        }
    }
}
