<?php
/**
 * Todas as rotas do sistema. Formato: 'Controller@metodo'.
 * Middlewares: 'auth' = precisa estar logado | 'admin' = só coordenação.
 */
use App\Core\Router;

return function (Router $r) {

    // ---------- Saúde: responde 200 quando o sistema está no ar ----------
    $r->get('/up', 'EstadoController@saude');
    $r->get('/health', 'EstadoController@saude');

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
    $r->recurso('/api/lancamentos', 'LancamentosController', array('auth'));
    $r->post('/api/lancamentos/{id}/anexos', 'LancamentosController@enviarAnexo', array('auth'));
    $r->get('/api/lancamentos/{id}/anexos/{anexo}', 'LancamentosController@abrirAnexo', array('auth'));
    $r->delete('/api/lancamentos/{id}/anexos/{anexo}', 'LancamentosController@removerAnexo', array('auth'));

    // ---------- API: regras da escala (só coordenação) ----------
    $r->put('/api/escala/rodizio', 'EscalaController@rodizio', array('admin'));
    $r->put('/api/escala/trocas', 'EscalaController@trocas', array('admin'));

    // ---------- API: configurações (só coordenação) ----------
    $r->put('/api/config/checklist', 'ConfiguracaoController@checklist', array('admin'));

    // ---------- API: perfil do usuário logado ----------
    $r->put('/api/perfil', 'PerfilController@atualizar', array('auth'));
    $r->put('/api/perfil/senha', 'PerfilController@senha', array('auth'));
};
