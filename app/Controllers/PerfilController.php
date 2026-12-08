<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Configuracao;
use App\Models\Usuario;

/** Dados e preferências do usuário logado. */
class PerfilController extends Controller
{
    /** Estado pessoal do plantonista que fica salvo na conta. */
    const ESTADO = array('checklist', 'checklistMeu', 'checkedIn', 'checkInAt', 'handoverText', 'handoverSentAt');

    /** PUT /api/perfil {me?, prefs?, twofa?, checklist?, ...} — só as chaves enviadas mudam. */
    public function atualizar()
    {
        $usuario = $this->auth()->usuario();
        $entrada = $this->entrada();
        $alteracoes = array();

        if (array_key_exists('me', $entrada) && $usuario['perfil'] === 'admin') {
            $alteracoes = array_merge($alteracoes, $this->dadosDoAdmin($usuario, $entrada['me']));
        }
        if (array_key_exists('prefs', $entrada)) {
            if (!is_array($entrada['prefs'])) {
                throw new HttpException(422, 'Preferências inválidas.');
            }
            $prefs = array();
            foreach ($entrada['prefs'] as $k => $v) {
                if (preg_match('/^[a-zA-Z]{1,30}$/', $k)) {
                    $prefs[$k] = (bool) $v;
                }
            }
            $alteracoes['prefs'] = $prefs;
        }
        if (array_key_exists('twofa', $entrada)) {
            $alteracoes['twofa'] = (bool) $entrada['twofa'];
        }

        $estado = is_array($usuario['estado']) ? $usuario['estado'] : array();
        $mudouEstado = false;
        foreach (self::ESTADO as $chave) {
            if (array_key_exists($chave, $entrada)) {
                $estado[$chave] = $this->limparEstado($chave, $entrada[$chave]);
                $mudouEstado = true;
            }
        }
        if ($mudouEstado) {
            $alteracoes['estado'] = $estado;
        }

        if ($alteracoes) {
            $usuario = (new Usuario($this->db()))->atualizar($usuario['id'], $alteracoes);
            $this->auth()->iniciarSessaoDe($usuario);
        }
        return $this->json(array('ok' => true, 'usuario' => Usuario::publico($usuario)));
    }

    /** PUT /api/perfil/senha {atual, nova} */
    public function senha()
    {
        $usuario = $this->auth()->usuario();
        $atual = (string) $this->request->entrada('atual', '');
        $nova = (string) $this->request->entrada('nova', '');
        if (!password_verify($atual, $usuario['senhaHash'])) {
            throw new HttpException(422, 'A senha atual está incorreta.');
        }
        Usuario::validarSenhaNova($nova);
        if ($nova === $atual) {
            throw new HttpException(422, 'A nova senha precisa ser diferente da atual.');
        }
        $usuario = (new Usuario($this->db()))->atualizar($usuario['id'], array(
            'senhaHash' => Usuario::hash($nova),
            'deveTrocarSenha' => false,
        ));
        $this->auth()->iniciarSessaoDe($usuario); // mantém esta sessão; as outras caem
        return $this->json(array('ok' => true, 'usuario' => Usuario::publico($usuario)));
    }

    private function dadosDoAdmin(array $usuario, $me)
    {
        if (!is_array($me)) {
            throw new HttpException(422, 'Perfil inválido.');
        }
        $dados = is_array($usuario['dados']) ? $usuario['dados'] : array();
        foreach (array('name' => 120, 'phone' => 40, 'role' => 120, 'dept' => 120, 'ramal' => 20, 'email' => 160) as $campo => $limite) {
            if (array_key_exists($campo, $me)) {
                $valor = trim((string) $me[$campo]);
                $dados[$campo] = function_exists('mb_substr') ? mb_substr($valor, 0, $limite, 'UTF-8') : substr($valor, 0, $limite);
            }
        }
        $alteracoes = array('dados' => $dados);
        if (!empty($dados['name'])) {
            $alteracoes['nome'] = $dados['name'];
        }
        // E-mail do perfil é o e-mail de login; só troca se for válido e livre
        if (!empty($dados['email']) && Usuario::normalizarEmail($dados['email']) !== Usuario::normalizarEmail($usuario['email'])) {
            if (filter_var($dados['email'], FILTER_VALIDATE_EMAIL) && !(new Usuario($this->db()))->emailEmUso($dados['email'], $usuario['id'])) {
                $alteracoes['email'] = $dados['email'];
            }
        }
        return $alteracoes;
    }

    private function limparEstado($chave, $valor)
    {
        switch ($chave) {
            case 'checklist':
                return is_array($valor) ? array_map('boolval', $valor) : array();
            case 'checklistMeu': // itens do checklist que só esta pessoa usa
                return Configuracao::limparItens($valor);
            case 'checkedIn':
                return (bool) $valor;
            case 'handoverText':
                $valor = (string) $valor;
                return function_exists('mb_substr') ? mb_substr($valor, 0, 10000, 'UTF-8') : substr($valor, 0, 10000);
            default: // checkInAt, handoverSentAt: instante em ms ou null
                return is_numeric($valor) ? (int) $valor : null;
        }
    }
}
