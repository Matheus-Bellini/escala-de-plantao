<?php
namespace App\Core;

use App\Servicos\Instalador;
use App\Storage\StorageFactory;

/**
 * Monta as peças (config, sessão, armazenamento, rotas) e atende a requisição.
 */
class Aplicacao
{
    private $config;
    private $request;
    private $sessao;
    private $db = null;
    private $auth = null;
    private $base;

    public function __construct(array $config)
    {
        $this->config = $config;
        date_default_timezone_set($config['app']['fuso']);
        $this->base = $config['app']['url_base'] !== null ? rtrim($config['app']['url_base'], '/') : self::detectarBase();
        $this->request = new Request($this->base, !empty($config['proxy']['confiar']));
        $this->sessao = new Sessao($config['sessao'], $this->request->ehHttps());
    }

    public function executar()
    {
        try {
            $resposta = $this->despachar();
        } catch (HttpException $e) {
            $resposta = $this->respostaDeErro($e->status(), $e->getMessage(), $e->extra());
        } catch (\Exception $e) {
            $resposta = $this->erroInterno($e);
        } catch (\Throwable $e) {
            $resposta = $this->erroInterno($e);
        }
        if ($this->request->ehHttps() && !headers_sent()) {
            // navegador passa a usar só HTTPS neste site por 1 ano
            header('Strict-Transport-Security: max-age=31536000');
        }
        $resposta->enviar();
    }

    private function despachar()
    {
        // Monitoramento (Docker/Dokploy a cada 30 s) não abre sessão:
        // senão cada verificação criaria um arquivo novo em storage/sessoes.
        $semSessao = in_array($this->request->caminho(), array('/health', '/up'), true);
        if (!$semSessao) {
            $this->sessao->iniciar();
        }

        $rotas = require RAIZ . '/config/rotas.php';
        $router = new Router();
        $rotas($router);

        $rota = $router->resolver($this->request->metodo(), $this->request->caminho());

        // Proteção CSRF: toda requisição que altera dados precisa do token da sessão
        if ($this->request->metodo() !== 'GET' && $this->request->metodo() !== 'HEAD') {
            if (!$this->sessao->csrfValido($this->request->cabecalho('X-CSRF-Token'))) {
                throw new HttpException(419, 'A página ficou muito tempo aberta. Recarregue e tente de novo.');
            }
        }

        foreach ($rota['middlewares'] as $mw) {
            if ($mw === 'auth') {
                $this->auth()->exigirLogin();
            } elseif ($mw === 'admin') {
                $this->auth()->exigirAdmin();
            }
        }

        $partes = explode('@', $rota['acao']);
        $classe = 'App\\Controllers\\' . $partes[0];
        $metodo = $partes[1];
        $controller = new $classe($this);
        $resposta = call_user_func_array(array($controller, $metodo), array_values($rota['parametros']));
        if (!$resposta instanceof Response) {
            $resposta = Response::json($resposta);
        }
        return $resposta;
    }

    // ---- serviços compartilhados (criados só quando usados) ----

    public function config($chave = null)
    {
        return $chave === null ? $this->config : (isset($this->config[$chave]) ? $this->config[$chave] : null);
    }

    public function request()
    {
        return $this->request;
    }

    public function sessao()
    {
        return $this->sessao;
    }

    public function base()
    {
        return $this->base;
    }

    public function db()
    {
        if ($this->db === null) {
            $this->db = StorageFactory::criar($this->config['armazenamento']);
            $instalador = new Instalador($this->db, $this->config['instalacao']);
            $instalador->garantir();
        }
        return $this->db;
    }

    public function auth()
    {
        if ($this->auth === null) {
            $this->auth = new Auth($this->sessao, $this->db());
        }
        return $this->auth;
    }

    // ---- erros ----

    private function respostaDeErro($status, $mensagem, array $extra = array())
    {
        if ($this->request->ehApi()) {
            return Response::json(array_merge(array('erro' => $mensagem), $extra), $status);
        }
        $html = View::renderizar('erros/erro', array('status' => $status, 'mensagem' => $mensagem, 'base' => $this->base));
        return Response::html($html, $status);
    }

    private function erroInterno($e)
    {
        $arquivoLog = RAIZ . '/storage/logs/erros.log';
        if (is_file($arquivoLog) && filesize($arquivoLog) > 5 * 1024 * 1024) {
            @rename($arquivoLog, $arquivoLog . '.1'); // guarda só o log anterior
        }
        $linha = date('Y-m-d H:i:s') . ' ' . get_class($e) . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine() . "\n" . self::rastroSemArgumentos($e) . "\n\n";
        @file_put_contents($arquivoLog, $linha, FILE_APPEND);
        if (!empty($this->config['app']['log_stderr'])) {
            @file_put_contents('php://stderr', '[escala] ' . $linha); // aparece na aba Logs do Dokploy
        }
        $mensagem = !empty($this->config['app']['debug'])
            ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
            : 'Erro interno no servidor. Detalhes em storage/logs/erros.log.';
        return $this->respostaDeErro(500, $mensagem);
    }

    /** Descobre se o sistema está na raiz do domínio ou numa subpasta. */
    private static function detectarBase()
    {
        $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/index.php';
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/'); // no Windows, dirname('/x.php') devolve '\\'
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        $uri = rawurldecode($uri);
        if ($dir !== '' && ($uri === $dir || strpos($uri, $dir . '/') === 0)) {
            return $dir;
        }
        if (substr($dir, -7) === '/public') {
            return substr($dir, 0, -7);
        }
        return $dir;
    }

    /** Caminho do erro sem os valores passados às funções: o log nunca guarda senhas. */
    private static function rastroSemArgumentos($e)
    {
        $linhas = array();
        foreach ($e->getTrace() as $i => $passo) {
            $onde = isset($passo['file']) ? $passo['file'] . '(' . (isset($passo['line']) ? $passo['line'] : '?') . ')' : '[interno]';
            $funcao = (isset($passo['class']) ? $passo['class'] . (isset($passo['type']) ? $passo['type'] : '::') : '') . $passo['function'] . '()';
            $linhas[] = '#' . $i . ' ' . $onde . ': ' . $funcao;
        }
        return implode("\n", $linhas);
    }
}
