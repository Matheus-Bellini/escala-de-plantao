<?php
namespace App\Servicos;

use App\Models\Escala;
use App\Models\Ferias;
use App\Models\Membro;
use App\Models\Notificacao;
use App\Models\Passagem;
use App\Models\Registro;
use App\Models\Solicitacao;
use App\Models\Usuario;
use App\Storage\StorageInterface;

/**
 * Prepara o armazenamento na primeira execução: conta do admin, equipe,
 * rodízio e (opcional) dados de exemplo. Os exemplos ficam em exemplo.json.
 */
class Instalador
{
    const VERSAO = 1;

    private $db;
    private $config;
    private $fuso;

    public function __construct(StorageInterface $db, array $config, $fuso)
    {
        $this->db = $db;
        $this->config = $config;
        $this->fuso = new \DateTimeZone($fuso);
    }

    public function instalado()
    {
        return (bool) $this->db->valor('instalado');
    }

    /** Instala se ainda não foi instalado. */
    public function garantir()
    {
        if ($this->instalado()) {
            return;
        }
        $self = $this;
        $db = $this->db;
        $this->db->transacao(function () use ($self, $db) {
            if (!$db->valor('instalado')) { // outra requisição pode ter instalado enquanto esperávamos
                $self->popular();
            }
        });
    }

    /** Apaga tudo e recria (botão "Restaurar dados de exemplo"). Mantém as contas existentes. */
    public function restaurar()
    {
        $self = $this;
        $db = $this->db;
        $this->db->transacao(function () use ($self, $db) {
            $usuarios = $db->todos('usuarios');
            $db->limparTudo();
            foreach ($usuarios as $u) {
                $db->salvar('usuarios', $u['id'], $u);
            }
            $self->popular();
        });
    }

