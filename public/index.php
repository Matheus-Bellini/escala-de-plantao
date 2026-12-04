<?php
/**
 * Front controller: toda requisição passa por aqui.
 * O .htaccess desta pasta manda para cá tudo o que não for arquivo real (assets).
 */
define('RAIZ', dirname(__DIR__));

require RAIZ . '/app/bootstrap.php';

$config = require RAIZ . '/config/config.php';
$app = new App\Core\Aplicacao($config);
$app->executar();
