<?php
namespace App\Storage;

/**
 * Armazenamento em arquivos JSON: storage/dados/<colecao>.json
 *
 * Proteções contra perda de dados com vários usuários ao mesmo tempo:
 *  - uma trava (flock) no arquivo .trava: gravações esperam a vez umas das outras;
 *  - cada gravação escreve num arquivo temporário e depois renomeia, então um
 *    arquivo nunca fica pela metade se o servidor cair no meio.
 */
class JsonStorage implements StorageInterface
{
    const VALORES = '_valores';

    private $pasta;
    private $handleTrava = null;
    private $profundidade = 0;
    private $cache = array();

    public function __construct($pasta)
    {
        $this->pasta = rtrim($pasta, '/\\');
        if (!is_dir($this->pasta) && !@mkdir($this->pasta, 0775, true)) {
            throw new \RuntimeException('Não foi possível criar a pasta de dados: ' . $this->pasta);
        }
        if (!is_writable($this->pasta)) {
            throw new \RuntimeException('A pasta de dados não tem permissão de escrita: ' . $this->pasta);
        }
    }

    public function driver()
    {
        return 'json';
    }

    public function todos($colecao)
    {
        return array_values($this->ler($colecao));
    }

    public function buscar($colecao, $id)
    {
        $dados = $this->ler($colecao);
        $id = (string) $id;
        return isset($dados[$id]) ? $dados[$id] : null;
    }

    public function salvar($colecao, $id, array $documento)
    {
        $self = $this;
        $this->transacao(function () use ($self, $colecao, $id, $documento) {
            $dados = $self->lerInterno($colecao);
            $dados[(string) $id] = $documento;
            $self->gravarInterno($colecao, $dados);
        });
    }

    public function remover($colecao, $id)
    {
        $self = $this;
        return $this->transacao(function () use ($self, $colecao, $id) {
            $dados = $self->lerInterno($colecao);
            $id = (string) $id;
            if (!array_key_exists($id, $dados)) {
                return false;
            }
            unset($dados[$id]);
            $self->gravarInterno($colecao, $dados);
            return true;
        });
    }

    public function valor($chave, $padrao = null)
    {
        $valores = $this->ler(self::VALORES);
        return array_key_exists($chave, $valores) ? $valores[$chave] : $padrao;
    }

    public function definirValor($chave, $valor)
    {
        $self = $this;
        $this->transacao(function () use ($self, $chave, $valor) {
            $valores = $self->lerInterno(JsonStorage::VALORES);
            $valores[$chave] = $valor;
            $self->gravarInterno(JsonStorage::VALORES, $valores);
        });
    }

    public function transacao($funcao)
    {
        $this->travar(LOCK_EX);
        $this->profundidade++;
        try {
            $resultado = call_user_func($funcao);
        } catch (\Exception $e) {
            $this->finalizarTransacao();
            throw $e;
        } catch (\Throwable $e) {
            $this->finalizarTransacao();
            throw $e;
        }
        $this->finalizarTransacao();
        return $resultado;
    }

    public function limparTudo()
    {
        $self = $this;
        $this->transacao(function () use ($self) {
            foreach (glob($self->pasta() . '/*.json') as $arquivo) {
                @unlink($arquivo);
            }
            $self->esvaziarCache();
        });
    }

    // ---- uso interno (públicos só porque closures do PHP 7.0 precisam) ----

    public function pasta()
    {
        return $this->pasta;
    }

    public function esvaziarCache()
    {
        $this->cache = array();
    }

    public function lerInterno($colecao)
    {
        if (isset($this->cache[$colecao])) {
            return $this->cache[$colecao];
        }
        $arquivo = $this->arquivo($colecao);
        $dados = array();
        if (is_file($arquivo)) {
            $conteudo = file_get_contents($arquivo);
            if ($conteudo !== false && $conteudo !== '') {
                $dados = json_decode($conteudo, true);
                if (!is_array($dados)) {
                    throw new \RuntimeException('Arquivo de dados corrompido: ' . basename($arquivo) . '. Restaure o backup.');
                }
            }
        }
        if ($this->profundidade > 0) {
            $this->cache[$colecao] = $dados;
        }
        return $dados;
    }

    public function gravarInterno($colecao, array $dados)
    {
        $arquivo = $this->arquivo($colecao);
        $json = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Não foi possível converter os dados para JSON.');
        }
        $temporario = $arquivo . '.' . getmypid() . '.tmp';
        if (file_put_contents($temporario, $json) === false) {
            throw new \RuntimeException('Não foi possível gravar em ' . $this->pasta);
        }
        if (!@rename($temporario, $arquivo)) {
            // Windows pode recusar renomear por cima de um arquivo aberto
            @unlink($temporario);
            if (file_put_contents($arquivo, $json) === false) {
                throw new \RuntimeException('Não foi possível gravar ' . basename($arquivo));
            }
        }
        $this->cache[$colecao] = $dados;
    }

    private function ler($colecao)
    {
        if ($this->profundidade > 0) {
            return $this->lerInterno($colecao);
        }
        // Leitura fora de transação: trava compartilhada para não ler no meio de uma gravação
        $this->travar(LOCK_SH);
        try {
            $dados = $this->lerInterno($colecao);
        } catch (\Exception $e) {
            $this->destravar();
            throw $e;
        }
        $this->destravar();
        return $dados;
    }

    private function arquivo($colecao)
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $colecao)) {
            throw new \InvalidArgumentException('Nome de coleção inválido: ' . $colecao);
        }
        return $this->pasta . '/' . $colecao . '.json';
    }

    private function travar($modo)
    {
        if ($this->profundidade > 0) {
            return; // já está dentro de uma transação (trava exclusiva)
        }
        $this->handleTrava = fopen($this->pasta . '/.trava', 'c');
        if (!$this->handleTrava || !flock($this->handleTrava, $modo)) {
            throw new \RuntimeException('Não foi possível travar a pasta de dados.');
        }
    }

    private function destravar()
    {
        if ($this->handleTrava) {
            flock($this->handleTrava, LOCK_UN);
            fclose($this->handleTrava);
            $this->handleTrava = null;
        }
    }

    private function finalizarTransacao()
    {
        $this->profundidade--;
        if ($this->profundidade === 0) {
            $this->cache = array();
            $this->destravar();
        }
    }
}
