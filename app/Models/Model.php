<?php
namespace App\Models;

use App\Core\HttpException;
use App\Storage\StorageInterface;

/**
 * Base dos models. Cada model diz:
 *   - em qual coleção os dados ficam ($colecao);
 *   - quais campos aceita e de que tipo ($campos);
 *   - quais são obrigatórios ($obrigatorios).
 *
 * Campos que não estão em $campos são descartados, então o front não consegue
 * gravar lixo nem campos que não deveria.
 *
 * Regras aceitas em $campos:
 *   'string'      texto (até 255 caracteres)
 *   'string:N'    texto até N caracteres
 *   'int'         número inteiro      'int?'  inteiro ou null
 *   'bool'        verdadeiro/falso
 *   'array'       lista ou objeto (ex.: histórico)
 *   'mixed'       qualquer valor simples (texto ou número)
 *   array(...)    um dos valores da lista (enum)
 */
abstract class Model
{
    protected static $colecao = '';
    protected static $tipoId = 'int';
    protected static $campos = array();
    protected static $obrigatorios = array();
    /** Nome amigável usado nas mensagens de erro. */
    protected static $nome = 'registro';

    protected $db;

    public function __construct(StorageInterface $db)
    {
        $this->db = $db;
    }

    public function colecao()
    {
        return static::$colecao;
    }

    public function todos()
    {
        return $this->db->todos(static::$colecao);
    }

    public function buscar($id)
    {
        $id = $this->normalizarId($id);
        return $id === null ? null : $this->db->buscar(static::$colecao, $id);
    }

    public function buscarOuFalhar($id)
    {
        $doc = $this->buscar($id);
        if (!$doc) {
            throw new HttpException(404, ucfirst(static::$nome) . ' não encontrado(a). Talvez outra pessoa tenha removido.');
        }
        return $doc;
    }

    public function criar(array $dados)
    {
        $self = $this;
        return $this->db->transacao(function () use ($self, $dados) {
            return $self->criarSemTransacao($dados);
        });
    }

    /** Chamado dentro da transação; subclasses sobrescrevem para regras de id. */
    public function criarSemTransacao(array $dados)
    {
        $id = isset($dados['id']) ? $this->normalizarId($dados['id']) : null;
        if ($id === null) {
            $id = $this->proximoId();
        } elseif ($this->db->buscar(static::$colecao, $id)) {
            throw new HttpException(409, 'Já existe um(a) ' . static::$nome . ' com este código. Os dados foram recarregados.');
        }
        $doc = $this->normalizar($dados);
        $doc = array('id' => $id) + $doc;
        $this->db->salvar(static::$colecao, $id, $doc);
        return $doc;
    }

    public function atualizar($id, array $dados)
    {
        $self = $this;
        $colecao = static::$colecao;
        $db = $this->db;
        return $this->db->transacao(function () use ($self, $db, $colecao, $id, $dados) {
            $atual = $self->buscarOuFalhar($id);
            $doc = $self->normalizar($dados, $atual);
            $doc = array('id' => $atual['id']) + $doc;
            $db->salvar($colecao, $atual['id'], $doc);
            return $doc;
        });
    }

    public function remover($id)
    {
        $id = $this->normalizarId($id);
        return $id === null ? false : $this->db->remover(static::$colecao, $id);
    }

    /**
     * Filtra e valida os campos. Com $atual, faz a mescla (o que não veio
     * em $dados continua como estava).
     */
    public function normalizar(array $dados, array $atual = null)
    {
        $doc = $atual ? $atual : array();
        unset($doc['id']);
        foreach (static::$campos as $campo => $regra) {
            if (array_key_exists($campo, $dados)) {
                $doc[$campo] = $this->aplicarRegra($campo, $regra, $dados[$campo]);
            } elseif (!array_key_exists($campo, $doc)) {
                $doc[$campo] = $this->valorPadrao($regra);
            }
        }
        // Remove campos antigos que não existem mais na definição
        foreach (array_keys($doc) as $campo) {
            if (!array_key_exists($campo, static::$campos)) {
                unset($doc[$campo]);
            }
        }
        foreach (static::$obrigatorios as $campo) {
            if (!isset($doc[$campo]) || $doc[$campo] === '' || $doc[$campo] === array()) {
                throw new HttpException(422, 'Campo obrigatório não informado: ' . $campo . '.');
            }
        }
        return $doc;
    }

    public function normalizarId($id)
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (static::$tipoId === 'int') {
            if (is_int($id) || (is_string($id) && preg_match('/^-?\d{1,18}$/', $id)) || (is_float($id) && floor($id) == $id)) {
                return (int) $id;
            }
            throw new HttpException(422, 'Código inválido.');
        }
        $id = trim((string) $id);
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) {
            throw new HttpException(422, 'Código inválido.');
        }
        return $id;
    }

    protected function proximoId()
    {
        $maior = 0;
        foreach ($this->todos() as $doc) {
            if (isset($doc['id']) && is_int($doc['id']) && $doc['id'] > $maior) {
                $maior = $doc['id'];
            }
        }
        return $maior + 1;
    }

    protected function aplicarRegra($campo, $regra, $valor)
    {
        if (is_array($regra)) {
            if (!in_array($valor, $regra, true)) {
                throw new HttpException(422, 'Valor inválido para ' . $campo . '.');
            }
            return $valor;
        }

        $partes = explode(':', $regra);
        $tipo = $partes[0];
        $limite = isset($partes[1]) ? (int) $partes[1] : 255;
        $anulavel = substr($tipo, -1) === '?';
        $tipo = rtrim($tipo, '?');

        if ($valor === null && $anulavel) {
            return null;
        }

        switch ($tipo) {
            case 'string':
                if ($valor === null) {
                    return '';
                }
                if (!is_scalar($valor)) {
                    throw new HttpException(422, 'Texto inválido em ' . $campo . '.');
                }
                $valor = (string) $valor;
                if ($this->tamanho($valor) > $limite) {
                    throw new HttpException(422, 'O campo ' . $campo . ' passou do limite de ' . $limite . ' caracteres.');
                }
                return $valor;
            case 'int':
                if (is_bool($valor) || !is_numeric($valor)) {
                    throw new HttpException(422, 'Número inválido em ' . $campo . '.');
                }
                return (int) round((float) $valor);
            case 'bool':
                return (bool) $valor;
            case 'array':
                if (!is_array($valor)) {
                    throw new HttpException(422, 'Lista inválida em ' . $campo . '.');
                }
                return $valor;
            case 'mixed':
                if ($valor !== null && !is_scalar($valor)) {
                    throw new HttpException(422, 'Valor inválido em ' . $campo . '.');
                }
                return $valor;
        }
        throw new \LogicException('Regra desconhecida: ' . $regra);
    }

    protected function valorPadrao($regra)
    {
        if (is_array($regra)) {
            return $regra[0];
        }
        $tipo = explode(':', $regra);
        $tipo = $tipo[0];
        if (substr($tipo, -1) === '?') {
            return null;
        }
        switch ($tipo) {
            case 'int':
                return 0;
            case 'bool':
                return false;
            case 'array':
                return array();
            case 'mixed':
                return null;
        }
        return '';
    }

    protected static function cortar($texto, $limite)
    {
        $texto = (string) $texto;
        return function_exists('mb_substr') ? mb_substr($texto, 0, $limite, 'UTF-8') : substr($texto, 0, $limite);
    }

    private function tamanho($texto)
    {
        return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
    }
}
