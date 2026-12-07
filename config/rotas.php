<?php
/**
 * Todas as rotas do sistema. Formato: 'Controller@metodo'.
 * Middlewares: 'auth' = precisa estar logado | 'admin' = só coordenação.
 */
use App\Core\Router;

return function (Router $r) {

    // ---------- Páginas (URLs amigáveis) ----------
    // Todas abrem a mesma tela; o front mostra a página certa pela URL.
    $r->get('/', 'PaginaController@inicio');
    $r->get('/{pagina}', 'PaginaController@abrir');

    // ---------- API: sessão ----------
    $r->post('/api/entrar', 'AuthController@entrar');
    $r->post('/api/sair', 'AuthController@sair');

    // ---------- API: carga inicial ----------
    $r->get('/api/estado', 'EstadoController@estado', array('auth'));  // tudo que o usuário logado pode ver
    $r->get('/api/publico', 'EstadoController@publico');                // consulta "quem está de plantão" sem login
    $r->post('/api/restaurar-exemplo', 'EstadoController@restaurar', array('admin'));

    // ---------- API: recursos (listar, criar, atualizar, remover) ----------
    $r->recurso('/api/membros', 'MembrosController', array('auth'));
    $r->post('/api/membros/{id}/senha', 'MembrosController@redefinirSenha', array('admin'));
    $r->post('/api/membros/{id}/foto', 'MembrosController@enviarFoto', array('auth'));
    $r->delete('/api/membros/{id}/foto', 'MembrosController@removerFoto', array('auth'));
    $r->recurso('/api/registros', 'RegistrosController', array('auth'));
    $r->recurso('/api/ferias', 'FeriasController', array('auth'));
    $r->recurso('/api/passagens', 'PassagensController', array('auth'));
    $r->recurso('/api/solicitacoes', 'SolicitacoesController', array('auth'));
    $r->recurso('/api/notificacoes', 'NotificacoesController', array('auth'));

    // ---------- API: regras da escala (só coordenação) ----------
    $r->put('/api/escala/rodizio', 'EscalaController@rodizio', array('admin'));
    $r->put('/api/escala/trocas', 'EscalaController@trocas', array('admin'));

    // ---------- API: configurações (só coordenação) ----------
    $r->put('/api/config/checklist', 'ConfiguracaoController@checklist', array('admin'));

    // ---------- API: perfil do usuário logado ----------
    $r->put('/api/perfil', 'PerfilController@atualizar', array('auth'));
    $r->put('/api/perfil/senha', 'PerfilController@senha', array('auth'));
};
