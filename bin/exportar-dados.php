<?php
/*
 * Gera um arquivo de texto com os dados da Escala (equipe, contas, escala,
 * registros, férias, lançamentos e checklist) para levar a outro servidor,
 * por exemplo para dentro do contêiner do Dokploy.
 *
 * Uso (Terminal do Laragon, na pasta do projeto):
 *     php bin/exportar-dados.php
 *     php bin/exportar-dados.php --com-fotos      (inclui as fotos dos membros)
 *
 * Cria "escala-dados-AAAAMMDD-HHMMSS.txt" ao lado do projeto. O conteúdo é
 * texto (base64) para poder ser colado no terminal do servidor; depois de
 * importar, APAGUE esse arquivo: ele contém as contas (senhas criptografadas).
 * Os anexos dos lançamentos não vão (podem ser grandes demais para colar).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$comFotos = in_array('--com-fotos', array_slice($argv, 1), true);
$arquivos = array();

foreach (glob($raiz . '/storage/dados/*.json') as $f) {
    $arquivos['storage/dados/' . basename($f)] = base64_encode(file_get_contents($f));
}
if (!$arquivos) {
    fwrite(STDERR, "Não há dados em storage/dados. Nada foi exportado.\n");
    exit(1);
}
if ($comFotos) {
    foreach (glob($raiz . '/public/fotos/membro-*') as $f) {
        $arquivos['fotos/' . basename($f)] = base64_encode(file_get_contents($f));
    }
}

$pacote = json_encode(array('escala' => 1, 'gerado' => date('c'), 'arquivos' => $arquivos));
$texto = chunk_split(base64_encode(gzcompress($pacote, 9)), 76, "\n");
$destino = dirname($raiz) . DIRECTORY_SEPARATOR . 'escala-dados-' . date('Ymd-His') . '.txt';
file_put_contents($destino, "INICIO-ESCALA\n" . $texto . "FIM-ESCALA\n");

echo "Dados exportados (" . count($arquivos) . " arquivos, " . round(filesize($destino) / 1024) . " KB):\n  {$destino}\n\n";
echo "No servidor (terminal do contêiner, na pasta do sistema):\n";
echo "  php bin/importar-dados.php\n";
echo "  e cole todo o conteúdo do arquivo (de INICIO-ESCALA até FIM-ESCALA).\n\n";
echo "Depois de importar, apague o arquivo do seu computador.\n";
