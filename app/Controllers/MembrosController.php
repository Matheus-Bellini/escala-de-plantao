<?php
namespace App\Controllers;

use App\Core\HttpException;
use App\Models\Escala;
use App\Models\Ferias;
use App\Models\Membro;
use App\Models\Solicitacao;
use App\Models\Usuario;
use App\Servicos\Instalador;

/**
 * Equipe. Cada membro com e-mail ganha uma conta de plantonista; a senha
 * temporária volta na resposta para a coordenação repassar.
 */
class MembrosController extends RecursoController
{
    protected function modelo()
    {
        return new Membro($this->db());
    }

    protected function antesDeCriar(array $dados)
    {
        $this->auth()->exigirAdmin();
        unset($dados['foto']); // foto só pela rota própria
        $email = isset($dados['email']) ? trim($dados['email']) : '';
        if ($email !== '' && (new Usuario($this->db()))->emailEmUso($email)) {
            throw new HttpException(422, 'Já existe uma conta com o e-mail ' . $email . '.');
        }
        $dados = $this->validarLogin($dados, null);
        return $dados;
    }

    protected function depoisDeCriar(array $membro, array $resposta)
    {
        if (trim($membro['email']) !== '') {
            $resposta['senhaTemporaria'] = $this->criarConta($membro);
        }
        return $resposta;
    }

    protected function antesDeAtualizar(array $atual, array $dados)
    {
        if (!$this->ehAdmin()) {
            // Plantonista: só o próprio cadastro, e só alguns campos
            if ((int) $atual['id'] !== $this->meuMembroId()) {
                $this->proibido('Você só pode alterar o seu próprio cadastro.');
            }
            $dados = array_intersect_key($dados, array_flip(Membro::camposDoProprio()));
        }
        unset($dados['foto']); // foto só pela rota própria
        $dados = $this->validarLogin($dados, (new Usuario($this->db()))->porMembro($atual['id']));
        if (isset($dados['email']) && trim($dados['email']) !== '') {
            $conta = (new Usuario($this->db()))->porMembro($atual['id']);
            if ((new Usuario($this->db()))->emailEmUso($dados['email'], $conta ? $conta['id'] : null)) {
                throw new HttpException(422, 'O e-mail ' . trim($dados['email']) . ' já é usado por outra conta.');
            }
        }
        return $dados;
    }

    protected function depoisDeAtualizar(array $antes, array $depois)
    {
        // Mantém nome e e-mail de login iguais ao cadastro
        $usuarios = new Usuario($this->db());
        $conta = $usuarios->porMembro($depois['id']);
        if ($conta && trim($depois['email']) !== '') {
            $usuarios->atualizar($conta['id'], array('nome' => $depois['name'], 'email' => trim($depois['email']), 'usuario' => isset($depois['login']) ? $depois['login'] : ''));
        }
    }

    protected function antesDeRemover(array $atual)
    {
        $this->auth()->exigirAdmin();
    }

    protected function depoisDeRemover(array $membro)
    {
        $db = $this->db();
        $id = (int) $membro['id'];
        $this->apagarArquivoDaFoto($membro);
        $usuarios = new Usuario($db);
        $conta = $usuarios->porMembro($id);
        if ($conta) {
            $usuarios->remover($conta['id']);
        }
        (new Escala($db))->removerMembro($id);
        $ferias = new Ferias($db);
        foreach ($ferias->todos() as $f) {
            if ((int) $f['memberId'] === $id) {
                $ferias->remover($f['id']);
            }
        }
        $solicitacoes = new Solicitacao($db);
        foreach ($solicitacoes->todos() as $s) {
            if ((int) $s['byId'] === $id || (int) $s['withId'] === $id) {
                $solicitacoes->remover($s['id']);
            }
        }
    }

    /** POST /api/membros/{id}/senha — gera uma senha temporária nova. */
    public function redefinirSenha($id)
    {
        $membro = $this->modelo()->buscarOuFalhar($id);
        if (trim($membro['email']) === '') {
            throw new HttpException(422, 'Cadastre um e-mail para ' . $membro['name'] . ' antes de gerar a senha.');
        }
        $usuarios = new Usuario($this->db());
        $conta = $usuarios->porMembro($membro['id']);
        if (!$conta) {
            $senha = $this->criarConta($membro);
        } else {
            $senha = Usuario::senhaTemporaria();
            $usuarios->atualizar($conta['id'], array('senhaHash' => Usuario::hash($senha), 'deveTrocarSenha' => true));
        }
        $conta = $usuarios->porMembro($membro['id']);
        return $this->json(array('senhaTemporaria' => $senha, 'email' => $membro['email'], 'usuario' => $conta ? Usuario::usuarioDe($conta) : ''));
    }

