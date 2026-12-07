# Escala de Plantão

Portal de escala de plantão da TI: rodízio semanal, férias, trocas, registros do plantão (chamados, ocorrências e anotações), passagem de plantão e relatórios.

- **Backend:** PHP 7.0 a 7.3 (também roda no 8.x), MVC próprio, sem Composer e sem dependências.
- **Dados:** arquivos JSON dentro de `storage/dados/`. Não precisa de banco de dados.
- **Tela:** a mesma interface de antes, agora com login de verdade e URLs amigáveis (`/escala`, `/registros`, `/equipe`...).

## Estrutura

```
escala-de-plantao/
├── .htaccess / web.config desviam tudo para public/ (Apache / IIS)
├── public/                ÚNICA pasta acessível pelo navegador
│   ├── index.php          front controller: toda requisição passa por aqui
│   ├── .htaccess, web.config  URLs amigáveis (Apache / IIS)
│   ├── fotos/             fotos dos membros
│   └── assets/js/
│       ├── escala-api.js  ponte tela ↔ API (envia só o que mudou)
│       └── support.js     runtime da interface (não editar)
├── config/
│   ├── config.php         configurações (fuso, suporte, conta inicial...)
│   └── rotas.php          TODAS as rotas do sistema
├── app/
│   ├── Core/              Router, Request, Response, View, Sessao, Auth, Aplicacao
│   ├── Controllers/       um controller por recurso (Membros, Registros, Ferias...)
│   ├── Models/            regras e validação de cada tipo de dado
│   ├── Storage/           JsonStorage (arquivos .json) e a interface comum
│   ├── Servicos/          Instalador (1ª execução) e MontadorEstado
│   └── Views/
│       ├── app/layout.php     página única (injeta configuração)
│       ├── app/template.html  marcação da tela
│       ├── app/componente.js  lógica da tela (cálculo da escala, ações)
│       └── erros/erro.php     páginas de erro (404, 500...)
├── storage/               dados, sessões e logs (bloqueado para o navegador)
└── bin/redefinir-senha.php  recuperar senha pela linha de comando
```

## Rodando no Laragon

1. A pasta já fica em `C:\laragon\www\escala-de-plantao`.
2. Abra **http://localhost/escala-de-plantao** (ou `http://escala-de-plantao.test`, se o Laragon criou o host virtual). A primeira tela mostra quem está de plantão; o botão **Entrar** leva para `/login`.
3. Entre com a conta da coordenação (`plantao` ou `plantao@admin.com`). Os plantonistas entram com `nome.sobrenome` ou o e-mail; a senha de cada um é gerada pela coordenação em **Equipe › Editar › Nova senha**, e o sistema pede uma senha nova no primeiro acesso.
4. Esqueceu a senha da coordenação? Rode `php bin/redefinir-senha.php plantao@admin.com NovaSenha123` na pasta do projeto.

## Publicando no servidor (checklist de produção)

O servidor de produção é **Windows (IIS)**, como o do UnimedEventos. O IIS ignora os `.htaccess`: quem faz as URLs amigáveis e protege as pastas são os arquivos `web.config` (raiz, `app/`, `bin/`, `config/`, `storage/`, `public/` e `public/fotos/`). Eles precisam do módulo **URL Rewrite** do IIS. No Apache (Laragon) valem os `.htaccess`.

1. **Envie a pasta inteira**, incluindo `storage/dados/` (seus dados) e `public/fotos/`. Não precisa enviar `.git/`, `README.md` nem os arquivos de `storage/sessoes/` e `storage/logs/`.
   - Se subir **sem** dados, o sistema cria só a conta `plantao@admin.com` com uma senha sorteada, gravada em `storage/logs/senha-inicial-admin.txt`. Entre, troque a senha e apague esse arquivo.
2. **Permissão de gravação** para o site (IIS_IUSRS) em `storage/` e `public/fotos/`.
3. **Teste a proteção:** `seusite/escala-de-plantao/storage/dados/usuarios.json` e `seusite/escala-de-plantao/config/config.php` têm que dar 404 ou 403.
4. **HTTPS:** com HTTPS o sistema já marca o cookie como seguro e manda o navegador usar só HTTPS.
5. Servidor atrás de proxy ou Cloudflare? Coloque `'proxy' => array('confiar' => true)` no `config/config.php`.
6. Nos primeiros dias, olhe `storage/logs/erros.log`.
7. **Backup:** copie `storage/dados/` e `public/fotos/` com frequência.

O sistema não acessa nada fora do servidor: React e fontes estão em `public/assets/vendor/`.

## Contas e permissões

| perfil | o que pode |
|---|---|
| **Coordenação (admin)** | tudo: escala, férias, aprovar pedidos, equipe, relatórios |
| **Plantonista** | registros do plantão, passagem, pedir troca ou férias, editar o próprio cadastro |
| **Consulta pública** (sem login) | ver quem está de plantão e a escala; não vê e-mails nem registros |

- Quando a coordenação adiciona alguém na **Equipe**, o sistema mostra uma **senha temporária** para repassar à pessoa.
- Se alguém esquecer a senha: **Equipe › Editar › Nova senha**.
- Se a coordenação esquecer a própria senha: `php bin/redefinir-senha.php email NovaSenha123`.
- Depois de 5 senhas erradas, o IP fica bloqueado por 10 minutos.

As permissões são checadas **no servidor**, nos controllers. Esconder um botão na tela não é o que protege.

## Como dar manutenção

**Nova rota:** acrescente em `config/rotas.php`:

```php
$r->get('/api/plantao-atual', 'EscalaController@atual', array('auth'));
```

e crie o método `atual()` no controller.

**Novo campo num cadastro:** acrescente o campo em `$campos` do model, por exemplo `app/Models/Membro.php`:

```php
'ramal' => 'string:20',
```

Campos que não estão listados ali são descartados ao salvar.

**Novo tipo de dado:**
1. Crie um model que estende `Model`.
2. Crie um controller que estende `RecursoController`.
3. Registre com `$r->recurso('/api/xxx', 'XxxController', array('auth'))`.
4. No front, acrescente a chave em `COLECOES` dentro de `escala-api.js`.

**Nova página na tela:** inclua o nome em `PaginaController::PAGINAS` e no menu (`NAV`) em `app/Views/app/componente.js`.

## Como a tela conversa com o servidor

1. Ao abrir, a tela busca tudo em `GET /api/estado`.
2. Cada alteração é comparada com a última versão do servidor, e só o item alterado é enviado: `POST`, `PUT` ou `DELETE` em `/api/<recurso>/<id>`.
3. A cada 30 segundos, e ao voltar para a aba, a tela traz o que os outros alteraram.
4. Sem internet, as alterações ficam na fila e são reenviadas quando a conexão volta.
5. PUT e DELETE são enviados como POST com o cabeçalho `X-HTTP-Method-Override`, porque alguns servidores antigos bloqueiam esses métodos.

## Observações

- As preferências "Notificações por e-mail", "no navegador" e "Resumo semanal" ficam salvas, mas o servidor ainda não envia e-mails.
- A opção de autenticação em dois fatores foi tirada da tela até ser implementada de verdade.
