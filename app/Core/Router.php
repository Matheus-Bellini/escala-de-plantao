<?php
namespace App\Core;

/**
 * Roteador simples com parâmetros nomeados.
 *
 *   $r->get('/api/registros', 'RegistrosController@listar', array('auth'));
 *   $r->put('/api/registros/{id}', 'RegistrosController@atualizar', array('auth'));
 *
 * Os parâmetros ({id}) chegam como argumentos do método do controller.
 * Middlewares disponíveis: 'auth' (precisa estar logado), 'admin'.
 */
class Router
{
    private $rotas = array();

    public function get($padrao, $acao, array $middlewares = array())
    {
        $this->adicionar('GET', $padrao, $acao, $middlewares);
    }

    public function post($padrao, $acao, array $middlewares = array())
    {
        $this->adicionar('POST', $padrao, $acao, $middlewares);
    }

    public function put($padrao, $acao, array $middlewares = array())
    {
        $this->adicionar('PUT', $padrao, $acao, $middlewares);
    }

    public function delete($padrao, $acao, array $middlewares = array())
    {
        $this->adicionar('DELETE', $padrao, $acao, $middlewares);
    }

    /** Atalho para as 4 rotas de um recurso: listar, criar, atualizar, remover. */
    public function recurso($prefixo, $controller, array $middlewares = array())
    {
        $this->get($prefixo, $controller . '@listar', $middlewares);
        $this->post($prefixo, $controller . '@criar', $middlewares);
        $this->put($prefixo . '/{id}', $controller . '@atualizar', $middlewares);
        $this->delete($prefixo . '/{id}', $controller . '@remover', $middlewares);
    }

    public function adicionar($metodo, $padrao, $acao, array $middlewares = array())
    {
        $padrao = '/' . trim($padrao, '/');
        $nomes = array();
        $regex = '';
        // Separa o padrão em texto fixo e {parametros}
        $partes = preg_split('#(\{[a-zA-Z_][a-zA-Z0-9_]*\})#', $padrao, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($partes as $parte) {
            if ($parte !== '' && $parte[0] === '{') {
                $nomes[] = substr($parte, 1, -1);
                $regex .= '([^/]+)';
            } else {
                $regex .= preg_quote($parte, '#');
            }
        }

        $this->rotas[] = array(
            'metodo' => $metodo,
            'regex' => '#^' . $regex . '$#u',
            'nomes' => $nomes,
            'acao' => $acao,
            'middlewares' => $middlewares,
        );
    }

    /**
     * Procura a rota da requisição.
     * @return array ['acao' => ..., 'parametros' => [...], 'middlewares' => [...]]
     */
    public function resolver($metodo, $caminho)
    {
        $metodoNaoPermitido = false;
        foreach ($this->rotas as $rota) {
            if (!preg_match($rota['regex'], $caminho, $m)) {
                continue;
            }
            if ($rota['metodo'] !== $metodo && !($metodo === 'HEAD' && $rota['metodo'] === 'GET')) {
                $metodoNaoPermitido = true;
                continue;
            }
            array_shift($m);
            $parametros = array();
            foreach ($rota['nomes'] as $i => $nome) {
                $parametros[$nome] = isset($m[$i]) ? $m[$i] : null;
            }
            return array('acao' => $rota['acao'], 'parametros' => $parametros, 'middlewares' => $rota['middlewares']);
        }
        if ($metodoNaoPermitido) {
            throw new HttpException(405, 'Método não permitido.');
        }
        throw new HttpException(404, 'Página não encontrada.');
    }
}
