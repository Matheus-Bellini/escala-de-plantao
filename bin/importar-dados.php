<?php
/*
 * Recebe os dados gerados por bin/exportar-dados.php.
 *
 * Uso (no servidor/contêiner, na pasta do sistema):
 *     php bin/importar-dados.php                  (cole o texto e tecle Enter)
 *     php bin/importar-dados.php arquivo.txt
 *     php bin/importar-dados.php --substituir     (troca dados que já existem)
 *
 * Sem --substituir, recusa se já houver contas cadastradas: nunca apaga dados
 * por engano. Com --substituir, guarda uma cópia dos arquivos atuais em
 * storage/dados/antes-da-importacao-AAAAMMDD-HHMMSS/ antes de trocar.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$args = array_slice($argv, 1);
$substituir = in_array('--substituir', $args, true);
$entrada = array_values(array_filter($args, function ($a) { return strpos($a, '--') !== 0; }));

if ($entrada) {
    $texto = @file_get_contents($entrada[0]);
    if ($texto === false) {
        fwrite(STDERR, "Não foi possível ler {$entrada[0]}\n");
        exit(1);
    }
} else {
    echo "Cole o conteúdo do arquivo (de INICIO-ESCALA até FIM-ESCALA):\n";
    $texto = '';
    while (($linha = fgets(STDIN)) !== false) {
        $texto .= $linha;
        if (strpos($linha, 'FIM-ESCALA') !== false) {
            break;
        }
    }
}

$ini = strpos($texto, 'INICIO-ESCALA');
$fim = strpos($texto, 'FIM-ESCALA');
if ($ini === false || $fim === false) {
    fwrite(STDERR, "Conteúdo incompleto: precisa ir de INICIO-ESCALA até FIM-ESCALA. Nada foi alterado.\n");
    exit(1);
}
$base64 = preg_replace('/\s+/', '', substr($texto, $ini + 13, $fim - $ini - 13));
$bruto = base64_decode($base64, true);
$json = $bruto === false ? false : @gzuncompress($bruto);
$pacote = $json === false ? null : json_decode($json, true);
if (!is_array($pacote) || empty($pacote['arquivos']) || !is_array($pacote['arquivos'])) {
    fwrite(STDERR, "O texto colado está corrompido (faltou alguma linha?). Nada foi alterado.\n");
    exit(1);
}

$dados = $raiz . '/storage/dados';
if (is_file($dados . '/usuarios.json') && !$substituir) {
    fwrite(STDERR, "Já existem contas neste servidor. Para trocar pelos dados importados, rode com --substituir.\nNada foi alterado.\n");
    exit(1);
}

// valida tudo antes de gravar qualquer coisa
$gravar = array();
foreach ($pacote['arquivos'] as $relativo => $conteudo) {
    if (preg_match('#^storage/dados/[a-z_]+\.json$#', $relativo)) {
        $destino = $raiz . '/' . $relativo;
    } elseif (preg_match('#^fotos/membro-\d+-[a-f0-9]+\.(jpg|png|webp)$#', $relativo)) {
        $destino = $raiz . '/public/fotos/' . basename($relativo);
    } else {
        fwrite(STDERR, "Arquivo inesperado no pacote: {$relativo}. Nada foi alterado.\n");
        exit(1);
    }
    $bin = base64_decode($conteudo, true);
    if ($bin === false || (substr($relativo, -5) === '.json' && json_decode($bin, true) === null)) {
        fwrite(STDERR, "Conteúdo inválido em {$relativo}. Nada foi alterado.\n");
        exit(1);
    }
    $gravar[$destino] = $bin;
}

if ($substituir && glob($dados . '/*.json')) {
    $copia = $dados . '/antes-da-importacao-' . date('Ymd-His');
    mkdir($copia, 0770, true);
    foreach (glob($dados . '/*.json') as $f) {
        copy($f, $copia . '/' . basename($f));
    }
    echo "Cópia dos dados anteriores: {$copia}\n";
}

$souRoot = function_exists('posix_geteuid') && posix_geteuid() === 0;
foreach ($gravar as $destino => $bin) {
    if (!is_dir(dirname($destino))) {
        mkdir(dirname($destino), 0775, true);
    }
    $tmp = $destino . '.importando';
    file_put_contents($tmp, $bin);
    rename($tmp, $destino);
    if ($souRoot) {
        @chown($destino, 'www-data'); // no contêiner o PHP do site roda como www-data
        @chgrp($destino, 'www-data');
    }
}

echo count($gravar) . " arquivo(s) importado(s). Abra o sistema e entre com a sua conta.\n";
