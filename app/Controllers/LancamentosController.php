<?php
namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;
use App\Models\Lancamento;

/**
 * Lançamentos individuais do plantão. Cada plantonista vê e edita só os seus;
 * a coordenação vê e edita os de todos.
 */
class LancamentosController extends RecursoController
{
    /** Tipos de anexo aceitos: prints e documentos. */
    private static $tipos = array(
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
    );
    const MAX_BYTES = 5242880; // 5 MB por arquivo

    protected function modelo()
    {
        return new Lancamento($this->db());
    }

    public function listar()
    {
        $todos = $this->modelo()->todos();
        if (!$this->ehAdmin()) {
            $meu = $this->meuMembroId();
            $todos = array_values(array_filter($todos, function ($l) use ($meu) { return (int) $l['membroId'] === $meu; }));
        }
        return $this->json($todos);
    }

    protected function antesDeCriar(array $dados)
    {
        if (!$this->ehAdmin()) {
            if ($this->meuMembroId() === null) {
                $this->proibido();
            }
            $dados['membroId'] = $this->meuMembroId(); // o plantonista só lança para si
        } elseif (empty($dados['membroId'])) {
            throw new HttpException(422, 'Escolha de quem é o lançamento.');
        }
        $dados['anexos'] = array();
        $dados['criadoEm'] = (int) round(microtime(true) * 1000);
        return $dados;
    }

    protected function antesDeAtualizar(array $atual, array $dados)
    {
        $this->exigirDono($atual);
        unset($dados['anexos'], $dados['criadoEm']);
        if (!$this->ehAdmin()) {
            unset($dados['membroId']);
        }
        return $dados;
    }

    protected function antesDeRemover(array $atual)
    {
        $this->exigirDono($atual);
    }

    protected function depoisDeRemover(array $atual)
    {
        foreach ((array) $atual['anexos'] as $anexo) {
            $this->apagarArquivo($anexo);
        }
    }

    /** POST /api/lancamentos/{id}/anexos {nome, arquivo: "data:<tipo>;base64,..."} */
    public function enviarAnexo($id)
    {
        $modelo = $this->modelo();
        $lanc = $modelo->buscarOuFalhar($id);
        $this->exigirDono($lanc);
        if (count((array) $lanc['anexos']) >= Lancamento::MAX_ANEXOS) {
            throw new HttpException(422, 'Cada lançamento pode ter no máximo ' . Lancamento::MAX_ANEXOS . ' anexos.');
        }

        $arquivo = (string) $this->request->entrada('arquivo', '');
        if (!preg_match('#^data:([a-z]+/[a-z0-9.+-]+);base64,([A-Za-z0-9+/=\s]+)$#', $arquivo, $m) || !isset(self::$tipos[$m[1]])) {
            throw new HttpException(422, 'Envie uma imagem (PNG, JPG, GIF, WEBP) ou um PDF.');
        }
        $tipo = $m[1];
        $binario = base64_decode($m[2], true);
        if ($binario === false || $binario === '') {
            throw new HttpException(422, 'Arquivo inválido.');
        }
        if (strlen($binario) > self::MAX_BYTES) {
            throw new HttpException(422, 'O arquivo passa de 5 MB.');
        }
        // confere o conteúdo de verdade, não só o que o navegador disse
        if ($tipo === 'application/pdf') {
            if (strncmp($binario, '%PDF-', 5) !== 0) {
                throw new HttpException(422, 'O arquivo não é um PDF válido.');
            }
        } else {
            $info = @getimagesizefromstring($binario);
            $aceitos = array(IMAGETYPE_PNG => 'image/png', IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_GIF => 'image/gif');
            if (defined('IMAGETYPE_WEBP')) {
                $aceitos[IMAGETYPE_WEBP] = 'image/webp';
            }
            if (!$info || !isset($aceitos[$info[2]])) {
                throw new HttpException(422, 'O arquivo não é uma imagem válida.');
            }
            $tipo = $aceitos[$info[2]];
        }

        $pasta = Lancamento::pastaAnexos();
        if (!is_dir($pasta) && !@mkdir($pasta, 0775, true)) {
            throw new \RuntimeException('Não foi possível criar a pasta storage/anexos.');
        }
        $anexoId = bin2hex(random_bytes(8));
        $arquivoNome = (int) $lanc['id'] . '-' . $anexoId . '.' . self::$tipos[$tipo];
        if (file_put_contents($pasta . '/' . $arquivoNome, $binario) === false) {
            throw new \RuntimeException('Não foi possível gravar o anexo em storage/anexos.');
        }

        $nome = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/', '', (string) $this->request->entrada('nome', '')));
        if ($nome === '') {
            $nome = 'anexo.' . self::$tipos[$tipo];
        }
        $nome = function_exists('mb_substr') ? mb_substr($nome, 0, 120, 'UTF-8') : substr($nome, 0, 120);
        $novo = array('id' => $anexoId, 'arquivo' => $arquivoNome, 'nome' => $nome, 'tipo' => $tipo, 'tam' => strlen($binario));

        $db = $this->db();
        $item = $db->transacao(function () use ($modelo, $id, $novo) {
            $atual = $modelo->buscarOuFalhar($id);
            $anexos = (array) $atual['anexos'];
            $anexos[] = $novo;
            return $modelo->atualizar($id, array('anexos' => $anexos));
        });
        return $this->json(array('item' => $item), 201);
    }

