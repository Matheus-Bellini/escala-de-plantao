# Escala de Plantão

Portal de escala de plantão da TI: rodízio semanal, férias, trocas, registros do plantão (chamados, ocorrências e anotações), passagem de plantão e relatórios.

- **Backend:** PHP 7.0 a 7.3 (também roda no 8.x), MVC próprio, sem Composer e sem dependências.
- **Dados:** arquivos JSON dentro de `storage/dados/`. Não precisa de banco de dados.
- **Tela:** a mesma interface de antes, agora com login de verdade e URLs amigáveis (`/escala`, `/registros`, `/equipe`...).

## Estrutura

```
escala-de-plantao/
├── .htaccess / web.config desviam tudo para public/ (Apache / IIS)
├── Dockerfile, docker/     imagem para o Dokploy (Nginx + PHP-FPM)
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
├── storage/               dados, anexos dos lançamentos, sessões e logs (bloqueado para o navegador)
└── bin/
    ├── redefinir-senha.php    recuperar senha pela linha de comando
    ├── empacotar-producao.php monta a pasta para o servidor (IIS)
    ├── verificar-producao.php confere se o servidor ficou pronto e seguro
    └── exportar-dados.php / importar-dados.php  levam os dados para o Docker
```

## Rodando no Laragon

1. A pasta já fica em `C:\laragon\www\escala-de-plantao`.
2. Abra **http://localhost/escala-de-plantao** (ou `http://escala-de-plantao.test`, se o Laragon criou o host virtual). A primeira tela mostra quem está de plantão; o botão **Entrar** leva para `/login`.
3. Entre com a conta da coordenação (`plantao` ou `plantao@admin.com`). Os plantonistas entram com `nome.sobrenome` ou o e-mail; a senha de cada um é gerada pela coordenação em **Equipe › Editar › Nova senha**, e o sistema pede uma senha nova no primeiro acesso.
4. Esqueceu a senha da coordenação? Rode `php bin/redefinir-senha.php plantao@admin.com NovaSenha123` na pasta do projeto.

## Subir para a produção

O projeto está pronto para os dois jeitos que a empresa usa. Escolha o que for usado no servidor.

| Jeito | Igual a | Quando usar |
|---|---|---|
| **A. IIS (Windows), copiando uma pasta** | Unimed Eventos | Servidor Windows com IIS e PHP |
| **B. Docker no Dokploy** | Unimed Reajuste | Servidor com Dokploy (Traefik, HTTPS automático) |

Os dados desta aplicação são **arquivos** (não há banco de dados): `storage/dados/` (equipe, contas, escala, registros, férias, lançamentos, checklist), `storage/anexos/` (prints e PDFs dos lançamentos) e as fotos dos membros. Em qualquer jeito, é isso que precisa ser preservado e copiado no backup.

### A. IIS (Windows): modelo do Unimed Eventos

1. **Monte a pasta para o servidor** (Terminal do Laragon, na pasta do projeto):

   ```
   php bin/empacotar-producao.php
   ```

   Cria `..\escala-de-plantao_producao_AAAAMMDD-HHMMSS` com o código, as proteções do IIS/Apache e **os seus dados** (equipe, senhas, escala, lançamentos, anexos e fotos). Não leva `.git`, README, arquivos do Docker, sessões nem logs do seu computador. Nunca apaga nada; se a pasta já existir, para. Para começar zerado: `php bin/empacotar-producao.php --sem-dados`.
