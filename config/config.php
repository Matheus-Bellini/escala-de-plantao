<?php
/**
 * Configuração do sistema.
 *
 * No IIS/Apache: ajuste os valores aqui mesmo.
 * No Docker/Dokploy: os valores podem vir das variáveis de ambiente (lista e
 * explicação em .env.example); quando a variável não existe, vale o que está
 * escrito abaixo.
 */
$ambiente = function ($nome, $padrao) {
    $valor = getenv($nome);
    if ($valor === false || $valor === '') {
        return $padrao;
    }
    if (is_bool($padrao)) {
        return in_array(strtolower(trim($valor)), array('1', 'true', 'sim', 'yes', 'on'), true);
    }
    return $valor;
};

return array(

    'app' => array(
        'nome'  => 'Escala de Plantão',
        'fuso'  => 'America/Sao_Paulo',
        // Caminho da URL até o sistema. null = detecta sozinho.
        // Exemplos: '' (domínio próprio) ou '/escala-de-plantao' (subpasta).
        'url_base' => null,
        // true mostra detalhes dos erros na tela. Deixe false no servidor.
        'debug' => $ambiente('APP_DEBUG', false),
        // true = erros também vão para a saída do contêiner (aba Logs do Dokploy).
        // O Dockerfile já liga; no IIS/Laragon fica só o storage/logs/erros.log.
        'log_stderr' => $ambiente('LOG_STDERR', false),
    ),

    // Número de atendimento do plantão. É o único telefone mostrado na tela
    // pública: o celular pessoal dos colaboradores nunca aparece sem login.
    'suporte' => array(
        'telefone' => $ambiente('SUPORTE_TELEFONE', '(12) 99708-7243'),
    ),

    'armazenamento' => array(
        // Um arquivo .json por tipo de dado (equipe, registros, férias...).
        // Funciona em qualquer PHP, sem banco de dados.
        'pasta' => RAIZ . '/storage/dados',
    ),

    // Usado SÓ quando o sistema sobe sem dados (storage/dados vazio).
    // Se você levar a pasta storage/dados do Laragon para o servidor, nada disto é usado.
    'instalacao' => array(
        'admin' => array(
            'nome'  => 'Administrador',
            'email' => $ambiente('ESCALA_ADMIN_EMAIL', 'plantao@admin.com'),
            // Vazio = o sistema sorteia uma senha e grava em
            // storage/logs/senha-inicial-admin.txt (apague o arquivo depois de entrar).
            // No Dokploy, prefira a variável ESCALA_ADMIN_SENHA (como segredo).
            'senha' => $ambiente('ESCALA_ADMIN_SENHA', ''),
            'telefone' => '',
            'cargo' => 'Coordenação de TI',
            'departamento' => 'Tecnologia da Informação',
            'ramal' => '',
        ),
    ),

    // true SÓ se o servidor ficar atrás de proxy (Traefik do Dokploy, Cloudflare):
    // o bloqueio de senha errada passa a usar o IP real de quem acessa
    // (senão todos teriam o mesmo IP). No Dokploy: TRUST_PROXY=true.
    'proxy' => array(
        'confiar' => $ambiente('TRUST_PROXY', false),
    ),

    'sessao' => array(
        'nome' => 'escala_sessao',
        'lembrar_dias' => 30, // "Lembrar de mim" no login
    ),
);
