<?php
/**
 * Redefine a senha de qualquer conta pela linha de comando (útil se a
 * coordenação esquecer a própria senha).
 *
 *   php bin/redefinir-senha.php email@empresa.com.br NovaSenha123
 *
 * A pessoa terá que trocar a senha no próximo acesso.
 */
if (PHP_SAPI !== 'cli') {
    exit('Use pela linha de comando.');
}
define('RAIZ', dirname(__DIR__));
require RAIZ . '/app/bootstrap.php';

$config = require RAIZ . '/config/config.php';
date_default_timezone_set($config['app']['fuso']);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php bin/redefinir-senha.php email nova-senha\n");
    exit(1);
}
list(, $email, $senha) = $argv;
if (strlen($senha) < App\Models\Usuario::SENHA_MINIMA) {
    fwrite(STDERR, 'A senha precisa ter pelo menos ' . App\Models\Usuario::SENHA_MINIMA . " caracteres.\n");
    exit(1);
}

$db = App\Storage\StorageFactory::criar($config['armazenamento']);
(new App\Servicos\Instalador($db, $config['instalacao'], $config['app']['fuso']))->garantir();
$usuarios = new App\Models\Usuario($db);
$conta = $usuarios->porEmail($email);
if (!$conta) {
    fwrite(STDERR, "Nenhuma conta com o e-mail $email.\n");
    exit(1);
}
$usuarios->atualizar($conta['id'], array('senhaHash' => App\Models\Usuario::hash($senha), 'deveTrocarSenha' => true));
$db->definirValor('tentativas_login', array()); // libera bloqueios por senha errada
echo "Senha de {$conta['nome']} redefinida. Ela vai pedir para trocar no próximo acesso.\n";