    public function popular()
    {
        $exemplo = json_decode(file_get_contents(__DIR__ . '/exemplo.json'), true);
        $comExemplo = !empty($this->config['dados_exemplo']);
        $comEquipe = $comExemplo || !empty($this->config['equipe_inicial']);
        $agora = (int) round(microtime(true) * 1000);

        $usuarios = new Usuario($this->db);
        $membros = new Membro($this->db);

        // Conta da coordenação
        $admin = $this->config['admin'];
        if (!$usuarios->porEmail($admin['email'])) {
            $senhaAdmin = (string) $admin['senha'];
            if ($senhaAdmin === '') {
                // nenhuma senha conhecida: sorteia e grava num arquivo fora do alcance do navegador
                $senhaAdmin = Usuario::senhaTemporaria();
                @file_put_contents(RAIZ . '/storage/logs/senha-inicial-admin.txt',
                    "Primeiro acesso ao Escala de Plantão\n\nUsuário: " . $admin['email'] . "\nSenha temporária: " . $senhaAdmin .
                    "\n\nNo primeiro acesso o sistema pede uma senha nova. Depois disso, APAGUE este arquivo.\n");
            }
            $usuarios->criar(array(
                'nome' => $admin['nome'],
                'email' => $admin['email'],
                'senhaHash' => Usuario::hash($senhaAdmin),
                'perfil' => 'admin',
                'membroId' => null,
                'deveTrocarSenha' => true,
                'dados' => array(
                    'name' => $admin['nome'], 'email' => $admin['email'], 'phone' => $admin['telefone'],
                    'role' => $admin['cargo'], 'dept' => $admin['departamento'], 'ramal' => $admin['ramal'],
                ),
                'prefs' => self::prefsPadrao(),
                'twofa' => false,
                'estado' => array(),
                'criadoEm' => $agora,
            ));
        }

        if (!$comEquipe) {
            $this->db->definirValor(Escala::RODIZIO, array(array('from' => -99999, 'anchor' => 0, 'order' => array())));
            $this->db->definirValor(Escala::TROCAS, array());
            $this->db->definirValor('instalado', self::VERSAO);
            return;
        }

        // Equipe + contas dos plantonistas
        foreach ($exemplo['membros'] as $m) {
            $m['ini'] = self::iniciais($m['name']);
            if (!$membros->buscar($m['id'])) {
                $membros->criar($m);
            }
            if (!$usuarios->porEmail($m['email'])) {
                $usuarios->criar(array(
                    'nome' => $m['name'], 'email' => $m['email'],
                    'senhaHash' => Usuario::hash($this->config['senha_inicial_plantonistas'] !== '' ? $this->config['senha_inicial_plantonistas'] : bin2hex(random_bytes(16))),
                    'perfil' => 'plantonista', 'membroId' => $m['id'], 'deveTrocarSenha' => true,
                    'dados' => array(), 'prefs' => self::prefsPadrao(), 'twofa' => false,
                    'estado' => array(), 'criadoEm' => $agora,
                ));
            }
        }
        $rot = $exemplo['rodizio'];
        $this->db->definirValor(Escala::RODIZIO, array(array('from' => -99999, 'anchor' => $rot['anchor'], 'order' => $rot['order'])));
        $this->db->definirValor(Escala::TROCAS, array());

        if (!$comExemplo) { // só a equipe e o rodízio, sem registros fictícios
            $this->db->definirValor('instalado', self::VERSAO);
            return;
        }

        $porId = array();
        foreach ($exemplo['membros'] as $m) {
            $porId[$m['id']] = $m;
        }
        $plantonistaDaSemana = function ($semana) use ($rot, $porId) {
            $n = count($rot['order']);
            $i = (($semana - $rot['anchor']) % $n + $n) % $n;
            return $porId[$rot['order'][$i]];
        };

        // Férias de exemplo (25/12 a 03/01)
        (new Ferias($this->db))->criar(array('id' => 1, 'memberId' => 1, 'start' => 354, 'end' => 363));

        // Registros: os de exemplo ficam em horários relativos a "agora"
        $todos = array();
        foreach ($exemplo['registros_recentes'] as $r) {
            $r['horas'] = self::minutosAtras($r['time']) / 60;
            $r['extra'] = array();
            $todos[] = $r;
        }
        foreach ($exemplo['registros_antigos'] as $r) {
            $todos[] = $r;
        }
        $ch = 2469;
        $oc = 191;
        $an = 410;
        $registros = new Registro($this->db);
        foreach ($todos as $i => $r) {
            $t = (int) round($agora - $r['horas'] * 3600000);
            $quem = $plantonistaDaSemana($this->semanaDe($t));
            if (!empty($r['id'])) {
                $id = $r['id'];
            } elseif ($r['type'] === 'Chamado') {
                $id = 'CH-' . ($ch--);
            } elseif ($r['type'] === 'Ocorrência') {
                $id = 'OC-0' . ($oc--);
            } else {
                $id = 'AN-0' . ($an--);
            }
            $resolvido = $r['status'] === 'Resolvido' ? min($agora, $t + (25 + ($i * 37) % 170) * 60000) : null;
            $log = array(array('at' => $t, 'who' => $quem['name'], 'text' => 'Registro criado'));
            if ($resolvido) {
                $log[] = array('at' => $resolvido, 'who' => $quem['name'], 'text' => 'Status alterado para Resolvido');
            }
            $extra = $r['extra'];
            $this->db->salvar('registros', $id, array_merge(array('id' => $id), $registros->normalizar(array(
                'type' => $r['type'], 'title' => $r['title'], 'prio' => $r['prio'], 'status' => $r['status'],
                'who' => $quem['name'], 'desc' => $r['desc'],
                'requester' => isset($extra['requester']) ? $extra['requester'] : '',
                'ticket' => isset($extra['ticket']) ? $extra['ticket'] : '',
                'system' => isset($extra['system']) ? $extra['system'] : '',
                'startAt' => '', 'at' => $this->dataHoraLocal($t), 'resolvedAt' => $resolvido, 'log' => $log,
            ))));
        }

        // Passagens das duas semanas anteriores
        $sem = $this->semanaDe($agora);
        $passagens = new Passagem($this->db);
        $passagens->criar(array('id' => 2, 'week' => $sem - 2, 'fromId' => $plantonistaDaSemana($sem - 2)['id'], 'toId' => $plantonistaDaSemana($sem - 1)['id'],
            'at' => $this->inicioDaSemana($sem - 1) - 12 * 60000,
            'text' => 'Semana com poucos acionamentos. O backup do PRONT-01 falhou na terça e foi refeito manualmente. Celular entregue carregado.'));
        $passagens->criar(array('id' => 1, 'week' => $sem - 1, 'fromId' => $plantonistaDaSemana($sem - 1)['id'], 'toId' => $plantonistaDaSemana($sem)['id'],
            'at' => $this->inicioDaSemana($sem) - 8 * 60000,
            'text' => 'Semana tranquila no geral. Pico de CPU no PRD-DB01 na madrugada de sábado; DBA acionado, seguir monitorando (OC-0192). O CH-2477 aguarda janela para reiniciar o spooler de impressão.'));

        // Um pedido de troca pendente entre Cristivan (3) e Matheus (4)
        $wa = $sem + 1;
        while ($plantonistaDaSemana($wa)['id'] !== 3) {
            $wa++;
        }
        $wb = $wa + 1;
        while ($plantonistaDaSemana($wb)['id'] !== 4) {
            $wb++;
        }
        (new Solicitacao($this->db))->criar(array('id' => 1, 'kind' => 'swap', 'byId' => 3, 'weekA' => $wa, 'weekB' => $wb, 'withId' => 4,
            'note' => 'Compromisso familiar nessa semana.', 'status' => 'pending', 'at' => $agora - 2 * 3600000));

        $notif = new Notificacao($this->db);
        $notif->criar(array('id' => 3, 'icon' => 'event_available', 'hue' => 160, 'text' => 'Escala de dezembro publicada', 'at' => $agora - 50 * 3600000, 'read' => true, 'to' => 'escala', 'aud' => 'all'));
        $notif->criar(array('id' => 2, 'icon' => 'beach_access', 'hue' => 55, 'text' => 'Férias de Paulo Alexandre registradas (25/12 – 03/01)', 'at' => $agora - 30 * 3600000, 'read' => true, 'to' => 'escala', 'aud' => 'all'));
        $notif->criar(array('id' => 1, 'icon' => 'swap_horiz', 'hue' => 158, 'text' => 'Cristivan pediu para trocar uma semana com Matheus', 'at' => $agora - 2 * 3600000, 'read' => false, 'to' => 'solicitacoes', 'aud' => 'admin'));

        $this->db->definirValor('instalado', self::VERSAO);
    }

