<?php
namespace App\Storage;

/**
 * Contrato de armazenamento. Os models só conversam com esta interface,
 * então trocar JSON por SQLite ou MySQL é só mudar o 'driver' no config.
 *
 * Os dados são guardados como "documentos" (arrays) agrupados em coleções
 * (membros, registros, ferias...), cada um com um id único na coleção.
 * Também há "valores" soltos por chave (ex.: o rodízio da escala).
 */
interface StorageInterface
{
    /** Lista todos os documentos da coleção, na ordem em que foram criados. */
    public function todos($colecao);

    /** Um documento pelo id, ou null. */
    public function buscar($colecao, $id);

    /** Cria ou substitui o documento. */
    public function salvar($colecao, $id, array $documento);

    /** Remove o documento. Retorna true se existia. */
    public function remover($colecao, $id);

    /** Valor guardado por chave (ou $padrao). */
    public function valor($chave, $padrao = null);

    public function definirValor($chave, $valor);

    /**
     * Executa $funcao com acesso exclusivo: nenhuma outra requisição grava
     * enquanto ela roda. Use para ler-modificar-gravar sem perder alterações.
     */
    public function transacao($funcao);

    /** Apaga tudo (usado ao restaurar os dados de exemplo). */
    public function limparTudo();

    /** Nome do driver em uso: json, sqlite ou mysql. */
    public function driver();
}