2. **Copie essa pasta para o servidor.**
3. **No IIS:**
   - módulo **URL Rewrite** instalado (sem ele os `web.config` dão erro 500.19);
   - PHP 7.0 ou mais novo (FastCGI), com `post_max_size` de 8M ou mais;
   - permissão de **gravação** para o pool do IIS (`IIS_IUSRS` ou `IIS AppPool\<nome>`) **somente** em `storage\` e `public\fotos\`;
   - de preferência, a aplicação apontando para a pasta `public\` (o `web.config` da raiz fica como proteção extra).
4. **No servidor, na pasta copiada**, rode a verificação (não altera nada):

   ```
   php bin/verificar-producao.php https://endereco-do-site/escala-de-plantao/
   ```

   Confere PHP, configuração, permissões das pastas, dados e, pela internet, se o site abre, se `/up` responde e se `storage/`, `config/`, `app/`, `bin/` e `.git` **não** podem ser baixados. Resultado: OK / AVISO / FALHA.
5. Entre com a sua conta, abra um lançamento de teste e confira no celular.

**Backup:** copie as pastas `storage\dados`, `storage\anexos` e `public\fotos` com frequência.

### B. Docker no Dokploy: modelo do Unimed Reajuste

Arquivos usados: `Dockerfile`, `.dockerignore` e a pasta `docker/` (Nginx + PHP-FPM + Supervisor, porta 8080, verificação de saúde em `/health`).

1. No Dokploy, crie uma **Application** com fonte Git (branch `main`) e **Build Type: Dockerfile** (caminho `./Dockerfile`).
2. Em **Environment** (a lista completa, explicada, está no `.env.example`):

   | Variável | Valor | Para quê |
   |---|---|---|
   | `TRUST_PROXY` | `true` | Atrás do Traefik: o bloqueio de senha errada usa o IP real |
   | `APP_DEBUG` | `false` | Erros não mostram detalhes técnicos |
   | `ESCALA_ADMIN_EMAIL` | e-mail da coordenação | Só no primeiro deploy, se o sistema subir sem dados |
   | `ESCALA_ADMIN_SENHA` | segredo | Senha inicial dessa conta (troca obrigatória no 1º acesso). Vazio = senha sorteada em `storage/logs/senha-inicial-admin.txt` |
   | `SUPORTE_TELEFONE` | opcional | Número mostrado na tela pública (padrão: (12) 99708-7243) |

3. Em **Volumes/Mounts**, crie **um volume persistente em `/var/www/html/storage`**. **Obrigatório**: sem ele, equipe, escala, lançamentos e fotos somem a cada deploy. As fotos dos membros também ficam nesse volume (`storage/fotos`).
4. Em **Domains**, informe o domínio **`plantao.unimedvalenovopaulista.com.br`**, use **Container Port 8080** e ligue HTTPS (Let's Encrypt). O sistema detecta sozinho que está na raiz do domínio (sem subpasta).
5. Faça o deploy e confira `https://plantao.unimedvalenovopaulista.com.br/health` (tem que responder `{"ok":true,...}`). Na aba **Logs**, o início mostra avisos se `APP_DEBUG` estiver ligado ou `TRUST_PROXY` desligado.
6. **Levar os dados do Laragon** (equipe, contas, escala, lançamentos):
   - no seu computador: `php bin/exportar-dados.php` (ou `--com-fotos`), que cria `escala-dados-AAAAMMDD-HHMMSS.txt` ao lado do projeto;
   - no Dokploy, abra o **terminal do contêiner** e rode `php bin/importar-dados.php`; cole todo o conteúdo do arquivo (de `INICIO-ESCALA` até `FIM-ESCALA`);
   - recusa se já houver contas (use `--substituir` para trocar; uma cópia dos dados anteriores fica guardada);
   - depois, **apague o arquivo .txt** do seu computador (ele contém as contas);
   - os anexos dos lançamentos não vão por esse caminho; a equipe anexa de novo se precisar.
   Sem importar, o sistema começa só com a conta da coordenação.
7. Use **uma réplica só** (dados e sessões em arquivo).

**Backup:** o volume `/var/www/html/storage` (backup do Dokploy ou da TI).

### Nos dois jeitos

- Monitoramento: `/up` ou `/health` respondem 200 quando o sistema está no ar e as pastas aceitam gravação.
- Erros técnicos vão para `storage/logs/erros.log` (sem senhas nem dados enviados).
- Esqueceu a senha da coordenação? `php bin/redefinir-senha.php plantao@admin.com NovaSenha123`.
- O sistema não acessa nada fora do servidor: React, fontes e ícones estão em `public/assets/vendor/`.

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
