<?php
namespace App\Core;

/**
 * Sessão PHP guardada em storage/sessoes (assim a limpeza automática de outros
 * sites da hospedagem não derruba o login) e token CSRF.
 */
class Sessao
{
    private $config;
    private $https;

    public function __construct(array $config, $https)
    {
        $this->config = $config;
        $this->https = (bool) $https;
    }

    public function iniciar()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dias = isset($this->config['lembrar_dias']) ? (int) $this->config['lembrar_dias'] : 30;
        $pasta = RAIZ . '/storage/sessoes';
        if (is_dir($pasta) && is_writable($pasta)) {
            session_save_path($pasta);
        }
        ini_set('session.gc_maxlifetime', (string) max(1440, $dias * 86400));
        // muitos Linux desligam a limpeza automática (gc_probability=0) e limpam só a
        // pasta padrão por cron; como usamos storage/sessoes, ligamos aqui (1% dos acessos)
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        if ($this->https) {
            ini_set('session.cookie_secure', '1');
        }
        session_name(isset($this->config['nome']) ? $this->config['nome'] : 'escala_sessao');
        // SameSite só tem opção própria a partir do PHP 7.3; antes vai no path
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'httponly' => true, 'secure' => $this->https, 'samesite' => 'Lax'));
        } else {
            session_set_cookie_params(0, '/; samesite=Lax', '', $this->https, true);
        }
        session_start();
    }

    public function get($chave, $padrao = null)
    {
        return isset($_SESSION[$chave]) ? $_SESSION[$chave] : $padrao;
    }

    public function set($chave, $valor)
    {
        $_SESSION[$chave] = $valor;
    }

    public function remover($chave)
    {
        unset($_SESSION[$chave]);
    }

    /** Troca o id da sessão (depois do login) e, se pedido, faz o cookie durar dias. */
    public function renovar($lembrar)
    {
        session_regenerate_id(true);
        $dias = isset($this->config['lembrar_dias']) ? (int) $this->config['lembrar_dias'] : 30;
        $expira = $lembrar ? time() + $dias * 86400 : 0;
        $this->definirCookie(session_name(), session_id(), $expira);
    }

    public function destruir()
    {
        $_SESSION = array();
        $this->definirCookie(session_name(), '', time() - 3600);
        session_destroy();
    }

    public function csrf()
    {
        $token = $this->get('_csrf');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->set('_csrf', $token);
        }
        return $token;
    }

    public function csrfValido($token)
    {
        $esperado = $this->get('_csrf');
        return is_string($token) && $esperado && hash_equals($esperado, $token);
    }

    private function definirCookie($nome, $valor, $expira)
    {
        if (PHP_VERSION_ID >= 70300) {
            setcookie($nome, $valor, array('expires' => $expira, 'path' => '/', 'secure' => $this->https, 'httponly' => true, 'samesite' => 'Lax'));
        } else {
            setcookie($nome, $valor, $expira, '/; samesite=Lax', '', $this->https, true);
        }
    }
}
