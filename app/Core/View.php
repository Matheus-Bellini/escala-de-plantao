<?php
namespace App\Core;

/**
 * Renderiza arquivos de app/Views.
 *   View::renderizar('erros/404', array('mensagem' => '...'));
 */
class View
{
    public static function renderizar($nome, array $dados = array())
    {
        $arquivo = RAIZ . '/app/Views/' . $nome . '.php';
        if (!is_file($arquivo)) {
            throw new \RuntimeException('View não encontrada: ' . $nome);
        }
        extract($dados, EXTR_SKIP);
        ob_start();
        try {
            include $arquivo;
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
        return ob_get_clean();
    }

    /** Escapa texto para HTML. */
    public static function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }

    /** Conteúdo bruto de um arquivo dentro de app/Views (sem interpretar PHP). */
    public static function arquivo($nome)
    {
        $arquivo = RAIZ . '/app/Views/' . $nome;
        if (!is_file($arquivo)) {
            throw new \RuntimeException('Arquivo de view não encontrado: ' . $nome);
        }
        return file_get_contents($arquivo);
    }
}
