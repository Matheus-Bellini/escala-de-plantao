<?php
namespace App\Servicos;

use App\Models\Configuracao;
use App\Models\Escala;
use App\Models\Ferias;
use App\Models\Lancamento;
use App\Models\Membro;
use App\Models\Notificacao;
use App\Models\Passagem;
use App\Models\Registro;
use App\Models\Solicitacao;
use App\Models\Usuario;
use App\Storage\StorageInterface;

/**
 * Junta tudo o que a tela precisa ao abrir, já no formato que o front usa
 * (members, records, rotations...). Os nomes em inglês são os do front.
 */
class MontadorEstado
{
    private $db;

    public function __construct(StorageInterface $db)
    {
        $this->db = $db;
    }

    /** Estado completo para quem está logado. */
    public function completo(array $usuario)
    {
        $escala = new Escala($this->db);
        $estadoPessoal = is_array($usuario['estado']) ? $usuario['estado'] : array();

        return array(
            'usuario' => Usuario::publico($usuario),
            'dados' => array(
                'members'   => (new Membro($this->db))->todos(),
                'records'   => (new Registro($this->db))->todos(),
                'rotations' => $escala->rodizio(),
                'overrides' => (object) $escala->trocas(),
                'vacations' => (new Ferias($this->db))->todos(),
                'handovers' => (new Passagem($this->db))->todos(),
                'requests'  => (new Solicitacao($this->db))->todos(),
                'notifs'    => (new Notificacao($this->db))->todos(),
                'checklistItens' => (new Configuracao($this->db))->checklist(),
                'entries'   => $this->lancamentosVisiveis($usuario),
            ),
            'perfil' => array(
                'me'             => (object) $this->perfilDaCoordenacao($usuario),
                'prefs'          => (object) array_merge(Instalador::prefsPadrao(), is_array($usuario['prefs']) ? $usuario['prefs'] : array()),
                'twofa'          => (bool) $usuario['twofa'],
                'checklist'      => (object) (isset($estadoPessoal['checklist']) && is_array($estadoPessoal['checklist']) ? $estadoPessoal['checklist'] : array()),
                'checklistMeu'   => isset($estadoPessoal['checklistMeu']) && is_array($estadoPessoal['checklistMeu']) ? array_values($estadoPessoal['checklistMeu']) : array(),
                'checkedIn'      => !empty($estadoPessoal['checkedIn']),
                'checkInAt'      => isset($estadoPessoal['checkInAt']) ? $estadoPessoal['checkInAt'] : null,
                'handoverText'   => isset($estadoPessoal['handoverText']) ? (string) $estadoPessoal['handoverText'] : '',
                'handoverSentAt' => isset($estadoPessoal['handoverSentAt']) ? $estadoPessoal['handoverSentAt'] : null,
            ),
        );
    }

    /** Só o necessário para a consulta pública "quem está de plantão". */
    public function publico($telefoneSuporte)
    {
        $escala = new Escala($this->db);
        $coord = (new Usuario($this->db))->coordenacao();
        $me = $coord ? $this->dadosPublicosCoordenacao($coord) : array('name' => 'Coordenação');
        $me['phone'] = (string) $telefoneSuporte;
        $membros = array();
        foreach ((new Membro($this->db))->todos() as $m) {
            $membros[] = Membro::publico($m, $telefoneSuporte);
        }
        return array(
            'usuario' => null,
            'dados' => array(
                'members'   => $membros,
                'records'   => array(),
                'entries'   => array(),
                'rotations' => $escala->rodizio(),
                'overrides' => (object) $escala->trocas(),
                'vacations' => (new Ferias($this->db))->todos(),
                'handovers' => array(),
                'requests'  => array(),
                'notifs'    => array(),
            ),
            'perfil' => array('me' => (object) $me),
        );
    }

    /**
     * 'me' no front: para o admin é o próprio perfil; para o plantonista é o
     * contato da coordenação (aparece em "Apoio" no Meu Plantão).
     */
    private function perfilDaCoordenacao(array $usuario)
    {
        if ($usuario['perfil'] === 'admin') {
            return $this->dadosAdmin($usuario);
        }
        $coord = (new Usuario($this->db))->coordenacao();
        return $coord ? $this->dadosPublicosCoordenacao($coord) : array('name' => 'Coordenação', 'phone' => '');
    }

    private function dadosAdmin(array $u)
    {
        $d = is_array($u['dados']) ? $u['dados'] : array();
        return array_merge(
            array('name' => $u['nome'], 'email' => $u['email'], 'phone' => '', 'role' => '', 'dept' => '', 'ramal' => ''),
            $d,
            array('email' => $u['email'])
        );
    }

    private function dadosPublicosCoordenacao(array $coord)
    {
        $d = $this->dadosAdmin($coord);
        return array('name' => $d['name'], 'phone' => $d['phone'], 'role' => $d['role'], 'dept' => $d['dept'], 'ramal' => $d['ramal'], 'email' => '');
    }

    /** A coordenação vê os lançamentos de todos; o plantonista, só os dele. */
    private function lancamentosVisiveis(array $usuario)
    {
        $todos = (new Lancamento($this->db))->todos();
        if ($usuario['perfil'] === 'admin') {
            return $todos;
        }
        $meu = $usuario['membroId'] !== null ? (int) $usuario['membroId'] : -1;
        return array_values(array_filter($todos, function ($l) use ($meu) { return (int) $l['membroId'] === $meu; }));
    }
}