    public static function prefsPadrao()
    {
        return array('email' => true, 'push' => true, 'friday' => true, 'remind' => true, 'weekly' => false);
    }

    public static function iniciais($nome)
    {
        $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
        if (!$partes) {
            return '?';
        }
        $prim = function ($s, $n) {
            return function_exists('mb_substr') ? mb_substr($s, 0, $n, 'UTF-8') : substr($s, 0, $n);
        };
        $ini = count($partes) > 1 ? $prim($partes[0], 1) . $prim($partes[count($partes) - 1], 1) : $prim($partes[0], 2);
        return function_exists('mb_strtoupper') ? mb_strtoupper($ini, 'UTF-8') : strtoupper($ini);
    }

    // ---- datas no mesmo formato do front (referência: segunda 05/01/2026) ----

    private function referencia()
    {
        $d = new \DateTime('2026-01-05 00:00:00', $this->fuso);
        return $d->getTimestamp() * 1000;
    }

    /** Semana de plantão que contém o instante $ms (troca toda sexta às 17:30). */
    private function semanaDe($ms)
    {
        return (int) floor((($ms - $this->referencia()) / 86400000 - 4 - 17.5 / 24) / 7);
    }

    /** Sexta-feira 17:30 em que a semana começa, em ms. */
    private function inicioDaSemana($semana)
    {
        $d = new \DateTime('2026-01-05 00:00:00', $this->fuso);
        $dias = $semana * 7 + 4;
        $d->modify(($dias >= 0 ? '+' : '') . $dias . ' days');
        $d->setTime(17, 30, 0);
        return $d->getTimestamp() * 1000;
    }

    private function dataHoraLocal($ms)
    {
        $d = new \DateTime('@' . (int) floor($ms / 1000));
        $d->setTimezone($this->fuso);
        return $d->format('Y-m-d\TH:i');
    }

    private static function minutosAtras($texto)
    {
        if (!$texto || $texto === 'agora') {
            return 0;
        }
        if ($texto === 'ontem') {
            return 26 * 60;
        }
        if (preg_match('/(\d+)\s*(min|h)/', $texto, $m)) {
            return (int) $m[1] * ($m[2] === 'h' ? 60 : 1);
        }
        return 0;
    }
}
