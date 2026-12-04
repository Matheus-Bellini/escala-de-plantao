<?php
/**
 * Carregamento inicial: versão do PHP, autoloader das classes App\* e pastas de trabalho.
 * Compatível com PHP 7.0 a 7.3 (e também roda em 8.x).
 */

if (version_compare(PHP_VERSION, '7.0.0', '<')) {
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    exit('Este sistema precisa de PHP 7.0 ou superior. Versão atual: ' . PHP_VERSION);
}

// Autoloader: App\Core\Router -> app/Core/Router.php
spl_autoload_register(function ($classe) {
    $prefixo = 'App\\';
    if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
        return;
    }
    $relativo = str_replace('\\', '/', substr($classe, strlen($prefixo)));
    $arquivo = RAIZ . '/app/' . $relativo . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

// Pastas que o sistema precisa conseguir gravar
foreach (array('/storage/dados', '/storage/sessoes', '/storage/logs') as $pasta) {
    if (!is_dir(RAIZ . $pasta)) {
        @mkdir(RAIZ . $pasta, 0775, true);
    }
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/storage/logs/php-erros.log');
error_reporting(E_ALL);