    /**
     * POST /api/membros/{id}/foto {imagem: "data:image/jpeg;base64,..."}
     * A tela já manda a foto recortada e reduzida (320x320). Coordenação troca de
     * qualquer um; o plantonista, só a própria.
     */
    public function enviarFoto($id)
    {
        $membro = $this->modelo()->buscarOuFalhar($id);
        $this->exigirPodeMudarFoto($membro);

        $imagem = (string) $this->request->entrada('imagem', '');
        if (!preg_match('#^data:image/(jpeg|png);base64,([A-Za-z0-9+/=\s]+)$#', $imagem, $m)) {
            throw new HttpException(422, 'Envie uma imagem JPG ou PNG.');
        }
        $binario = base64_decode($m[2], true);
        if ($binario === false || strlen($binario) > 2 * 1024 * 1024) {
            throw new HttpException(422, 'Imagem inválida ou maior que 2 MB.');
        }
        $info = @getimagesizefromstring($binario);
        if (!$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG), true) || $info[0] > 4000 || $info[1] > 4000) {
            throw new HttpException(422, 'O arquivo enviado não é uma imagem válida.');
        }

        $pasta = RAIZ . '/public/fotos';
        if (!is_dir($pasta) && !@mkdir($pasta, 0775, true)) {
            throw new \RuntimeException('Não foi possível criar a pasta public/fotos.');
        }
        $extensao = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $nome = 'membro-' . (int) $membro['id'] . '-' . bin2hex(random_bytes(4)) . '.' . $extensao;
        if (file_put_contents($pasta . '/' . $nome, $binario) === false) {
            throw new \RuntimeException('Não foi possível gravar a foto em public/fotos.');
        }

        $this->apagarArquivoDaFoto($membro);
        $item = $this->modelo()->atualizar($membro['id'], array('foto' => 'fotos/' . $nome));
        return $this->json(array('item' => $item));
    }

    /** DELETE /api/membros/{id}/foto */
    public function removerFoto($id)
    {
        $membro = $this->modelo()->buscarOuFalhar($id);
        $this->exigirPodeMudarFoto($membro);
        $this->apagarArquivoDaFoto($membro);
        $item = $this->modelo()->atualizar($membro['id'], array('foto' => ''));
        return $this->json(array('item' => $item));
    }

    private function exigirPodeMudarFoto(array $membro)
    {
        if (!$this->ehAdmin() && (int) $membro['id'] !== $this->meuMembroId()) {
            $this->proibido('Você só pode trocar a sua própria foto.');
        }
    }

    private function apagarArquivoDaFoto(array $membro)
    {
        $foto = isset($membro['foto']) ? (string) $membro['foto'] : '';
        if (preg_match('#^fotos/membro-\d+-[a-f0-9]+\.(jpg|png)$#', $foto)) {
            @unlink(RAIZ . '/public/' . $foto);
        }
    }

    /** Normaliza o usuário de login (nome.sobrenome) e confere se ninguém mais usa. */
    private function validarLogin(array $dados, $conta)
    {
        if (!array_key_exists('login', $dados)) {
            return $dados;
        }
        $login = Usuario::normalizarUsuario($dados['login']);
        if ($login !== '' && (new Usuario($this->db()))->usuarioEmUso($login, $conta ? $conta['id'] : null)) {
            throw new HttpException(422, 'O usuário ' . $login . ' já é usado por outra pessoa.');
        }
        $dados['login'] = $login;
        return $dados;
    }

    private function criarConta(array $membro)
    {
        $senha = Usuario::senhaTemporaria();
        (new Usuario($this->db()))->criar(array(
            'nome' => $membro['name'],
            'email' => trim($membro['email']),
            'usuario' => isset($membro['login']) ? $membro['login'] : '',
            'senhaHash' => Usuario::hash($senha),
            'perfil' => 'plantonista',
            'membroId' => $membro['id'],
            'deveTrocarSenha' => true,
            'dados' => array(),
            'prefs' => Instalador::prefsPadrao(),
            'twofa' => false,
            'estado' => array(),
            'criadoEm' => (int) round(microtime(true) * 1000),
        ));
        return $senha;
    }
}
