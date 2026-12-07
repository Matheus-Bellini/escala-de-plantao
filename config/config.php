<?php
/**
 * Configuração do sistema. Ajuste este arquivo no servidor.
 */
return array(

    'app' => array(
        'nome'  => 'Escala de Plantão',
        'fuso'  => 'America/Sao_Paulo',
        // Caminho da URL até o sistema. null = detecta sozinho.
        // Exemplos: '' (domínio próprio) ou '/escala-de-plantao' (subpasta).
        'url_base' => null,
        // true mostra detalhes dos erros na tela. Deixe false no servidor.
        'debug' => false,
    ),

    // Número de atendimento do plantão. É o único telefone mostrado na tela
    // pública: o celular pessoal dos colaboradores nunca aparece sem login.
    'suporte' => array(
        'telefone' => '(12) 99708-7243',
    ),

    'armazenamento' => array(
        // auto   = SQLite se o PHP tiver a extensão pdo_sqlite; senão, arquivos JSON
        // json   = um arquivo .json por tipo de dado em storage/dados
        // sqlite = um único arquivo storage/dados/escala.sqlite
        // mysql  = banco MySQL/MariaDB (preencha os dados abaixo)
        'driver' => 'auto',

        'json'   => array('pasta' => RAIZ . '/storage/dados'),
        'sqlite' => array('arquivo' => RAIZ . '/storage/dados/escala.sqlite'),
        'mysql'  => array(
            'host'    => 'localhost',
            'porta'   => 3306,
            'banco'   => 'escala_plantao',
            'usuario' => 'root',
            'senha'   => '',
        ),
    ),

    // Usado SÓ quando o sistema sobe sem banco (storage/dados vazio).
    // Se você levar o banco do Laragon para o servidor, nada disto é usado.
    'instalacao' => array(
        'admin' => array(
            'nome'  => 'Administrador',
            'email' => 'plantao@admin.com',
            // Vazio = o sistema sorteia uma senha e grava em
            // storage/logs/senha-inicial-admin.txt (apague o arquivo depois de entrar).
            'senha' => '',
            'telefone' => '',
            'cargo' => 'Coordenação de TI',
            'departamento' => 'Tecnologia da Informação',
            'ramal' => '',
        ),
    ),

    // true SÓ se o servidor ficar atrás de proxy/Cloudflare: o bloqueio de senha
    // errada passa a usar o IP real de quem acessa (senão todos teriam o mesmo IP).
    'proxy' => array(
        'confiar' => false,
    ),

    'sessao' => array(
        'nome' => 'escala_sessao',
        'lembrar_dias' => 30, // "Lembrar de mim" no login
    ),
);