    /** GET /api/lancamentos/{id}/anexos/{anexo}: abre o arquivo (só para quem pode ver o lançamento) */
    public function abrirAnexo($id, $anexo)
    {
        $lanc = $this->modelo()->buscarOuFalhar($id);
        $this->exigirDono($lanc);
        $a = $this->acharAnexo($lanc, $anexo);
        $caminho = Lancamento::pastaAnexos() . '/' . $a['arquivo'];
        if (!is_file($caminho)) {
            throw new HttpException(404, 'O arquivo deste anexo não foi encontrado.');
        }
        $nomeSeguro = str_replace(array('"', "\r", "\n"), '', $a['nome']);
        return new Response(file_get_contents($caminho), 200, array(
            'Content-Type' => $a['tipo'],
            'Content-Length' => (string) filesize($caminho),
            'Content-Disposition' => 'inline; filename="' . $nomeSeguro . '"; filename*=UTF-8\'\'' . rawurlencode($a['nome']),
            'Cache-Control' => 'private, no-store',
        ));
    }

    /** DELETE /api/lancamentos/{id}/anexos/{anexo} */
    public function removerAnexo($id, $anexo)
    {
        $modelo = $this->modelo();
        $lanc = $modelo->buscarOuFalhar($id);
        $this->exigirDono($lanc);
        $self = $this;
        $item = $this->db()->transacao(function () use ($modelo, $id, $anexo, $self) {
            $atual = $modelo->buscarOuFalhar($id);
            $restantes = array();
            foreach ((array) $atual['anexos'] as $a) {
                if ($a['id'] === $anexo) {
                    $self->apagarArquivo($a);
                } else {
                    $restantes[] = $a;
                }
            }
            return $modelo->atualizar($id, array('anexos' => $restantes));
        });
        return $this->json(array('item' => $item));
    }

    /** Público só porque closures do PHP 7.0 precisam. */
    public function apagarArquivo($anexo)
    {
        if (is_array($anexo) && isset($anexo['arquivo']) && preg_match('/^\d+-[a-f0-9]{16}\.(png|jpg|gif|webp|pdf)$/', $anexo['arquivo'])) {
            @unlink(Lancamento::pastaAnexos() . '/' . $anexo['arquivo']);
        }
    }

    private function acharAnexo(array $lanc, $anexoId)
    {
        foreach ((array) $lanc['anexos'] as $a) {
            if (isset($a['id']) && $a['id'] === (string) $anexoId) {
                return $a;
            }
        }
        throw new HttpException(404, 'Anexo não encontrado.');
    }

    private function exigirDono(array $lanc)
    {
        if (!$this->ehAdmin() && (int) $lanc['membroId'] !== $this->meuMembroId()) {
            $this->proibido('Esse lançamento é de outra pessoa.');
        }
    }
}
