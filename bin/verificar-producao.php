<?php
/*
 * Confere se a Escala de Plantão está pronta e segura no servidor.
 * Não altera nada.
 *
 * Uso (no servidor, na pasta do sistema):
 *     php bin/verificar-producao.php
 *     php bin/verificar-producao.php https://endereco-do-site/escala-de-plantao/
 *
 * Sem endereço, confere só o servidor (PHP, configuração, pastas e dados).
 * Com endereço, confere também pela internet se o site abre e se as pastas
 * internas (dados, configuração, código) NÃO podem ser baixadas.
 *
 * Resultado: OK, AVISO (funciona, mas veja) ou FALHA (resolver antes de abrir).
 * Termina com código 1 se houver alguma FALHA.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('RAIZ', dirname(__DIR__));
$avisos = 0;
$falhas = 0;
function ok($m) { echo "  OK     {$m}\n"; }
function aviso($m) { global $avisos; $avisos++; echo "  AVISO  {$m}\n"; }
function falha($m) { global $falhas; $falhas++; echo "  FALHA  {$m}\n"; }
function secao($t) { echo "\n{$t}\n"; }
function bytes($valor)
{
    $valor = trim((string) $valor);
    $n = (float) $valor;
    $u = strtolower(substr($valor, -1));
    return (int) ($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)));
}

/** GET simples; devolve [status, corpo]. Não segue redirecionamentos. */
function buscar($url)
{
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'verificar-producao'));
        $corpo = curl_exec($c);
        $status = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $erro = curl_error($c);
        curl_close($c);
        return array($status, $corpo === false ? '' : $corpo, $erro);
    }
    $ctx = stream_context_create(array('http' => array('ignore_errors' => true, 'timeout' => 15, 'follow_location' => 0, 'user_agent' => 'verificar-producao')));
    $corpo = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0] . ' ', $m)) {
        $status = (int) $m[1];
    }
    return array($status, $corpo === false ? '' : $corpo, $status ? '' : 'sem resposta');
}

echo "Verificação de produção — Escala de Plantão\n";

secao('PHP');
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    ok('PHP ' . PHP_VERSION);
} else {
    falha('PHP ' . PHP_VERSION . ': precisa ser 7.0 ou mais novo');
}
foreach (array('json', 'session') as $ext) {
    extension_loaded($ext) ? ok("extensão {$ext}") : falha("extensão {$ext} não está ativa");
}
extension_loaded('mbstring') ? ok('extensão mbstring') : aviso('extensão mbstring desligada (funciona, mas textos longos com acento podem ser cortados no meio de uma letra)');
function_exists('getimagesizefromstring') ? ok('leitura de imagens (fotos e prints)') : falha('getimagesizefromstring indisponível: fotos e anexos de imagem não funcionam');
if (bytes(ini_get('post_max_size')) >= 8 * 1048576) {
    ok('post_max_size = ' . ini_get('post_max_size') . ' (anexos de até 5 MB)');
} else {
    aviso('post_max_size = ' . ini_get('post_max_size') . ': aumente para 8M ou mais, senão anexos grandes falham');
}
if (ini_get('display_errors') && strtolower(ini_get('display_errors')) !== 'off' && strtolower(ini_get('display_errors')) !== 'stderr') {
    aviso('display_errors ligado no php.ini: erros podem aparecer na tela (o sistema já esconde os dele)');
}

secao('Configuração');
$config = require RAIZ . '/config/config.php';
empty($config['app']['debug']) ? ok('debug desligado') : falha("debug ligado (config.php 'debug' ou APP_DEBUG): erros mostrariam detalhes técnicos");
$tel = isset($config['suporte']['telefone']) ? $config['suporte']['telefone'] : '';
$tel !== '' ? ok("telefone do suporte: {$tel}") : aviso('telefone do suporte vazio');
!empty($config['proxy']['confiar']) ? ok('atrás de proxy: usa o IP real de quem acessa (TRUST_PROXY)') : ok('acesso direto (sem proxy)');

