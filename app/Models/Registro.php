<?php
namespace App\Models;

use App\Core\HttpException;

/**
 * Chamado (CH-0001), Ocorrência (OC-0001) ou Anotação (AN-0001).
 * O número é sequencial por tipo; se duas pessoas criarem ao mesmo tempo,
 * o servidor dá o próximo número livre para a segunda.
 */
class Registro extends Model
{
    protected static $colecao = 'registros';
    protected static $tipoId = 'string';
    protected static $nome = 'registro';
    protected static $campos = array(
        'type'       => array('Chamado', 'Ocorrência', 'Anotação'),
        'title'      => 'string:300',
        'prio'       => array('Média', 'Crítica', 'Alta', 'Baixa'),
        'status'     => array('Aberto', 'Em andamento', 'Monitorando', 'Resolvido', 'Registrado'),
        'who'        => 'string:120',
        'desc'       => 'string:20000',
        'requester'  => 'string:200',
        'ticket'     => 'string:100',
        'system'     => 'string:200',
        'startAt'    => 'string:20',
        'at'         => 'string:20',
        'resolvedAt' => 'int?',
        'log'        => 'array',
    );
    protected static $obrigatorios = array('title');

    public static $prefixos = array('Chamado' => 'CH', 'Ocorrência' => 'OC', 'Anotação' => 'AN');

    public function criarSemTransacao(array $dados)
    {
        $tipo = isset($dados['type']) ? $dados['type'] : 'Chamado';
        if (!isset(self::$prefixos[$tipo])) {
            throw new HttpException(422, 'Tipo de registro inválido.');
        }
        $prefixo = self::$prefixos[$tipo];
        $id = isset($dados['id']) ? (string) $dados['id'] : '';

        // Usa o código que o front sugeriu se estiver livre e no formato certo
        $valido = preg_match('/^' . $prefixo . '-\d{1,9}$/', $id) === 1;
        if (!$valido || $this->db->buscar(static::$colecao, $id)) {
            $dados['id'] = $this->proximoCodigo($prefixo);
        }
        $dados['log'] = $this->limparLog(isset($dados['log']) ? $dados['log'] : array());
        return parent::criarSemTransacao($dados);
    }

    /**
     * '_autor' (posto pelo controller) é quem está logado. Com ele:
     *  - o autor do registro ('who') é sempre quem criou, e não muda depois;
     *  - o histórico só cresce: itens novos são acrescentados com o autor real
     *    e nada do que já existe pode ser apagado ou alterado. Assim, dois
     *    comentários feitos ao mesmo tempo ficam os dois.
     */
    public function normalizar(array $dados, array $atual = null)
    {
        $autor = isset($dados['_autor']) ? (string) $dados['_autor'] : null;
        unset($dados['_autor']);

        if ($autor !== null) {
            if ($atual) {
                unset($dados['who']);
            } else {
                $dados['who'] = $autor;
            }
        }
        if (array_key_exists('log', $dados)) {
            $enviado = $this->limparLog($dados['log']);
            $base = $atual && isset($atual['log']) && is_array($atual['log']) ? $atual['log'] : array();
            $dados['log'] = $this->mesclarLog($base, $enviado, $autor);
        }
        if (!$atual && $autor !== null && empty($dados['log'])) {
            $dados['log'] = array(array('at' => self::agoraMs(), 'who' => $autor, 'text' => 'Registro criado'));
        }
        return parent::normalizar($dados, $atual);
    }

    /** Junta o histórico salvo com o enviado: só entra o que é novo. */
    private function mesclarLog(array $existente, array $enviado, $autor)
    {
        $chaves = array();
        foreach ($existente as $e) {
            $chaves[$e['at'] . '|' . $e['text']] = true;
        }
        $agora = self::agoraMs();
        foreach ($enviado as $e) {
            $chave = $e['at'] . '|' . $e['text'];
            if (isset($chaves[$chave])) {
                continue;
            }
            if ($autor !== null) {
                $e['who'] = $autor;
                if ($e['at'] > $agora + 60000 || $e['at'] <= 0) {
                    $e['at'] = $agora; // não aceita data no futuro
                }
            }
            $existente[] = $e;
            $chaves[$chave] = true;
        }
        // ordena por data mantendo a ordem original nos empates
        $ordem = array();
        foreach ($existente as $i => $e) {
            $ordem[] = array($e['at'], $i, $e);
        }
        usort($ordem, function ($a, $b) {
            return $a[0] === $b[0] ? $a[1] - $b[1] : ($a[0] < $b[0] ? -1 : 1);
        });
        $final = array();
        foreach ($ordem as $o) {
            $final[] = $o[2];
        }
        return array_slice($final, -500);
    }

    private static function agoraMs()
    {
        return (int) round(microtime(true) * 1000);
    }

    public function proximoCodigo($prefixo)
    {
        $maior = 0;
        foreach ($this->todos() as $r) {
            if (strpos($r['id'], $prefixo . '-') === 0) {
                $n = (int) substr($r['id'], strlen($prefixo) + 1);
                $maior = max($maior, $n);
            }
        }
        return $prefixo . '-' . str_pad((string) ($maior + 1), 4, '0', STR_PAD_LEFT);
    }

    /** O histórico só aceita {at, who, text, kind}. */
    private function limparLog($log)
    {
        if (!is_array($log)) {
            return array();
        }
        $limpo = array();
        foreach (array_slice(array_values($log), -500) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $e = array(
                'at'   => isset($item['at']) && is_numeric($item['at']) ? (int) $item['at'] : 0,
                'who'  => isset($item['who']) ? self::cortar($item['who'], 120) : '',
                'text' => isset($item['text']) ? self::cortar($item['text'], 5000) : '',
            );
            if (isset($item['kind'])) {
                $e['kind'] = $item['kind'] === 'comment' ? 'comment' : 'event';
            }
            $limpo[] = $e;
        }
        return $limpo;
    }
}
