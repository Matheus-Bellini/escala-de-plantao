<?php
namespace App\Core;

/**
 * Dados da requisição atual (método, caminho, corpo JSON, cabeçalhos).
 */
class Request
{
    private $metodo;
    private $caminho;
    private $base;
    private $corpo = null;
    private $confiarProxy;

    public function __construct($base, $confiarProxy = false)
    {
        $this->confiarProxy = (bool) $confiarProxy;
        $this->base = rtrim($base, '/');

        $metodo = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
        // Alguns servidores bloqueiam PUT/DELETE; o front manda POST com este cabeçalho
        if ($metodo === 'POST') {
            $override = $this->cabecalho('X-HTTP-Method-Override');
            if ($override && in_array(strtoupper($override), array('PUT', 'PATCH', 'DELETE'), true)) {
                $metodo = strtoupper($override);
            }
        }
        $this->metodo = $metodo;

        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $caminho = parse_url($uri, PHP_URL_PATH);
        $caminho = rawurldecode($caminho === null || $caminho === false ? '/' : $caminho);
        if ($this->base !== '' && strpos($caminho, $this->base) === 0) {
            $caminho = substr($caminho, strlen($this->base));
        }
        // /public/... quando acessado sem o .htaccess da raiz
        if (strpos($caminho, '/public/') === 0 || $caminho === '/public') {
            $caminho = substr($caminho, 7);
        }
        if (substr($caminho, 0, 10) === '/index.php') {
            $caminho = substr($caminho, 10);
        }
        $caminho = '/' . trim((string) $caminho, '/');
        $this->caminho = $caminho;
    }

    public function metodo()
    {
        return $this->metodo;
    }

    public function caminho()
    {
        return $this->caminho;
    }

    public function base()
    {
        return $this->base;
    }

    public function ehApi()
    {
        return $this->caminho === '/api' || strpos($this->caminho, '/api/') === 0;
    }

    public function cabecalho($nome)
    {
        $chave = 'HTTP_' . strtoupper(str_replace('-', '_', $nome));
        if (isset($_SERVER[$chave])) {
            return $_SERVER[$chave];
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, $nome) === 0) {
                    return $v;
                }
            }
        }
        return null;
    }

    /** Corpo da requisição decodificado de JSON (array associativo). */
    public function json()
    {
        if ($this->corpo === null) {
            $bruto = file_get_contents('php://input');
            $dados = $bruto === '' || $bruto === false ? array() : json_decode($bruto, true);
            if (!is_array($dados)) {
                if ($bruto !== '' && $bruto !== false) {
                    throw new HttpException(400, 'Corpo da requisição não é um JSON válido.');
                }
                $dados = array();
            }
            $this->corpo = $dados;
        }
        return $this->corpo;
    }

    public function entrada($chave, $padrao = null)
    {
        $dados = $this->json();
        return array_key_exists($chave, $dados) ? $dados[$chave] : $padrao;
    }

    /**
     * IP de quem acessa. Atrás de proxy/Cloudflare (config 'proxy' => confiar),
     * usa o IP real enviado pelo proxy; senão todos pareceriam o mesmo IP.
     */
    public function ip()
    {
        if ($this->confiarProxy) {
            foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR') as $chave) {
                if (!empty($_SERVER[$chave])) {
                    $ip = trim(explode(',', $_SERVER[$chave])[0]);
                    if (filter_var($ip, FILTER_VALIDATE_IP)) {
                        return $ip;
                    }
                }
            }
        }
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    }

    public function ehHttps()
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        // O cabeçalho do proxy só vale com TRUST_PROXY: senão qualquer um poderia forjá-lo
        if (!$this->confiarProxy) {
            return false;
        }
        $proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '';
        return strtolower(trim(explode(',', $proto)[0])) === 'https';
    }
}