secao('Pastas e dados');
foreach (array('storage/dados', 'storage/sessoes', 'storage/logs', 'storage/anexos', 'public/fotos') as $pasta) {
    $caminho = RAIZ . '/' . $pasta;
    if (!is_dir($caminho)) {
        if ($pasta === 'storage/anexos') {
            ok("{$pasta}: ainda não existe (o sistema cria no primeiro anexo)");
            continue;
        }
        falha("{$pasta} não existe");
    } elseif (!is_writable($caminho)) {
        falha("{$pasta} sem permissão de gravação para este usuário (no IIS: IIS_IUSRS)");
    } else {
        ok("{$pasta} com gravação");
    }
}
$dados = RAIZ . '/storage/dados';
if (is_file($dados . '/usuarios.json')) {
    $usuarios = json_decode((string) file_get_contents($dados . '/usuarios.json'), true);
    $qtd = is_array($usuarios) ? count($usuarios) : 0;
    $qtd ? ok("{$qtd} conta(s) de acesso cadastrada(s)") : falha('storage/dados/usuarios.json existe mas não pôde ser lido (arquivo corrompido?)');
} else {
    aviso('sem dados: no primeiro acesso o sistema cria só a conta da coordenação (senha em storage/logs/senha-inicial-admin.txt)');
}
if (is_file(RAIZ . '/storage/logs/senha-inicial-admin.txt')) {
    aviso('storage/logs/senha-inicial-admin.txt existe: depois de entrar e trocar a senha, apague esse arquivo');
}
foreach (array('web.config', 'public/web.config', 'storage/web.config', '.htaccess', 'public/.htaccess', 'storage/.htaccess') as $arquivo) {
    if (!is_file(RAIZ . '/' . $arquivo)) {
        aviso("{$arquivo} não está na pasta (proteção do IIS/Apache)");
    }
}

$site = '';
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('#^https?://#i', $a)) {
        $site = rtrim($a, '/');
    }
}
if ($site !== '') {
    secao("Pela internet: {$site}");
    stripos($site, 'https://') === 0 ? ok('endereço com HTTPS') : aviso('endereço sem HTTPS: as senhas viajam abertas na rede');

    list($st, $corpo, $erro) = buscar($site . '/');
    if ($st === 200 && stripos($corpo, 'Escala de Plantão') !== false) {
        ok('página inicial abre (200)');
    } else {
        falha("página inicial: status {$st}" . ($erro ? " ({$erro})" : '') . ($st === 200 ? ' mas não parece a Escala' : ''));
    }
    list($st, $corpo) = buscar($site . '/up');
    ($st === 200 && strpos($corpo, '"ok":true') !== false) ? ok('/up responde 200 (dados e pastas de gravação OK)') : falha("/up: status {$st}");
    list($st) = buscar($site . '/login');
    $st === 200 ? ok('URLs amigáveis funcionam (/login)') : falha("/login: status {$st} (no IIS falta o módulo URL Rewrite ou os web.config)");
    list($st, $corpo) = buscar($site . '/robots.txt');
    ($st === 200 && stripos($corpo, 'Disallow: /') !== false) ? ok('robots.txt bloqueia buscadores') : aviso("robots.txt: status {$st}");

    // O que NUNCA pode ser baixado
    $proibidos = array(
        '/storage/dados/usuarios.json' => 'contas e senhas',
        '/storage/dados/_valores.json' => 'escala',
        '/storage/logs/senha-inicial-admin.txt' => 'senha inicial',
        '/storage/' => 'listagem de storage',
        '/config/config.php' => 'configuração',
        '/app/bootstrap.php' => 'código',
        '/app/Views/app/template.html' => 'código',
        '/bin/redefinir-senha.php' => 'scripts',
        '/.git/config' => 'Git',
        '/README.md' => 'documentação interna',
    );
    foreach ($proibidos as $caminho => $oque) {
        list($st, $corpo) = buscar($site . $caminho);
        $vazou = $st === 200 && (strpos($corpo, 'senhaHash') !== false || strpos($corpo, '<?php') !== false || strpos($corpo, 'Index of') !== false
            || strpos($corpo, 'To Parent Directory') !== false || strpos($corpo, '[core]') !== false || strpos($corpo, 'Senha temporária') !== false
            || strpos($corpo, 'sc-if') !== false || ($caminho === '/storage/dados/_valores.json' && strpos($corpo, 'rodizio') !== false)
            || ($caminho === '/README.md' && strpos($corpo, '# Escala') !== false));
        $vazou ? falha("{$caminho} pode ser baixado ({$oque})! Confira os web.config/.htaccess") : ok("{$caminho} bloqueado ({$st})");
    }
}

echo "\n" . ($falhas ? "{$falhas} FALHA(S)" : 'Nenhuma falha') . ($avisos ? ", {$avisos} aviso(s)" : '') . ".\n";
exit($falhas ? 1 : 0);
