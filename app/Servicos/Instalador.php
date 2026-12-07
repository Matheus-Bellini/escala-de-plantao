<?php
namespace App\Servicos;

use App\Models\Escala;
use App\Models\Usuario;
use App\Storage\StorageInterface;

/**
 * Prepara o armazenamento na primeira execução (banco vazio): cria a conta
 * da coordenação e um rodízio vazio. A equipe é cadastrada pela tela Equipe.
 */
class Instalador
{
    const VERSAO = 1;

    private $db;
    private $config;

    public function __construct(StorageInterface $db, array $config)
    {
        $this->db = $db;
        $this->config = $config;
    }

    /** Instala se ainda não foi instalado. */
    public function garantir()
    {
        if ($this->db->valor('instalado')) {
            return;
        }
        $self = $this;
        $db = $this->db;
        $this->db->transacao(function () use ($self, $db) {
            if (!$db->valor('instalado')) { // outra requisição pode ter instalado enquanto esperávamos
                $self->instalar();
            }
        });
    }

    public function instalar()
    {
        $usuarios = new Usuario($this->db);
        $admin = $this->config['admin'];

        if (!$usuarios->porEmail($admin['email'])) {
            $senha = (string) $admin['senha'];
            if ($senha === '') {
                // nenhuma senha conhecida: sorteia e grava num arquivo fora do alcance do navegador
                $senha = Usuario::senhaTemporaria();
                @file_put_contents(RAIZ . '/storage/logs/senha-inicial-admin.txt',
                    "Primeiro acesso ao Escala de Plantão\n\nUsuário: " . $admin['email'] . "\nSenha temporária: " . $senha .
                    "\n\nNo primeiro acesso o sistema pede uma senha nova. Depois disso, APAGUE este arquivo.\n");
            }
            $usuarios->criar(array(
                'nome' => $admin['nome'],
                'email' => $admin['email'],
                'senhaHash' => Usuario::hash($senha),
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
                'criadoEm' => (int) round(microtime(true) * 1000),
            ));
        }

        if ($this->db->valor(Escala::RODIZIO) === null) {
            $this->db->definirValor(Escala::RODIZIO, array(array('from' => -99999, 'anchor' => 0, 'order' => array())));
            $this->db->definirValor(Escala::TROCAS, array());
        }
        $this->db->definirValor('instalado', self::VERSAO);
    }

    public static function prefsPadrao()
    {
        return array('email' => true, 'push' => true, 'friday' => true, 'remind' => true, 'weekly' => false);
    }
}
