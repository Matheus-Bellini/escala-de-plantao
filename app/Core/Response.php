<?php
namespace App\Core;

/**
 * Resposta HTTP. Os controllers devolvem um Response e a Aplicacao envia.
 */
class Response
{
    private $status;
    private $corpo;
    private $cabecalhos;

    public function __construct($corpo = '', $status = 200, array $cabecalhos = array())
    {
        $this->corpo = $corpo;
        $this->status = $status;
        $this->cabecalhos = $cabecalhos;
    }

    public static function json($dados, $status = 200)
    {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $json = '{"erro":"Falha ao gerar a resposta."}';
            $status = 500;
        }
        return new self($json, $status, array(
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ));
    }

    public static function html($html, $status = 200)
    {
        return new self($html, $status, array('Content-Type' => 'text/html; charset=utf-8'));
    }

    public static function redirecionar($url, $status = 302)
    {
        return new self('', $status, array('Location' => $url));
    }

    public function status()
    {
        return $this->status;
    }

    public function corpo()
    {
        return $this->corpo;
    }

    public function enviar()
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: same-origin');
            // não deixa outro site abrir o sistema escondido dentro de um quadro (clickjacking)
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'");
            header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
            foreach ($this->cabecalhos as $nome => $valor) {
                header($nome . ': ' . $valor);
            }
        }
        echo $this->corpo;
    }
}
