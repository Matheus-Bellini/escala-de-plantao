<?php
namespace App\Models;

use App\Core\HttpException;
use App\Storage\StorageInterface;

/**
 * Configurações que a coordenação ajusta pela tela.
 *
 *   checklist -> itens do "Checklist do turno" [{id, text}]
 *                O plantonista marca os itens a cada semana de plantão.
 */
class Configuracao
{
    const CHECKLIST = 'checklist_itens';
    const MAX_ITENS = 30;

    private $db;

    public function __construct(StorageInterface $db)
    {
        $this->db = $db;
    }

    /** Itens do checklist (os padrões até a coordenação mudar). */
    public function checklist()
    {
        $itens = $this->db->valor(self::CHECKLIST, null);
        return is_array($itens) ? array_values($itens) : self::checklistPadrao();
    }

    public function salvarChecklist($itens)
    {
        $limpo = self::limparItens($itens);
        $this->db->definirValor(self::CHECKLIST, $limpo);
        return $limpo;
    }

    /** Valida uma lista de itens [{id, text}] (da coordenação ou de uma pessoa). */
    public static function limparItens($itens)
    {
        if (!is_array($itens)) {
            throw new HttpException(422, 'Checklist inválido.');
        }
        if (count($itens) > self::MAX_ITENS) {
            throw new HttpException(422, 'O checklist pode ter no máximo ' . self::MAX_ITENS . ' itens.');
        }
        $limpo = array();
        $ids = array();
        foreach (array_values($itens) as $item) {
            if (!is_array($item)) {
                throw new HttpException(422, 'Checklist inválido.');
            }
            $id = isset($item['id']) ? (string) $item['id'] : '';
            if (!preg_match('/^[A-Za-z0-9_-]{1,24}$/', $id) || isset($ids[$id])) {
                $id = 'c' . bin2hex(random_bytes(4)); // id novo e único
            }
            $ids[$id] = true;
            $texto = isset($item['text']) ? trim((string) $item['text']) : '';
            $texto = function_exists('mb_substr') ? mb_substr($texto, 0, 200, 'UTF-8') : substr($texto, 0, 200);
            $limpo[] = array('id' => $id, 'text' => $texto);
        }
        return $limpo;
    }

    public static function checklistPadrao()
    {
        $textos = array(
            'Receber o celular do plantão carregado',
            'Ler a passagem da semana anterior',
            'Verificar painel de monitoramento',
            'Conferir status dos backups noturnos',
            'Revisar chamados pendentes',
            'Testar VPN e links das filiais',
        );
        $itens = array();
        foreach ($textos as $i => $t) {
            $itens[] = array('id' => 'c' . ($i + 1), 'text' => $t);
        }
        return $itens;
    }
}
