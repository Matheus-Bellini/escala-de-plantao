<?php
namespace App\Storage;

use PDO;

/**
 * Armazenamento em banco via PDO: SQLite (um arquivo) ou MySQL/MariaDB.
 * As tabelas são criadas sozinhas na primeira execução.
 *
 *   documentos(seq, colecao, id, dados)  -> cada linha é um documento JSON
 *   valores(chave, dados)                -> valores soltos (rodízio, trocas...)
 */
class PdoStorage implements StorageInterface
{
    private $pdo;
    private $driver;
    private $profundidade = 0;

    public static function sqlite($arquivo)
    {
        $pasta = dirname($arquivo);
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0775, true);
        }
        if (!is_writable($pasta)) {
            throw new \RuntimeException('A pasta do banco SQLite não tem permissão de escrita: ' . $pasta);
        }
        $pdo = new PDO('sqlite:' . $arquivo, null, null, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10, // espera até 10s se outra requisição estiver gravando
        ));
        try {
            $pdo->exec('PRAGMA journal_mode = WAL');
        } catch (\PDOException $e) {
            // algumas hospedagens não aceitam WAL; segue no modo padrão
        }
        return new self($pdo, 'sqlite');
    }

    public static function mysql(array $c)
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int) $c['porta'], $c['banco']);
        $pdo = new PDO($dsn, $c['usuario'], $c['senha'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ));
        return new self($pdo, 'mysql');
    }

    public function __construct(PDO $pdo, $driver)
    {
        $this->pdo = $pdo;
        $this->driver = $driver;
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->criarTabelas();
    }

    public function driver()
    {
        return $this->driver;
    }

    public function todos($colecao)
    {
        $st = $this->pdo->prepare('SELECT dados FROM documentos WHERE colecao = ? ORDER BY seq');
        $st->execute(array($colecao));
        $lista = array();
        foreach ($st->fetchAll() as $linha) {
            $lista[] = $this->decodificar($linha['dados']);
        }
        return $lista;
    }

    public function buscar($colecao, $id)
    {
        $st = $this->pdo->prepare('SELECT dados FROM documentos WHERE colecao = ? AND id = ?');
        $st->execute(array($colecao, (string) $id));
        $linha = $st->fetch();
        return $linha ? $this->decodificar($linha['dados']) : null;
    }

    public function salvar($colecao, $id, array $documento)
    {
        $json = $this->codificar($documento);
        $pdo = $this->pdo;
        $this->transacao(function () use ($pdo, $colecao, $id, $json) {
            $st = $pdo->prepare('SELECT seq FROM documentos WHERE colecao = ? AND id = ?');
            $st->execute(array($colecao, (string) $id));
            if ($st->fetch()) {
                $up = $pdo->prepare('UPDATE documentos SET dados = ? WHERE colecao = ? AND id = ?');
                $up->execute(array($json, $colecao, (string) $id));
            } else {
                $in = $pdo->prepare('INSERT INTO documentos (colecao, id, dados) VALUES (?, ?, ?)');
                $in->execute(array($colecao, (string) $id, $json));
            }
        });
    }

    public function remover($colecao, $id)
    {
        $st = $this->pdo->prepare('DELETE FROM documentos WHERE colecao = ? AND id = ?');
        $st->execute(array($colecao, (string) $id));
        return $st->rowCount() > 0;
    }

    public function valor($chave, $padrao = null)
    {
        $st = $this->pdo->prepare('SELECT dados FROM valores WHERE chave = ?');
        $st->execute(array($chave));
        $linha = $st->fetch();
        return $linha ? $this->decodificar($linha['dados']) : $padrao;
    }

    public function definirValor($chave, $valor)
    {
        $json = $this->codificar($valor);
        $pdo = $this->pdo;
        $this->transacao(function () use ($pdo, $chave, $json) {
            $pdo->prepare('DELETE FROM valores WHERE chave = ?')->execute(array($chave));
            $pdo->prepare('INSERT INTO valores (chave, dados) VALUES (?, ?)')->execute(array($chave, $json));
        });
    }

    public function transacao($funcao)
    {
        if ($this->profundidade > 0) {
            $this->profundidade++;
            try {
                $r = call_user_func($funcao);
            } catch (\Exception $e) {
                $this->profundidade--;
                throw $e;
            }
            $this->profundidade--;
            return $r;
        }

        $this->iniciar();
        $this->profundidade = 1;
        try {
            $resultado = call_user_func($funcao);
        } catch (\Exception $e) {
            $this->profundidade = 0;
            $this->desfazer();
            throw $e;
        } catch (\Throwable $e) {
            $this->profundidade = 0;
            $this->desfazer();
            throw $e;
        }
        $this->profundidade = 0;
        $this->confirmar();
        return $resultado;
    }

    public function limparTudo()
    {
        $pdo = $this->pdo;
        $this->transacao(function () use ($pdo) {
            $pdo->exec('DELETE FROM documentos');
            $pdo->exec('DELETE FROM valores');
        });
    }

    private function iniciar()
    {
        if ($this->driver === 'sqlite') {
            // IMMEDIATE: já reserva a escrita, as outras requisições esperam a vez
            $this->pdo->exec('BEGIN IMMEDIATE');
        } else {
            $this->pdo->query("SELECT GET_LOCK('escala_plantao', 15)");
            $this->pdo->beginTransaction();
        }
    }

    private function confirmar()
    {
        if ($this->driver === 'sqlite') {
            $this->pdo->exec('COMMIT');
        } else {
            $this->pdo->commit();
            $this->pdo->query("SELECT RELEASE_LOCK('escala_plantao')");
        }
    }

    private function desfazer()
    {
        try {
            if ($this->driver === 'sqlite') {
                $this->pdo->exec('ROLLBACK');
            } else {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $this->pdo->query("SELECT RELEASE_LOCK('escala_plantao')");
            }
        } catch (\PDOException $e) {
            // nada a desfazer
        }
    }

    private function criarTabelas()
    {
        if ($this->driver === 'sqlite') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS documentos (
                seq INTEGER PRIMARY KEY AUTOINCREMENT,
                colecao TEXT NOT NULL,
                id TEXT NOT NULL,
                dados TEXT NOT NULL,
                UNIQUE (colecao, id)
            )');
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS valores (chave TEXT PRIMARY KEY, dados TEXT NOT NULL)');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS documentos (
                seq BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                colecao VARCHAR(40) NOT NULL,
                id VARCHAR(64) NOT NULL,
                dados LONGTEXT NOT NULL,
                UNIQUE KEY colecao_id (colecao, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS valores (
                chave VARCHAR(64) NOT NULL PRIMARY KEY,
                dados LONGTEXT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        }
    }

    private function codificar($valor)
    {
        $json = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Não foi possível converter os dados para JSON.');
        }
        return $json;
    }

    private function decodificar($json)
    {
        $valor = json_decode($json, true);
        return $valor;
    }
}
