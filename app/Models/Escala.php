<?php
namespace App\Models;

use App\Core\HttpException;
use App\Storage\StorageInterface;

/**
 * Regras da escala que não são listas de documentos:
 *   rodizio -> [{from, anchor, order:[ids]}]  ordem do rodízio a partir de cada semana
 *   trocas  -> {semana: idDoMembro}           trocas pontuais feitas pela coordenação
 *
 * O front calcula quem está de plantão em cada semana a partir disso + férias.
 * Semanas são contadas a partir de 05/01/2026 (mesma referência do front).
 */
class Escala
{
    const RODIZIO = 'rodizio';
    const TROCAS = 'trocas';

    private $db;

    public function __construct(StorageInterface $db)
    {
        $this->db = $db;
    }

    public function rodizio()
    {
        $r = $this->db->valor(self::RODIZIO, array());
        return is_array($r) ? array_values($r) : array();
    }

    public function trocas()
    {
        $t = $this->db->valor(self::TROCAS, array());
        return is_array($t) ? $t : array();
    }

    public function salvarRodizio($rodizio)
    {
        if (!is_array($rodizio)) {
            throw new HttpException(422, 'Rodízio inválido.');
        }
        $limpo = array();
        foreach ($rodizio as $seg) {
            if (!is_array($seg) || !isset($seg['from'], $seg['anchor'], $seg['order']) || !is_array($seg['order'])) {
                throw new HttpException(422, 'Rodízio inválido.');
            }
            $ordem = array();
            foreach ($seg['order'] as $id) {
                if (!is_numeric($id)) {
                    throw new HttpException(422, 'Rodízio inválido.');
                }
                $ordem[] = (int) $id;
            }
            $limpo[] = array('from' => (int) $seg['from'], 'anchor' => (int) $seg['anchor'], 'order' => array_values(array_unique($ordem)));
        }
        if (!$limpo) {
            throw new HttpException(422, 'O rodízio precisa ter pelo menos um trecho.');
        }
        usort($limpo, function ($a, $b) {
            return $a['from'] - $b['from'];
        });
        $this->db->definirValor(self::RODIZIO, $limpo);
        return $limpo;
    }

    public function salvarTrocas($trocas)
    {
        if (!is_array($trocas)) {
            throw new HttpException(422, 'Trocas inválidas.');
        }
        $limpo = array();
        foreach ($trocas as $semana => $membroId) {
            if (!is_numeric($semana) || !is_numeric($membroId)) {
                throw new HttpException(422, 'Trocas inválidas.');
            }
            $limpo[(string) (int) $semana] = (int) $membroId;
        }
        $this->db->definirValor(self::TROCAS, $limpo);
        return $limpo;
    }

    /** Remove um membro de todo o rodízio e das trocas (quando ele sai da equipe). */
    public function removerMembro($membroId)
    {
        $rodizio = $this->rodizio();
        foreach ($rodizio as &$seg) {
            $seg['order'] = array_values(array_filter($seg['order'], function ($id) use ($membroId) {
                return (int) $id !== (int) $membroId;
            }));
        }
        unset($seg);
        if ($rodizio) {
            $this->db->definirValor(self::RODIZIO, $rodizio);
        }
        $trocas = array();
        foreach ($this->trocas() as $semana => $id) {
            if ((int) $id !== (int) $membroId) {
                $trocas[$semana] = $id;
            }
        }
        $this->db->definirValor(self::TROCAS, $trocas);
    }
}
