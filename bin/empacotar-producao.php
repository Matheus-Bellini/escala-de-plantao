<?php
/*
 * Monta a pasta que vai para o servidor de produção (IIS ou Apache).
 *
 * Uso (Terminal do Laragon, na pasta do projeto):
 *     php bin/empacotar-producao.php
 *     php bin/empacotar-producao.php C:\caminho\da\pasta-nova
 *     php bin/empacotar-producao.php --sem-dados
 *
 * O que vai:     app, bin, config, public, storage, .htaccess e web.config.
 *                Os DADOS vão junto (equipe, senhas, escala, lançamentos,
 *                anexos e fotos), porque nesta aplicação eles são arquivos.
 * O que NÃO vai: .git, README, arquivos do Docker, sessões e logs do seu
 *                computador, a pasta "Claude outputs" e lixo do Windows.
 * --sem-dados:   leva storage e fotos vazios. No primeiro acesso o sistema
 *                cria só a conta da coordenação, com senha sorteada em
 *                storage/logs/senha-inicial-admin.txt.
 *
 * Nunca apaga nada: cria uma pasta nova (ao lado do projeto, com data e hora
 * no nome) e para se a pasta de destino já existir com arquivos.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$args = array_slice($argv, 1);
$semDados = in_array('--sem-dados', $args, true);
$caminhos = array_values(array_filter($args, function ($a) { return strpos($a, '--') !== 0; }));
$destino = $caminhos ? $caminhos[0] : dirname($raiz) . DIRECTORY_SEPARATOR . basename($raiz) . '_producao_' . date('Ymd-His');

if (is_dir($destino) && count(scandir($destino)) > 2) {
    fwrite(STDERR, "A pasta de destino já existe e não está vazia: {$destino}\nNada foi alterado.\n");
    exit(1);
}

// O que nunca vai para o servidor
$ignorar = array(
    '.git', '.gitignore', '.gitattributes', '.dockerignore', 'Dockerfile', 'docker', 'README.md',
    'Claude outputs', 'Thumbs.db', 'desktop.ini', '.DS_Store',
);
// Pastas cujo conteúdo depende da opção --sem-dados
$pastasDeDados = array('storage/dados', 'storage/anexos', 'public/fotos');
// Pastas que vão sempre vazias (são do computador onde o sistema roda)
$pastasVazias = array('storage/sessoes', 'storage/logs');
// Arquivos de proteção que ficam mesmo nas pastas vazias
$protecoes = array('.htaccess', 'web.config', '.gitkeep');

$copiados = 0;
$dadosCopiados = 0;

$copiar = function ($origem, $alvo, $relativo) use (&$copiar, $ignorar, $pastasDeDados, $pastasVazias, $protecoes, $semDados, &$copiados, &$dadosCopiados) {
    if (in_array(basename($origem), $ignorar, true)) {
        return;
    }
    if (is_dir($origem)) {
        if (!is_dir($alvo) && !mkdir($alvo, 0775, true)) {
            throw new RuntimeException("Não foi possível criar {$alvo}");
        }
        foreach (scandir($origem) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $copiar($origem . DIRECTORY_SEPARATOR . $item, $alvo . DIRECTORY_SEPARATOR . $item, ltrim($relativo . '/' . $item, '/'));
        }
        return;
    }
    // arquivos temporários e travas do armazenamento ficam para trás
    if (preg_match('/\.tmp$|^\.trava$/', basename($relativo))) {
        return;
    }
    $pasta = str_replace('\\', '/', dirname($relativo));
    $ehProtecao = in_array(basename($relativo), $protecoes, true);
    if (in_array($pasta, $pastasVazias, true) && !$ehProtecao) {
        return;
    }
    if (in_array($pasta, $pastasDeDados, true) && !$ehProtecao) {
        if ($semDados) {
            return;
        }
        $dadosCopiados++;
    }
    if (!copy($origem, $alvo)) {
        throw new RuntimeException("Não foi possível copiar {$relativo}");
    }
    $copiados++;
};

try {
    $copiar($raiz, $destino, '');
    foreach (array_merge($pastasDeDados, $pastasVazias) as $pasta) {
        $p = $destino . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pasta);
        if (!is_dir($p)) {
            mkdir($p, 0775, true);
        }
    }
} catch (RuntimeException $e) {
    fwrite(STDERR, 'ERRO: ' . $e->getMessage() . "\nA pasta ficou incompleta: apague {$destino} e rode de novo.\n");
    exit(1);
}

$temUsuarios = is_file($destino . '/storage/dados/usuarios.json');
echo "\nPasta pronta para o servidor:\n  {$destino}\n\n";
echo "  {$copiados} arquivos copiados";
echo $semDados ? " (sem dados: o sistema começa vazio)\n" : ", sendo {$dadosCopiados} de dados (equipe, escala, lançamentos, anexos e fotos)\n";
if (!$semDados && !$temUsuarios) {
    echo "  AVISO: storage/dados não tem usuarios.json. No primeiro acesso o sistema cria só a conta da coordenação.\n";
}
echo "\nPróximos passos:\n";
echo "  1. Copie a pasta inteira para o servidor.\n";
echo "  2. No servidor, dê permissão de gravação ao IIS (IIS_IUSRS) em storage\\ e public\\fotos\\.\n";
echo "  3. Rode: php bin/verificar-producao.php https://endereco-do-site/\n\n";
