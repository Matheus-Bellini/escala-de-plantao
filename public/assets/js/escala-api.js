/*
 * Ponte entre a tela e o backend PHP.
 *
 *  EscalaAPI.req(metodo, caminho, corpo)  -> chamada à API com sessão e token CSRF
 *  new EscalaAPI.Sync(opcoes)             -> observa o estado da tela e envia ao servidor
 *                                            só o que mudou (criar/alterar/remover por item)
 *
 * A tela continua trabalhando com o estado local (rápido); o Sync compara o
 * estado atual com a última versão conhecida do servidor e gera as chamadas.
 */
(function () {
  'use strict';

  var CFG = window.ESCALA || { base: '', pagina: null, csrf: '' };

  /** Chamada à API. PUT/DELETE vão como POST + cabeçalho (servidores antigos bloqueiam esses métodos). */
  function req(metodo, caminho, corpo) {
    metodo = metodo.toUpperCase();
    var enviar = metodo === 'GET' ? 'GET' : 'POST';
    var cab = { 'Accept': 'application/json', 'X-Requested-With': 'fetch' };
    if (enviar !== 'GET') {
      cab['Content-Type'] = 'application/json';
      cab['X-CSRF-Token'] = CFG.csrf || '';
      if (metodo !== 'POST') cab['X-HTTP-Method-Override'] = metodo;
    }
    return fetch(CFG.base + caminho, {
      method: enviar,
      headers: cab,
      credentials: 'same-origin',
      cache: 'no-store',
      body: corpo === undefined ? undefined : JSON.stringify(corpo)
    }).then(function (r) {
      return r.text().then(function (texto) {
        var dados = null;
        try { dados = texto ? JSON.parse(texto) : null; } catch (e) { dados = null; }
        if (dados && dados.csrf) CFG.csrf = dados.csrf;
        if (!r.ok) {
          var erro = new Error((dados && dados.erro) || ('O servidor respondeu com erro ' + r.status + '.'));
          erro.status = r.status;
          erro.dados = dados;
          throw erro;
        }
        return dados;
      });
    });
  }

  function url(pagina) {
    return CFG.base + '/' + (pagina || '');
  }

  // ---- sincronização ----

  // chave no estado da tela -> recurso da API
  var COLECOES = { members: 'membros', records: 'registros', vacations: 'ferias', handovers: 'passagens', requests: 'solicitacoes', notifs: 'notificacoes' };
  var VALORES = { rotations: ['/api/escala/rodizio', 'rodizio'], overrides: ['/api/escala/trocas', 'trocas'], checklistItens: ['/api/config/checklist', 'itens'] };
  var PERFIL = ['me', 'prefs', 'twofa', 'checklist', 'checklistMeu', 'checkedIn', 'checkInAt', 'handoverText', 'handoverSentAt'];
  var CHAVES = Object.keys(COLECOES).concat(Object.keys(VALORES), PERFIL);

  function igual(a, b) { return a === b || JSON.stringify(a) === JSON.stringify(b); }
  function separar(estado) { var o = {}; CHAVES.forEach(function (k) { o[k] = estado[k]; }); return o; }
  function caminhoItem(chave, id) { return '/api/' + COLECOES[chave] + '/' + encodeURIComponent(String(id)); }
  function esperar(ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); }

  /**
   * opcoes: {
   *   estado(): estado atual da tela,
   *   ehAdmin(): bool,
   *   aoTrocarId(chave, idAntigo, idNovo): o servidor deu outro código a um item novo,
   *   aoCriar(chave, resposta): resposta de um POST (ex.: senha temporária de membro novo),
   *   aoFalhar(erro): erro do servidor (permissão, validação, sessão expirada),
   *   aoFicarSemRede(), aoVoltarRede()
   * }
   */
  function Sync(opcoes) {
    this.o = opcoes;
    this.base = null;
    this.fila = [];
    this.rodando = false;
    this.timer = null;
    this.ultimaMudanca = 0;
    this.semRede = false;
  }

  /** Marca o estado como "igual ao do servidor" e liga a sincronização. */
  Sync.prototype.iniciar = function (estadoServidor) {
    this.base = separar(estadoServidor);
    this.fila = [];
    clearTimeout(this.timer);
    this.timer = null;
  };

  Sync.prototype.parar = function () {
    this.base = null;
    this.fila = [];
    clearTimeout(this.timer);
    this.timer = null;
  };

  Sync.prototype.ativo = function () { return !!this.base; };

  /** Chamar depois de cada atualização da tela. Agenda o envio (400 ms sem mudanças). */
  Sync.prototype.observar = function (estado) {
    if (!this.base) return;
    var mudou = false;
    for (var i = 0; i < CHAVES.length; i++) {
      if (estado[CHAVES[i]] !== this.base[CHAVES[i]]) { mudou = true; break; }
    }
    if (!mudou) return;
    this.ultimaMudanca = Date.now();
    var self = this;
    clearTimeout(this.timer);
    this.timer = setTimeout(function () { self.enviar(); }, 400);
  };

  /** Nada pendente e ninguém mexendo há alguns segundos: seguro trazer dados do servidor. */
  Sync.prototype.ocioso = function (ms) {
    return !this.rodando && !this.fila.length && !this.timer && Date.now() - this.ultimaMudanca > (ms || 5000);
  };

  Sync.prototype.enviar = function () {
    this.timer = null;
    if (!this.base) return;
    var s = this.o.estado(), b = this.base, ops = [], self = this;

    Object.keys(COLECOES).forEach(function (k) { ops = ops.concat(self.diferencas(k, b[k], s[k])); });
    Object.keys(VALORES).forEach(function (k) {
      if (!igual(b[k], s[k])) {
        var corpo = {}; corpo[VALORES[k][1]] = s[k];
        ops.push({ m: 'PUT', p: VALORES[k][0], b: corpo });
      }
    });
    var perfil = {}, temPerfil = false, admin = this.o.ehAdmin();
    PERFIL.forEach(function (k) {
      if (k === 'me' && !admin) return; // para o plantonista, 'me' é o contato da coordenação (só leitura)
      if (!igual(b[k], s[k])) { perfil[k] = s[k]; temPerfil = true; }
    });
    if (temPerfil) ops.push({ m: 'PUT', p: '/api/perfil', b: perfil });

    this.base = separar(s);
    if (ops.length) {
      this.fila = this.fila.concat(ops);
      this.processar();
    }
  };

  /** Compara duas listas pelo id: o que sumiu é DELETE, o que surgiu é POST, o que mudou é PUT. */
  Sync.prototype.diferencas = function (chave, antes, depois) {
    antes = antes || []; depois = depois || [];
    var A = {}, B = {}, apagar = [], criar = [], alterar = [];
    antes.forEach(function (x) { A[String(x.id)] = x; });
    depois.forEach(function (x) { B[String(x.id)] = x; });
    Object.keys(A).forEach(function (id) {
      if (!(id in B)) apagar.push({ m: 'DELETE', p: caminhoItem(chave, id) });
    });
    depois.forEach(function (x) {
      var id = String(x.id);
      if (!(id in A)) criar.push({ m: 'POST', p: '/api/' + COLECOES[chave], b: x, chave: chave, idLocal: x.id });
      else if (A[id] !== x && !igual(A[id], x)) {
        // manda só os campos que mudaram: duas pessoas editando campos diferentes
        // do mesmo item não apagam a alteração uma da outra
        var parcial = { id: x.id };
        Object.keys(x).forEach(function (k) { if (!igual(A[id][k], x[k])) parcial[k] = x[k]; });
        alterar.push({ m: 'PUT', p: caminhoItem(chave, id), b: parcial });
      }
    });
    return apagar.concat(criar, alterar);
  };

  Sync.prototype.processar = function () {
    if (this.rodando) return;
    this.rodando = true;
    var self = this;
    var passo = function () {
      if (!self.fila.length) { self.rodando = false; return; }
      var op = self.fila[0];
      req(op.m, op.p, op.b).then(function (r) {
        self.fila.shift();
        if (self.semRede) { self.semRede = false; if (self.o.aoVoltarRede) self.o.aoVoltarRede(); }
        if (op.m === 'POST' && op.chave && r && r.item) {
          if (String(r.item.id) !== String(op.idLocal)) self.trocarId(op.chave, op.idLocal, r.item.id);
          if (self.o.aoCriar) self.o.aoCriar(op.chave, r);
        }
        passo();
      }, function (erro) {
        if (!erro.status) { // sem conexão: tenta de novo em 5 s, sem perder nada
          if (!self.semRede) { self.semRede = true; if (self.o.aoFicarSemRede) self.o.aoFicarSemRede(); }
          esperar(5000).then(passo);
          return;
        }
        self.fila = [];
        self.rodando = false;
        self.o.aoFalhar(erro);
      });
    };
    passo();
  };

  /** O servidor deu outro código ao item (ex.: CH-0010 já existia): atualiza fila, base e tela. */
  Sync.prototype.trocarId = function (chave, antigo, novo) {
    var pa = caminhoItem(chave, antigo), pn = caminhoItem(chave, novo);
    this.fila.forEach(function (op) {
      if (op.p === pa) op.p = pn;
      if (op.b && op.b.id === antigo) op.b = Object.assign({}, op.b, { id: novo });
    });
    if (this.base && this.base[chave]) {
      this.base[chave] = this.base[chave].map(function (x) { return x.id === antigo ? Object.assign({}, x, { id: novo }) : x; });
    }
    this.o.aoTrocarId(chave, antigo, novo);
  };

  window.EscalaAPI = { config: CFG, req: req, url: url, Sync: Sync, chaves: CHAVES };
})();
