<?php
// TEMPORÁRIO: grava em public/assets/vendor os arquivos que o navegador baixou
// (React e fontes). Só aceita pedidos do próprio computador. Será removido.
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
if (!in_array($ip, array('127.0.0.1', '::1'), true)) { http_response_code(403); exit('proibido'); }
$nome = basename(isset($_GET['nome']) ? $_GET['nome'] : '');
if (!preg_match('/^[a-z0-9._-]+\.(js|woff2|css)$/i', $nome)) { http_response_code(400); exit('nome invalido'); }
$dir = __DIR__ . '/assets/vendor';
if (!is_dir($dir)) { mkdir($dir, 0775, true); }
$dados = file_get_contents('php://input');
if ($dados === false || $dados === '' || strlen($dados) > 8 * 1024 * 1024) { http_response_code(413); exit('tamanho'); }
file_put_contents($dir . '/' . $nome, $dados);
echo strlen($dados);
