const REF = new Date(2026, 0, 5);
const DAY = 864e5;
const WD = ['SEG','TER','QUA','QUI','SEX','SÁB','DOM'];
const WDS = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
const MON = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
const p2 = n => String(n).padStart(2, '0');
const mid = d => new Date(d.getFullYear(), d.getMonth(), d.getDate());
const dayAbs = d => Math.round((mid(d) - REF) / DAY);
const fromAbs = n => { const d = new Date(REF); d.setDate(d.getDate() + n); return d; };
const tone = h => ({ c: `oklch(var(--tl) 0.12 ${h})`, bg: `oklch(0.74 0.13 ${h} / 0.13)`, bd: `oklch(0.74 0.13 ${h} / 0.3)` });
const fotoUrl = f => f ? ((window.ESCALA && window.ESCALA.base) || '') + '/' + f : '';
const enrich = m => ({ ...m, foto: fotoUrl(m.foto), color: `oklch(0.84 0.1 ${m.hue})`, color2: `oklch(0.66 0.15 ${m.hue + 35})`, soft: `oklch(0.74 0.13 ${m.hue} / 0.12)`, first: m.name.split(' ')[0] });
const initials = n => { const p = n.trim().split(/\s+/).filter(Boolean); if (!p.length) return '?'; return (p.length > 1 ? p[0][0] + p[p.length - 1][0] : p[0].slice(0, 2)).toUpperCase(); };
const ease = t => 1 - Math.pow(1 - t, 3);
const fmtDur = ms => { const s = Math.max(0, Math.floor(ms / 1000)), d = Math.floor(s / 86400); return (d ? d + 'd ' : '') + `${p2(Math.floor(s % 86400 / 3600))}:${p2(Math.floor(s % 3600 / 60))}:${p2(s % 60)}`; };
const ANCHOR = 46;
const ROT0 = { from: -99999, anchor: ANCHOR, order: [] }; // rodízio vazio até os dados chegarem do servidor
const md = (x, n) => ((x % n) + n) % n;
const DUTY_PHONE = (window.ESCALA && window.ESCALA.suporte) || '';
const WDF = ['SEX','SÁB','DOM','SEG','TER','QUA','QUI','SEX'];
const dm = d => `${p2(d.getDate())}/${p2(d.getMonth() + 1)}`;
const isoOf = n => { const d = fromAbs(n); return `${d.getFullYear()}-${p2(d.getMonth() + 1)}-${p2(d.getDate())}`; };
const absOf = s => { const [y, m, d] = s.split('-').map(Number); return dayAbs(new Date(y, m - 1, d)); };
const isoWeek = w => { const t = fromAbs(w * 7 + 7); return Math.ceil(((t - new Date(t.getFullYear(), 0, 1)) / DAY + 1) / 7); };
const toLocalDT = d => `${d.getFullYear()}-${p2(d.getMonth() + 1)}-${p2(d.getDate())}T${p2(d.getHours())}:${p2(d.getMinutes())}`;
const agoMin = t => { if (!t || t === 'agora') return 0; if (t === 'ontem') return 26 * 60; const m = t.match(/(\d+)\s*(min|h)/); return m ? (+m[1]) * (m[2] === 'h' ? 60 : 1) : 0; };
const fmtAt = (at, now) => { if (!at) return ''; const [d, t] = at.split('T'); const [y, mo, da] = d.split('-').map(Number); const diff = Math.round((new Date(now.getFullYear(), now.getMonth(), now.getDate()) - new Date(y, mo - 1, da)) / 864e5); const day = diff === 0 ? 'Hoje' : diff === 1 ? 'Ontem' : `${p2(da)}/${p2(mo)}${y !== now.getFullYear() ? '/' + y : ''}`; return `${day}, ${t}`; };
const MESES = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
const SHIFT = {
  Diurno: { icon: 'light_mode', time: '08:00 – 20:00', hue: 75 },
  Noturno: { icon: 'dark_mode', time: '20:00 – 08:00', hue: 265 },
  Sobreaviso: { icon: 'phone_in_talk', time: '24 horas', hue: 175 },
};
const TYPE = { 'Chamado': { icon: 'confirmation_number', hue: 265 }, 'Ocorrência': { icon: 'warning', hue: 60 }, 'Anotação': { icon: 'edit_note', hue: 175 } };
const PRIO = { 'Crítica': 22, 'Alta': 55, 'Média': 265, 'Baixa': 210 };
const STATUS = { 'Aberto': 265, 'Em andamento': 70, 'Resolvido': 160, 'Monitorando': 300, 'Registrado': 220 };
const MSTATUS = { 'Em plantão': 160, 'Sobreaviso': 175, 'Próximo plantão': 265, 'Disponível': 230, 'Férias': 55 };
const CH_OPEN = [18, 22, 15, 27, 31, 24, 19, 26, 34, 29, 23, 30, 37, 32];
const CH_RES = [15, 20, 14, 24, 29, 23, 18, 24, 30, 28, 22, 27, 33, 25];
const PERIODS = [['7d', 'Últimos 7 dias'], ['30d', 'Últimos 30 dias'], ['mes', 'Este mês'], ['tri', 'Trimestre']];
const HOLI_CACHE = {};
const feriadosDoAno = y => {
  if (HOLI_CACHE[y]) return HOLI_CACHE[y];
  const f = {}, add = (m, d, n) => { f[`${y}-${p2(m)}-${p2(d)}`] = n; };
  add(1, 1, 'Confraternização'); add(4, 21, 'Tiradentes'); add(5, 1, 'Dia do Trabalho'); add(9, 7, 'Independência'); add(10, 12, 'N. Sra. Aparecida');
  add(11, 2, 'Finados'); add(11, 15, 'Proclamação da República'); if (y >= 2024) add(11, 20, 'Consciência Negra'); add(12, 25, 'Natal');
  const a = y % 19, b = Math.floor(y / 100), c = y % 100, d = Math.floor(b / 4), e = b % 4, g = Math.floor((8 * b + 13) / 25), h = (19 * a + b - d - g + 15) % 30;
  const i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7, mm = Math.floor((a + 11 * h + 22 * l) / 451);
  const pascoa = new Date(y, Math.floor((h + l - 7 * mm + 114) / 31) - 1, ((h + l - 7 * mm + 114) % 31) + 1);
  const rel = (n, nome) => { const x = new Date(pascoa); x.setDate(x.getDate() + n); add(x.getMonth() + 1, x.getDate(), nome); };
  rel(-48, 'Carnaval'); rel(-47, 'Carnaval'); rel(-2, 'Sexta-feira Santa'); rel(60, 'Corpus Christi');
  return (HOLI_CACHE[y] = f);
};
const weekOfT = t => Math.floor(((t - REF) / DAY - 4 - 17.5 / 24) / 7);
const wsT = w => { const d = fromAbs(w * 7 + 4); d.setHours(17, 30, 0, 0); return d.getTime(); };
const telHref = p => 'tel:+55' + String(p || '').replace(/\D/g, '');
const waHref = p => 'https://wa.me/55' + String(p || '').replace(/\D/g, '');
const openLink = (u, blank) => { const a = document.createElement('a'); a.href = u; if (blank) { a.target = '_blank'; a.rel = 'noopener'; } document.body.appendChild(a); a.click(); a.remove(); };
const fmtAgo = t => { const m = Math.round((Date.now() - t) / 60000); return m < 1 ? 'agora' : m < 60 ? `há ${m} min` : m < 1440 ? `há ${Math.floor(m / 60)} h` : `há ${Math.floor(m / 1440)} d`; };
const fmtMin = ms => { const m = Math.round(ms / 60000); return m >= 60 ? `${Math.floor(m / 60)}h ${p2(m % 60)}min` : `${m} min`; };

class Component extends DCLogic {
  state = {
    loggedIn: null, login: { email: '', pwd: '', show: false, remember: true, loading: false, error: '' },
    theme: null, role: null, plantId: null, checkedIn: false, checkInAt: null, checklist: {}, handoverText: '', handoverSentAt: null,
    page: null, w: typeof window !== 'undefined' ? window.innerWidth : 1400, now: Date.now(), animT: 0,
    menuOpen: false, notifOpen: false, collapsed: false, gsQ: '', gsFocus: false, gsIdx: 0, reqFilter: 'pending', stMenu: null, stUp: false, monthOffset: 0, selWeek: null,
    rotations: [ROT0], applyMode: 'one', overrides: {}, dropW: null, vacations: [], vacForm: { open: false, memberId: '1', start: '', end: '' },
    members: [], records: [], handovers: [], requests: [], notifs: [], confirm: null, recWeek: 'all', comments: {}, reqModal: { open: false }, recTab: 'Todos', recQuery: '', openRec: null,
    recModal: { open: false, type: 'Chamado', title: '', prio: 'Média', desc: '' },
    memModal: { open: false, id: null, name: '', role: '', email: '', phone: '', level: 'N2', hue: 158 },
    repPeriod: '7d', repMember: 'all', teamQuery: '',
    me: { name: '', email: '', phone: '', role: '', dept: '', ramal: '' },
    prefs: { email: true, push: true, friday: true, remind: true, weekly: false }, twofa: false, toast: '',
    booting: true, landing: false, usuario: null, userMenu: false, checklistItens: [], ckNovo: '', checklistMeu: [], ckMeuNovo: '', entries: [], lf: null, lfW: null, lfPessoa: '', lfEnviando: false, pwdModal: { open: false },
  };
  componentDidMount() {
    this.onResize = () => this.setState({ w: window.innerWidth });
    window.addEventListener('resize', this.onResize);
    this.timer = setInterval(() => this.setState({ now: Date.now() }), 1000);
    this.startAnim();
    try { if (localStorage.getItem('ep-side-collapsed') === '1') this.setState({ collapsed: true }); } catch (e) {}
    this.iniciarBackend();
    this.onKeyG = e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); this.gsEl && this.gsEl.focus(); } if (e.key === 'Escape' && this.state.userMenu) this.setState({ userMenu: false }); if (e.key === 'Escape' && this.state.confirm) this.setState({ confirm: null }); };
    window.addEventListener('keydown', this.onKeyG);
  }
  componentDidUpdate() {
    this.aposAtualizar();
  }
  gsRef = el => { this.gsEl = el; };
  componentWillUnmount() { window.removeEventListener('keydown', this.onKeyG); window.removeEventListener('resize', this.onResize); clearInterval(this.timer); cancelAnimationFrame(this.raf); clearTimeout(this.tt); clearInterval(this.poll); window.removeEventListener('popstate', this.onPop); window.removeEventListener('beforeunload', this.onSair); document.removeEventListener('visibilitychange', this.onVis); }
  motion() { return this.props.motion ?? true; }
  startAnim() {
    cancelAnimationFrame(this.raf);
    if (!this.motion()) { this.setState({ animT: 1 }); return; }
    const t0 = performance.now();
    const step = t => { const p = Math.min(1, (t - t0) / 1100); this.setState({ animT: p }); if (p < 1) this.raf = requestAnimationFrame(step); };
    this.setState({ animT: 0 }); this.raf = requestAnimationFrame(step);
  }
  go(p) { if (this.paginaDaUrl() !== p) history.pushState(null, '', window.EscalaAPI.url(p)); this.setState({ page: p, menuOpen: false, notifOpen: false, userMenu: false }); this.startAnim(); window.scrollTo({ top: 0 }); }
  showToast(msg) { clearTimeout(this.tt); this.setState({ toast: msg }); this.tt = setTimeout(() => this.setState({ toast: '' }), 2600); }

  // ===================== Backend (PHP) =====================
  // Os dados vêm de /api/estado. Cada mudança feita na tela é enviada pelo
  // EscalaAPI.Sync (public/assets/js/escala-api.js) item a item.

  iniciarBackend() {
    const API = window.EscalaAPI;
    this._destino = this.paginaDaUrl(); // página pedida na URL, para abrir depois do login
    try { const t = localStorage.getItem('ep-theme'); if (t === 'dark' || t === 'light') { this._tema = t; this.setState({ theme: t }); } } catch (e) {}
    this.sync = new API.Sync({
      estado: () => this.state,
      ehAdmin: () => this.state.role === 'admin',
      aoTrocarId: (chave, antigo, novo) => this.semDemora(() => this.setState(s => ({ [chave]: s[chave].map(x => x.id === antigo ? { ...x, id: novo } : x), openRec: s.openRec === antigo ? novo : s.openRec }))),
      aoCriar: (chave, r) => { if (chave === 'members' && r.senhaTemporaria) this.mostrarSenha(r.item.name, r.item.login || String(r.item.email || '').split('@')[0], r.senhaTemporaria); },
      aoFalhar: e => this.aoFalharSync(e),
      aoFicarSemRede: () => this.showToast('Sem conexão com o servidor. Tentando de novo…'),
      aoVoltarRede: () => this.showToast('Conexão restabelecida. Alterações salvas.'),
    });
    this.onPop = () => { const pg = this.paginaDaUrl(); this.setState({ page: pg, landing: pg !== 'login', menuOpen: false, notifOpen: false }); };
    window.addEventListener('popstate', this.onPop);
    this.onSair = e => { if (this.sync && (this.sync.timer || this.sync.fila.length)) { if (this.sync.timer) this.sync.enviar(); e.preventDefault(); e.returnValue = ''; } };
    window.addEventListener('beforeunload', this.onSair);
    this.onVis = () => { if (!document.hidden) this.atualizarDoServidor(); };
    document.addEventListener('visibilitychange', this.onVis);
    this.poll = setInterval(() => this.atualizarDoServidor(), 30000);
    // fecha o menu da conta ao clicar fora dele
    this.onDocDown = e => { if (this.state.userMenu && !(e.target.closest && e.target.closest('[data-usermenu]'))) this.setState({ userMenu: false }); };
    document.addEventListener('mousedown', this.onDocDown);

    API.req('GET', '/api/estado').then(r => this.entrarCom(r)).catch(e => {
      const pg = this.paginaDaUrl();
      if (e.status === 401 && pg === 'consulta') { this.carregarPublico(); return; }
      // Sem login: a primeira tela é quem está de plantão (/); o login fica em /login
      const landing = pg !== 'login';
      if (e.status !== 401) { this.setState({ booting: false, loggedIn: false, landing }); this.showToast(e.message || 'Não foi possível conectar ao servidor'); return; }
      API.req('GET', '/api/publico')
        .then(p => this.aplicarEstado(p, { booting: false, loggedIn: false, landing }, false))
        .catch(() => this.setState({ booting: false, loggedIn: false, landing }));
    });
  }

  aposAtualizar() {
    if (this.sync) this.sync.observar(this.state);
    if (this.state.theme && this.state.theme !== this._tema) { this._tema = this.state.theme; try { localStorage.setItem('ep-theme', this._tema); } catch (e) {} }
    this.sincronizarUrl();
  }

  /** Página da URL atual: /escala-de-plantao/registros -> 'registros' */
  paginaDaUrl() {
    const base = window.EscalaAPI.config.base || '';
    let p = location.pathname;
    if (base && p.indexOf(base) === 0) p = p.slice(base.length);
    p = p.replace(/^\/+|\/+$/g, '');
    if (p.indexOf('public/') === 0) p = p.slice(7);
    return p.split('/')[0] || null;
  }

  /** Mantém a URL igual à página mostrada (sem criar entrada nova no histórico). */
  sincronizarUrl() {
    const S = this.state;
    if (S.booting) return;
    const alvo = S.loggedIn ? this._pagina : (S.landing ? '' : 'login');
    if (alvo == null) return;
    if ((this.paginaDaUrl() || '') !== alvo) history.replaceState(null, '', window.EscalaAPI.url(alvo));
  }

  /** Aplica a resposta do servidor na tela sem disparar envio de volta. */
  aplicarEstado(r, extra, sincronizar) {
    const dados = { ...(r.dados || {}), ...(r.perfil || {}) };
    ['overrides', 'checklist', 'prefs', 'me'].forEach(k => { if (k in dados && (dados[k] == null || Array.isArray(dados[k]))) dados[k] = {}; });
    if (sincronizar) this.sync.iniciar({ ...this.state, ...dados });
    else this.sync.parar();
    this.semDemora(() => this.setState({ ...dados, ...(extra || {}) }));
  }

  /** Executa o setState na hora (evita misturar com cliques que chegam no meio). */
  semDemora(fn) {
    const RD = window.ReactDOM;
    if (RD && RD.flushSync) RD.flushSync(fn); else fn();
  }

  entrarCom(r) {
    const u = r.usuario, role = u.perfil;
    const urlPg = this._destino && this._destino !== 'login' ? this._destino : this.paginaDaUrl();
    this._destino = null;
    const page = urlPg && urlPg !== 'login' ? urlPg : (role === 'admin' ? 'dashboard' : 'inicio');
    this.aplicarEstado(r, { loggedIn: true, booting: false, role, plantId: u.membroId, usuario: u, page }, true);
    if (u.deveTrocarSenha) this.abrirSenha(true);
    this.startAnim();
  }

  carregarPublico(silencioso, pagina) {
    return window.EscalaAPI.req('GET', '/api/publico').then(r => {
      const extra = silencioso ? {} : { loggedIn: true, booting: false, role: 'colaborador', page: pagina || 'consulta', usuario: null };
      this.aplicarEstado(r, extra, false);
      if (!silencioso) this.startAnim();
    }).catch(e => { if (!silencioso) { this.setState({ booting: false, loggedIn: false }); this.showToast(e.message); } });
  }

  /** A cada 30 s (e ao voltar para a aba) traz o que os outros alteraram. */
  atualizarDoServidor() {
    const S = this.state;
    if (document.hidden || S.booting) return;
    if (!S.loggedIn) { this.carregarPublico(true); return; } // tela inicial pública sempre atualizada
    if (S.role === 'colaborador') { this.carregarPublico(true); return; }
    if (!this.sync.ativo() || !this.sync.ocioso()) return;
    const marca = this.sync.ultimaMudanca;
    window.EscalaAPI.req('GET', '/api/estado').then(r => {
      if (!this.sync.ativo() || !this.sync.ocioso() || this.sync.ultimaMudanca !== marca) return; // usuário mexeu enquanto buscava
      this.aplicarEstado(r, { usuario: r.usuario }, true);
    }).catch(e => { if (e.status === 401) this.sessaoExpirada(); });
  }

  recarregar() {
    return window.EscalaAPI.req('GET', '/api/estado').then(r => this.aplicarEstado(r, { usuario: r.usuario }, true)).catch(e => { if (e.status === 401) this.sessaoExpirada(); });
  }

  aoFalharSync(e) {
    if (e.status === 401) { this.sessaoExpirada(); return; }
    this.showToast(e.message || 'Não foi possível salvar. Os dados foram recarregados.');
    this.recarregar();
  }

  sessaoExpirada() {
    this.sync.parar();
    this.setState({ loggedIn: false, booting: false, landing: false, menuOpen: false, notifOpen: false });
    this.showToast('Sua sessão expirou. Entre novamente.');
  }

  /** Espera as alterações pendentes chegarem ao servidor (no máximo 8 s). */
  aguardarSync() {
    if (!this.sync) return Promise.resolve();
    if (this.sync.timer) { clearTimeout(this.sync.timer); this.sync.enviar(); }
    return new Promise(ok => {
      const t0 = Date.now();
      const ver = () => ((!this.sync.rodando && !this.sync.fila.length) || Date.now() - t0 > 8000) ? ok() : setTimeout(ver, 100);
      ver();
    });
  }

  sair() {
    this.aguardarSync()
      .then(() => window.EscalaAPI.req('POST', '/api/sair').catch(() => {}))
      .then(() => { this.sync.parar(); window.location.href = window.EscalaAPI.url(''); });
  }

  abrirSenha(obrigatoria) {
    this.setState({ pwdModal: { open: true, forced: !!obrigatoria, atual: '', nova: '', conf: '', loading: false, error: '' } });
  }

  /** Mostra a senha temporária gerada pelo servidor (aparece uma vez só). */
  mostrarSenha(nome, usuario, senha) {
    this.confirmYes = null;
    this.setState({ confirm: {
      title: `Senha temporária de ${String(nome || '').split(' ')[0]}`,
      text: `Usuário: ${usuario}  ·  Senha: ${senha}  —  Passe para a pessoa (ela também pode entrar com o e-mail). No primeiro acesso ela cria uma senha própria. Esta senha não aparece de novo.`,
      yesLabel: 'Entendi', icon: 'key', iconBg: 'oklch(0.7 0.14 158 / 0.14)', iconC: 'oklch(var(--tl) 0.13 158)',
      btnBg: 'linear-gradient(135deg, oklch(0.6 0.15 158), oklch(0.52 0.12 172))',
    } });
  }

  /** Recorta a foto no centro e reduz para 320x320 no próprio navegador, antes de enviar. */
  lerFoto(arquivo) {
    return new Promise((ok, erro) => {
      if (!arquivo || !/^image\//.test(arquivo.type)) { erro(new Error('Escolha um arquivo de imagem (JPG ou PNG).')); return; }
      const url = URL.createObjectURL(arquivo), img = new Image();
      img.onload = () => {
        const lado = Math.min(img.naturalWidth, img.naturalHeight), c = document.createElement('canvas');
        c.width = c.height = 320;
        c.getContext('2d').drawImage(img, (img.naturalWidth - lado) / 2, (img.naturalHeight - lado) / 2, lado, lado, 0, 0, 320, 320);
        URL.revokeObjectURL(url);
        ok(c.toDataURL('image/jpeg', 0.86));
      };
      img.onerror = () => { URL.revokeObjectURL(url); erro(new Error('Não foi possível abrir essa imagem. Tente uma foto JPG ou PNG.')); };
      img.src = url;
    });
  }

  enviarFoto(membroId, evento) {
    const arquivo = evento && evento.target && evento.target.files ? evento.target.files[0] : null;
    if (evento && evento.target) evento.target.value = '';
    if (!arquivo || membroId == null) return;
    this.setState({ fotoEnviando: true });
    this.aguardarSync()
      .then(() => this.lerFoto(arquivo))
      .then(img => window.EscalaAPI.req('POST', `/api/membros/${encodeURIComponent(membroId)}/foto`, { imagem: img }))
      .then(() => this.recarregar())
      .then(() => this.showToast('Foto atualizada'))
      .catch(e => this.showToast(e.message))
      .then(() => this.setState({ fotoEnviando: false }));
  }

  removerFoto(membroId) {
    this.aguardarSync()
      .then(() => window.EscalaAPI.req('DELETE', `/api/membros/${encodeURIComponent(membroId)}/foto`))
      .then(() => this.recarregar())
      .then(() => this.showToast('Foto removida'))
      .catch(e => this.showToast(e.message));
  }

  // ---- Lançamentos individuais (gravados direto na API; anexos vão um a um) ----

  /** Lê um arquivo como data URL; prints grandes viram JPG menor para caber em 5 MB. */
  lerAnexo(arquivo) {
    const LIM = 5 * 1024 * 1024;
    const ehImagem = /^image\/(png|jpeg|gif|webp)$/.test(arquivo.type);
    if (!ehImagem && arquivo.type !== 'application/pdf') return Promise.reject(new Error(`“${arquivo.name}”: envie imagem (PNG, JPG, GIF, WEBP) ou PDF.`));
    const comoDataUrl = blob => new Promise((ok, erro) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = () => erro(new Error(`Não foi possível ler “${arquivo.name}”.`)); r.readAsDataURL(blob); });
    if (arquivo.size <= LIM) return comoDataUrl(arquivo);
    if (!ehImagem || arquivo.type === 'image/gif') return Promise.reject(new Error(`“${arquivo.name}” passa de 5 MB.`));
    return new Promise((ok, erro) => {
      const url = URL.createObjectURL(arquivo), img = new Image();
      img.onload = () => {
        const esc = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
        const c = document.createElement('canvas'); c.width = Math.round(img.naturalWidth * esc); c.height = Math.round(img.naturalHeight * esc);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
        ok(c.toDataURL('image/jpeg', 0.85));
      };
      img.onerror = () => { URL.revokeObjectURL(url); erro(new Error(`Não foi possível abrir “${arquivo.name}”.`)); };
      img.src = url;
    });
  }

  enviarAnexos(lancId, arquivos) {
    return arquivos.reduce((p, arq) => p
      .then(() => this.lerAnexo(arq))
      .then(dados => window.EscalaAPI.req('POST', `/api/lancamentos/${encodeURIComponent(lancId)}/anexos`, { nome: arq.name, arquivo: dados })), Promise.resolve());
  }

  salvarLanc() {
    const F = this.state.lf || {};
    const ehAdmin = this.state.role === 'admin';
    if (ehAdmin && !F.membroId) { this.showToast('Escolha de quem é o lançamento'); return; }
    if (!F.data) { this.showToast('Informe a data'); return; }
    if (!(F.desc || '').trim()) { this.showToast('Descreva o que foi feito'); return; }
    if (this.state.lfEnviando) return;
    const corpo = { data: F.data, inicio: F.inicio || '', fim: F.fim || '', desc: F.desc.trim() };
    if (ehAdmin) corpo.membroId = Number(F.membroId);
    const pendentes = (F.arquivos || []).slice();
    this.setState({ lfEnviando: true });
    this.aguardarSync()
      .then(() => F.editId != null
        ? window.EscalaAPI.req('PUT', `/api/lancamentos/${encodeURIComponent(F.editId)}`, corpo)
        : window.EscalaAPI.req('POST', '/api/lancamentos', corpo))
      .then(r => this.enviarAnexos(r.item.id, pendentes))
      .then(() => this.recarregar())
      .then(() => {
        this.showToast(F.editId != null ? 'Lançamento atualizado' : 'Lançamento salvo');
        this.setState(s => ({ lf: { data: F.data, inicio: '', fim: '', desc: '', arquivos: [], editId: null, membroId: s.lf && s.lf.membroId } }));
      })
      .catch(e => { this.showToast(e.message); this.recarregar(); })
      .then(() => this.setState({ lfEnviando: false }));
  }

  anexarLanc(lancId, evento) {
    const arquivos = evento && evento.target && evento.target.files ? Array.from(evento.target.files) : [];
    if (evento && evento.target) evento.target.value = '';
    if (!arquivos.length) return;
    this.setState({ lfEnviando: true });
    this.enviarAnexos(lancId, arquivos)
      .then(() => this.showToast(arquivos.length > 1 ? 'Anexos enviados' : 'Anexo enviado'))
      .catch(e => this.showToast(e.message))
      .then(() => this.recarregar())
      .then(() => this.setState({ lfEnviando: false }));
  }

  removerAnexoLanc(lancId, anexoId) {
    window.EscalaAPI.req('DELETE', `/api/lancamentos/${encodeURIComponent(lancId)}/anexos/${encodeURIComponent(anexoId)}`)
      .then(() => this.recarregar())
      .then(() => this.showToast('Anexo removido'))
      .catch(e => this.showToast(e.message));
  }

  removerLanc(lancId) {
    window.EscalaAPI.req('DELETE', `/api/lancamentos/${encodeURIComponent(lancId)}`)
      .then(() => this.recarregar())
      .then(() => {
        this.showToast('Lançamento removido');
        if (this.state.lf && this.state.lf.editId === lancId) this.setState(s => ({ lf: { ...s.lf, editId: null, desc: '', inicio: '', fim: '', arquivos: [] } }));
      })
      .catch(e => this.showToast(e.message));
  }
  tilt = e => {
    const el = e.currentTarget, r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
    el.style.setProperty('--mx', (x * 100) + '%'); el.style.setProperty('--my', (y * 100) + '%');
    if (!this.motion() || this.state.w < 900) return;
    el.style.transform = `perspective(1100px) rotateX(${(0.5 - y) * 5}deg) rotateY(${(x - 0.5) * 7}deg) translateY(-3px)`;
  };
  untilt = e => { e.currentTarget.style.transform = ''; };

  renderVals() {
    const S = this.state;
    const theme = S.theme ?? this.props.theme ?? 'dark';
    if (typeof document !== 'undefined' && document.documentElement.dataset.theme !== theme) document.documentElement.dataset.theme = theme;
    const page0 = S.page ?? this.props.startPage ?? 'dashboard';
    const isMobile = S.w < 900, isDesktop = S.w >= 1180;
    const ae = ease(S.animT);
    const members = S.members.map(enrich);
    const byName = Object.fromEntries(members.map(m => [m.name, m]));
    const ph = enrich({ id: 0, name: 'Sem escala', ini: '—', role: 'Nenhum colaborador disponível', level: '-', hue: 250, phone: '—', email: '' });
    const segs = S.rotations.slice().sort((a, b) => a.from - b.from);
    const segFor = x => { let g = segs[0]; for (const s of segs) if (s.from <= x) g = s; return g; };
    const ordOf = g => g.order.filter(id => members.some(m => m.id === id)).map(id => members.find(m => m.id === id));
    const vacWeek = (id, w) => S.vacations.some(v => v.memberId === id && v.start <= w * 7 + 10 && v.end >= w * 7 + 4);
    const vacDay = (id, a) => S.vacations.some(v => v.memberId === id && a >= v.start && a <= v.end);
    const memo = {};
    const mk = (m, orig, reason) => ({ m, isSub: !!orig, orig, manual: reason === 'manual', subIcon: reason === 'manual' ? 'edit_calendar' : 'beach_access', subText: !orig ? '' : reason === 'manual' ? 'Alterado pela coordenação' : `Cobrindo as férias de ${orig.name}`, subShort: !orig ? '' : reason === 'manual' ? 'Alterado' : `Cobrindo ${orig.first}` });
    const rotPerson = x => { const g = segFor(x), o = ordOf(g); return o.length ? o[md(x - g.anchor, o.length)] : ph; };
    const schedOf = x => { if (S.overrides[x] != null) { const o = members.find(m => m.id === S.overrides[x]); if (o) return { m: o, manual: true }; } return { m: rotPerson(x) }; };
    const assign = x => {
      if (memo[x]) return memo[x];
      const s = schedOf(x);
      if (s.manual) return (memo[x] = mk(s.m, s.m, 'manual'));
      if (!s.m.id || !vacWeek(s.m.id, x)) return (memo[x] = mk(s.m));
      const prevId = assign(x - 1).m.id, nextId = schedOf(x + 1).m.id;
      const g = segFor(x), o = ordOf(g), base = md(x - g.anchor, o.length);
      const pickBy = t => { for (let k = 1; k < o.length; k++) { const c = o[md(base + k, o.length)]; if (t(c)) return c; } return null; };
      const c = pickBy(c => !vacWeek(c.id, x) && c.id !== prevId && c.id !== nextId) || pickBy(c => !vacWeek(c.id, x) && c.id !== prevId) || pickBy(c => !vacWeek(c.id, x));
      return (memo[x] = c ? mk(c, s.m, 'vac') : { m: ph });
    };
    const now = new Date(S.now), h = now.getHours(), today = mid(now), tn = dayAbs(now);
    const hm = d => `${p2(d.getHours())}:${p2(d.getMinutes())}`;
    const wStart = w => { const d = fromAbs(w * 7 + 4); d.setHours(17, 30, 0, 0); return d; };
    const wLabel = d => `${WDS[d.getDay()]} ${dm(d)} ${hm(d)}`;
    const wRange = w => `${dm(fromAbs(w * 7 + 4))} – ${dm(fromAbs(w * 7 + 11))}`;
    const curW = Math.floor(((now - REF) / DAY - 4 - 17.5 / 24) / 7);
    const order = ordOf(segFor(curW));
    const A0 = assign(curW), A1 = assign(curW + 1);
    const cur = { m: A0.m, kind: 'semanal', s: wStart(curW), e: wStart(curW + 1), isSub: !!A0.isSub, origName: A0.orig ? A0.orig.name : '', subText: A0.subText || '', subIcon: A0.subIcon || 'beach_access' };
    const pct = Math.min(1, Math.max(0, (now - cur.s) / (cur.e - cur.s)));
    const left = cur.e - now, lD = Math.floor(left / DAY), lH = Math.floor(left % DAY / 3600e3);
    const curV = { ...cur, startStr: wLabel(cur.s), endStr: wLabel(cur.e), pct: (pct * 100).toFixed(1) + '%', pctAnim: (pct * ae * 100).toFixed(1) + '%', leftStr: lD ? `Restam ${lD}d ${lH}h` : `Restam ${lH}h ${p2(Math.floor(left % 3600e3 / 60e3))}min` };
    const nxt = { m: A1.m, kind: `Semana ${isoWeek(curW + 1)}`, s: cur.e };
    const nxtV = { ...nxt, time: `a partir de ${wLabel(cur.e)}`, countdown: fmtDur(nxt.s - now) };
    const sob = order.find(m => m.id !== cur.m.id && !vacWeek(m.id, curW)) || ph;
    const statusOf = m => vacDay(m.id, tn) ? 'Férias' : m.id === cur.m.id ? 'Em plantão' : m.id === nxt.m.id ? 'Próximo plantão' : 'Disponível';
    const holOf = n => { const s = isoOf(n); return feriadosDoAno(+s.slice(0, 4))[s] || ''; };
    const actor = () => (S.role ?? this.props.role ?? 'admin') === 'admin' ? S.me.name : (members.find(m => m.id === (S.plantId ?? cur.m.id)) || cur.m).name;
    const pushNotif = n => this.setState(s => ({ notifs: [{ id: Date.now() * 1000 + Math.floor(Math.random() * 1000), at: Date.now(), read: false, hue: 158, to: 'escala', aud: 'all', ...n }, ...s.notifs] }));
    const logRec = (s, id, text, kind) => s.records.map(x => x.id === id ? { ...x, log: [...(x.log || []), { at: Date.now(), who: actor(), text, kind: kind || 'event' }] } : x);
    const askConfirm = (title, text, yes, yesLabel, kind) => { this.confirmYes = yes; const ok = kind === 'ok'; this.setState({ confirm: { title, text, yesLabel: yesLabel || 'Excluir', icon: ok ? 'help' : 'warning', iconBg: ok ? 'oklch(0.7 0.14 158 / 0.14)' : 'oklch(0.7 0.17 25 / 0.12)', iconC: ok ? 'oklch(var(--tl) 0.13 158)' : 'oklch(var(--tl) 0.13 25)', btnBg: ok ? 'linear-gradient(135deg, oklch(0.6 0.15 158), oklch(0.52 0.12 172))' : 'oklch(0.6 0.19 25)' } }); };
    const tOf = r => { const [d, t] = (r.at || '').split('T'); if (!d) return 0; const [y, mo, da] = d.split('-').map(Number); const [hh, mi] = (t || '0:0').split(':').map(Number); return new Date(y, mo - 1, da, hh, mi).getTime(); };
    const fmtMs = t => fmtAt(toLocalDT(new Date(t)), now);
    const avgRes = arr => { const v = arr.filter(r => r.resolvedAt).map(r => r.resolvedAt - tOf(r)).filter(x => x > 0); return v.length ? v.reduce((a, b) => a + b, 0) / v.length : 0; };

    const role = S.role ?? this.props.role ?? 'admin', isAdmin = role === 'admin', isColab = role === 'colaborador';
    const myId = S.plantId ?? cur.m.id;
    const myM = members.find(m => m.id === myId) || cur.m;
    const me = isColab ? { name: 'Visitante', ini: 'VI', color: 'oklch(0.84 0.1 140)', color2: 'oklch(0.66 0.15 175)', label: 'Consulta pública · Entrar' } : isAdmin ? { ...S.me, ini: initials(S.me.name), color: 'oklch(0.85 0.09 30)', color2: 'oklch(0.7 0.14 40)', label: 'Coordenação · Admin' } : { ...myM, dept: 'Operações de TI', label: `Plantonista · ${myM.level}` };
    const NAV = isColab ? [['consulta', 'Quem está de plantão', 'support_agent'], ['escala', 'Escala', 'calendar_month']] : isAdmin ? [['dashboard', 'Dashboard', 'space_dashboard'], ['escala', 'Escala de Plantão', 'calendar_month'], ['ferias', 'Férias', 'beach_access'], ['lancamentos', 'Lançamentos', 'edit_note'], ['solicitacoes', 'Solicitações', 'inbox'], ['registros', 'Registros', 'assignment'], ['relatorios', 'Relatórios', 'monitoring'], ['equipe', 'Equipe', 'groups'], ['configuracoes', 'Configurações', 'tune']]
      : [['inicio', 'Meu Plantão', 'home_health'], ['escala', 'Minha Escala', 'calendar_month'], ['ferias', 'Minhas Férias', 'beach_access'], ['lancamentos', 'Meus Lançamentos', 'edit_note'], ['registros', 'Registros', 'assignment']];
    const page = (NAV.some(n => n[0] === page0) || (page0 === 'perfil' && !isColab)) ? page0 : NAV[0][0];
    this._pagina = page;
    const openCount = S.records.filter(r => r.status !== 'Resolvido' && r.status !== 'Registrado').length;
    const collapsed = S.collapsed && !isMobile;
    const pendN = S.requests.filter(r => r.status === 'pending').length;
    const nav = NAV.map(([k, label, icon]) => {
      const a = k === page;
      return { label, icon, onClick: () => this.go(k), bg: a ? 'linear-gradient(90deg, rgba(var(--fg),0.08), rgba(var(--fg),0.02))' : 'transparent', bd: a ? 'rgba(var(--fg),0.08)' : 'transparent', color: a ? 'var(--t1)' : 'var(--t2)', iconColor: a ? 'oklch(var(--tl) 0.12 158)' : 'var(--t3)', ind: a ? 1 : 0, fill: a ? 1 : 0, badge: k === 'registros' ? String(openCount) : k === 'solicitacoes' && pendN ? String(pendN) : '', dot: collapsed && ((k === 'registros' && openCount > 0) || (k === 'solicitacoes' && pendN > 0)) };
    });

    const hour = now.getHours();
    const greet = hour < 12 ? 'Bom dia' : hour < 18 ? 'Boa tarde' : 'Boa noite';
    const TITLES = { consulta: `${greet}, ${me.name.split(' ')[0]}`, inicio: `${greet}, ${me.name.split(' ')[0]}`, dashboard: `${greet}, ${me.name.split(' ')[0]}`, escala: isAdmin ? 'Escala de Plantão' : isColab ? 'Escala' : 'Minha Escala', registros: 'Registros do Plantão', solicitacoes: 'Solicitações', relatorios: 'Relatórios', equipe: 'Equipe', perfil: 'Meu Perfil', configuracoes: 'Configurações', lancamentos: isAdmin ? 'Lançamentos' : 'Meus Lançamentos', ferias: isAdmin ? 'Férias' : 'Minhas Férias' };
    const CRUMB = { consulta: 'Quem acionar em caso de problemas de TI', inicio: 'Seu turno em tempo real', dashboard: 'Visão geral do plantão em tempo real', escala: 'Rodízio semanal e férias', registros: 'Chamados, ocorrências e anotações', solicitacoes: 'Pedidos de troca e férias da equipe', relatorios: 'Indicadores por período e colaborador', equipe: 'Cadastro e gestão de colaboradores', perfil: 'Informações e configurações da conta', configuracoes: 'Ajustes do sistema para toda a equipe', lancamentos: isAdmin ? 'O que cada pessoa fez no plantão, semana a semana' : 'O que você fez no plantão, semana a semana', ferias: isAdmin ? 'Quem sai, quando e quem cobre o plantão' : 'Seus períodos e pedidos de férias' };
    const clock = `${WDS[now.getDay()]}, ${p2(now.getDate())} ${MON[now.getMonth()]} · ${hm(now)}`;

    // dashboard
    const isOpenR = r => r.type !== 'Anotação' && r.status !== 'Resolvido';
    const thisWeekR = S.records.filter(r => tOf(r) >= cur.s.getTime());
    const resolvedW = S.records.filter(r => r.resolvedAt && r.resolvedAt >= cur.s.getTime());
    const openNow = S.records.filter(isOpenR);
    const pendingReq = S.requests.filter(r => r.status === 'pending');
    const KP = [
      { label: 'Registros nesta semana', val: thisWeekR.length, delta: `${thisWeekR.filter(r => r.type === 'Chamado').length} chamados · ${thisWeekR.filter(r => r.type === 'Ocorrência').length} ocorrências`, icon: 'assignment', hue: 158, to: 'registros' },
      { label: 'Em aberto', val: openNow.length, delta: `${openNow.filter(r => r.prio === 'Crítica' || r.prio === 'Alta').length} com prioridade alta ou crítica`, icon: 'pending_actions', hue: 70, to: 'registros' },
      { label: 'Resolvidos nesta semana', val: resolvedW.length, delta: resolvedW.length ? `Tempo médio ${fmtMin(avgRes(resolvedW))}` : 'Nenhum ainda', icon: 'task_alt', hue: 160, to: 'registros' },
      { label: 'Solicitações pendentes', val: pendingReq.length, delta: pendingReq.length ? 'Trocas e férias aguardando você' : 'Nada pendente', icon: 'inbox', hue: 265, to: 'solicitacoes' },
    ];
    const kpis = KP.map((k, i) => { const t = tone(k.hue); return { ...k, ...t, glow: `oklch(0.7 0.15 ${k.hue} / 0.22)`, delay: (0.12 + i * 0.06) + 's', display: String(Math.round(k.val * ae)), onClick: () => this.go(k.to) }; });
    const W = 600, H = 200;
    const dayCount = type => Array.from({ length: 14 }, (_, i) => { const d0 = today.getTime() - (13 - i) * DAY; return S.records.filter(r => r.type === type && tOf(r) >= d0 && tOf(r) < d0 + DAY).length; });
    const CA = dayCount('Chamado'), OA = dayCount('Ocorrência');
    const gstep = Math.max(1, Math.ceil((Math.max(3, ...CA, ...OA) + 1) / 4)), mx = gstep * 4;
    const pts = arr => arr.map((v, i) => [i * W / (arr.length - 1), H - (v / mx) * (H - 20)]);
    const smooth = P => P.reduce((d, [x, y], i) => { if (!i) return `M${x},${y}`; const [px, py] = P[i - 1]; const cx = (px + x) / 2; return d + ` C${cx},${py} ${cx},${y} ${x},${y}`; }, '');
    const P1 = pts(CA), P2 = pts(OA);
    const line = smooth(P1);
    const chart = {
      line, line2: smooth(P2), area: line + ` L${W},${H} L0,${H} Z`, lx: P1[P1.length - 1][0], ly: P1[P1.length - 1][1],
      grid: [0, 1, 2, 3, 4].map(k => { const v = k * gstep, y = H - (v / mx) * (H - 20); return { y, ty: y + 4, v }; }),
      labels: [1, 3, 5, 7, 9, 11, 13].map(i => { const d = new Date(today.getTime() - (13 - i) * DAY); return { x: i * W / 13, t: `${p2(d.getDate())}/${p2(d.getMonth() + 1)}` }; }),
    };
    const d30 = today.getTime() - 29 * DAY;
    const DON = [['Chamados', 'Chamado', 158], ['Ocorrências', 'Ocorrência', 60], ['Anotações', 'Anotação', 205]].map(([l, t, hu]) => [l, S.records.filter(r => r.type === t && tOf(r) >= d30).length, hu]);
    const dSum = DON.reduce((a, d) => a + d[1], 0), dTot = Math.max(1, dSum), C = 2 * Math.PI * 54;
    let cum = 0;
    const donut = DON.map(([label, v, hue]) => { const f = v / dTot; const seg = { label, v, color: `oklch(0.74 0.14 ${hue})`, pct: Math.round(f * 100) + '%', dash: `${Math.max(0.01, (f * C - (v ? 6 : 0)) * ae)} ${C}`, off: -cum * C }; cum += f; return seg; });

    const VERB = r => r.type === 'Chamado' ? (r.status === 'Resolvido' ? 'resolveu o chamado' : 'atualizou o chamado') : r.type === 'Ocorrência' ? 'registrou a ocorrência' : 'adicionou uma anotação';
    const activities = [
      { icon: 'login', ...tone(160), who: cur.m.name, text: cur.isSub ? `assumiu o plantão da semana (${cur.subText.toLowerCase()})` : 'assumiu o plantão da semana', time: curV.startStr },
      ...S.records.slice().sort((a, b) => (b.at || '').localeCompare(a.at || '')).slice(0, 5).map(r => ({ icon: TYPE[r.type].icon, ...tone(TYPE[r.type].hue), who: r.who, text: `${VERB(r)} ${r.id}: ${r.title}`, time: fmtAt(r.at, now) })),
    ];
    const upcoming = [1, 2, 3, 4, 5].map(k => { const a = assign(curW + k); return { m: a.m, kind: a.isSub ? 'Cobertura' : `Sem. ${isoWeek(curW + k)}`, icon: a.isSub ? 'beach_access' : 'event', c: a.isSub ? 'oklch(var(--tl) 0.12 55)' : 'var(--t3)', when: `${wRange(curW + k)}${a.isSub ? ' · ' + a.subShort.toLowerCase() : ''}` }; });

    // escala
    const canEdit = isAdmin;
    const setOv = patch => this.setState(s => { const o = { ...s.overrides }; Object.entries(patch).forEach(([k, v]) => { if (v == null) delete o[k]; else o[k] = v; }); return { overrides: o }; });
    const allMode = S.applyMode === 'all';
    const swapIn = (ids, a, b) => { const i = ids.indexOf(a), j = ids.indexOf(b); if (i >= 0 && j >= 0) [ids[i], ids[j]] = [ids[j], ids[i]]; };
    const addSeg = (from, mutate) => { const g = segFor(from), ids = ordOf(g).map(m => m.id); mutate(ids); this.setState(s => ({ rotations: [...s.rotations.filter(r => r.from < from), { from, anchor: g.anchor, order: ids }] })); };
    const swapWeeks = (a, b) => {
      if (allMode) {
        const A = rotPerson(a), B = rotPerson(b);
        if (A.id === B.id) { this.showToast('As duas semanas já são da mesma pessoa'); return; }
        addSeg(Math.min(a, b), ids => swapIn(ids, A.id, B.id)); setOv({ [a]: null, [b]: null });
        this.showToast(`${A.first} e ${B.first} trocaram de posição no rodízio a partir da semana ${isoWeek(Math.min(a, b))}`); return;
      }
      const ma = assign(a).m, mb = assign(b).m;
      if (vacWeek(mb.id, a)) { this.showToast(`${mb.first} está de férias na semana ${isoWeek(a)}`); return; }
      if (vacWeek(ma.id, b)) { this.showToast(`${ma.first} está de férias na semana ${isoWeek(b)}`); return; }
      setOv({ [a]: mb.id, [b]: ma.id });
      this.showToast(`Trocado: ${mb.first} na semana ${isoWeek(a)} e ${ma.first} na semana ${isoWeek(b)}`);
    };
    const mStart = new Date(now.getFullYear(), now.getMonth() + S.monthOffset, 1);
    const mEnd = new Date(mStart.getFullYear(), mStart.getMonth() + 1, 0);
    const firstMon = dayAbs(mStart) - ((mStart.getDay() + 2) % 7), lastAbs = dayAbs(mEnd);
    const selW = S.selWeek ?? curW;
    const weeks = [];
    for (let d = firstMon, i = 0; d <= lastAbs; d += 7, i++) {
      const w = (d - 4) / 7, a = assign(w), m = a.m, isSel = w === selW;
      weeks.push({ num: isoWeek(w), range: wRange(w), m, isSub: !!a.isSub, origFirst: a.orig ? a.orig.first : '', subShort: a.subShort || '', subIcon: a.subIcon || 'beach_access',
        onDragStart: e => { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(w)); },
        onDragOver: e => { if (!canEdit) return; e.preventDefault(); if (S.dropW !== w) this.setState({ dropW: w }); },
        onDragLeave: () => { if (S.dropW === w) this.setState({ dropW: null }); },
        onDrop: e => { e.preventDefault(); const from = Number(e.dataTransfer.getData('text/plain')); this.setState({ dropW: null }); if (!isNaN(from) && from !== w) swapWeeks(from, w); }, isCurrent: w === curW, delay: (i * 0.05) + 's',
        op: isAdmin || isColab || m.id === myId ? 1 : 0.4,
        bg: `oklch(0.74 0.13 ${m.hue} / ${isSel ? 0.16 : 0.06})`, border: S.dropW === w ? 'oklch(0.7 0.16 158)' : isSel ? `oklch(0.74 0.13 ${m.hue} / 0.6)` : `oklch(0.74 0.13 ${m.hue} / 0.16)`, shadow: isSel ? `0 0 0 3px oklch(0.74 0.13 ${m.hue} / 0.14)` : 'none',
        onClick: () => this.setState({ selWeek: w }),
        days: Array.from({ length: 8 }, (_, j) => { const n = d + j, dt = fromAbs(n), isT = n === tn; const inM = dt.getMonth() === mStart.getMonth(); const past = n < tn; return { past, isToday: isT, showEdge: (j === 0 || j === 7) && S.w >= 600, swapIcon: (j === 0 || j === 7) && !past && !isT && S.w >= 600, numDeco: 'none', cellBg: isT ? 'oklch(0.7 0.14 158 / 0.14)' : past ? 'rgba(var(--fg),0.015)' : (j === 7 ? 'rgba(var(--fg),0.015)' : 'rgba(var(--fg),0.04)'), cellBd: isT ? '1.5px solid oklch(0.68 0.15 158)' : j === 7 ? '1px dashed rgba(var(--fg),0.14)' : '1px solid transparent', cellShadow: isT ? '0 0 0 4px oklch(0.68 0.15 158 / 0.15)' : 'none', swap: j === 0 || j === 7, edge: j === 0 ? 'a partir 17:30' : j === 7 ? 'até 17:30' : '', edgeBg: j === 7 ? 'rgba(var(--fg),0.015)' : 'rgba(var(--fg),0.03)', edgeBd: j === 7 ? '1px dashed rgba(var(--fg),0.14)' : '1px solid transparent', num: inM || S.w < 1100 ? String(dt.getDate()) : `${dt.getDate()} ${MON[dt.getMonth()]}`, op: past ? 0.55 : 1, numBg: isT ? 'linear-gradient(135deg, oklch(0.6 0.15 158), oklch(0.52 0.12 172))' : 'transparent', numColor: isT ? '#fff' : inM ? 'var(--t1)' : 'var(--t3)', vac: members.filter(mm => vacDay(mm.id, n)).map(mm => ({ first: mm.first })), hol: holOf(n), isHol: !!holOf(n) }; }) });
    }
    const cal = { title: `${MESES[mStart.getMonth()]} ${mStart.getFullYear()}`, wd: WDF, weeks, legend: order };
    const aSel = assign(selW);
    const sel = { m: aSel.m, num: isoWeek(selW), range: wRange(selW), startStr: wLabel(wStart(selW)), isSub: !!aSel.isSub, origName: aSel.orig ? aSel.orig.name : '', subText: aSel.subText || '', subIcon: aSel.subIcon || 'beach_access',
      hasOverride: S.overrides[selW] != null, undo: () => { setOv({ [selW]: null }); this.showToast('Semana voltou para a escala automática'); },
      pickers: order.map(m => { const on = m.id === aSel.m.id, vac = vacWeek(m.id, selW); return { ...m, title: vac ? m.name + ' está de férias' : m.name, op: vac ? 0.4 : 1, bd: on ? `oklch(0.74 0.13 ${m.hue} / 0.7)` : 'rgba(var(--fg),0.08)', bg: on ? `oklch(0.74 0.13 ${m.hue} / 0.16)` : 'rgba(var(--fg),0.03)', onClick: () => { if (on) return; if (allMode) { const A = rotPerson(selW); addSeg(selW, ids => swapIn(ids, A.id, m.id)); setOv({ [selW]: null }); this.showToast(`${m.first} assume o lugar de ${A.first} no rodízio a partir da semana ${isoWeek(selW)}`); return; } if (vac) { this.showToast(`${m.first} está de férias nessa semana`); return; } setOv({ [selW]: m.id }); this.showToast(`Só a semana ${isoWeek(selW)} foi alterada para ${m.first}`); } }; }),
      swapOpts: Array.from({ length: 14 }, (_, i) => selW - 4 + i).filter(x => x !== selW).map(x => ({ v: String(x), l: `Sem. ${isoWeek(x)} · ${wRange(x)} · ${assign(x).m.first}` })),
      onSwapWith: e => { const v = e.target.value; if (v !== '') swapWeeks(selW, Number(v)); } };
    const qOrder = ordOf(segFor(selW));
    const moveQ = (id, dir) => { const ids = qOrder.map(m => m.id), i = ids.indexOf(id), j = i + dir; if (j < 0 || j >= ids.length) return; addSeg(selW, x => swapIn(x, ids[i], ids[j])); this.showToast(`Nova ordem vale a partir da semana ${isoWeek(selW)}`); };
    const queue = qOrder.map((m, i) => { const v = vacWeek(m.id, selW), on = m.id === cur.m.id; return { ...m, pos: i + 1, tag: v ? 'De férias na semana selecionada' : on ? 'Em plantão agora' : m.role, tagC: v ? 'oklch(var(--tl) 0.12 55)' : on ? 'oklch(var(--tl) 0.13 160)' : 'var(--t3)', bg: on ? 'rgba(var(--fg),0.05)' : 'transparent', bd: on ? 'rgba(var(--fg),0.1)' : 'transparent', up: () => moveQ(m.id, -1), down: () => moveQ(m.id, 1) }; });
    const vacList = S.vacations.slice().sort((a, b) => a.start - b.start).map(v => { const m = members.find(x => x.id === v.memberId) || ph; const status = tn > v.end ? 'Concluída' : tn >= v.start ? 'Em andamento' : 'Programada'; return { m, range: `${dm(fromAbs(v.start))} – ${dm(fromAbs(v.end))}`, status, st: tone(status === 'Em andamento' ? 55 : status === 'Programada' ? 265 : 230), remove: () => askConfirm(`Remover as férias de ${m.first}?`, `Período ${dm(fromAbs(v.start))} – ${dm(fromAbs(v.end))}. A escala volta a contar com ${m.first} nessas semanas.`, () => { this.setState(s => ({ vacations: s.vacations.filter(x => x.id !== v.id) })); this.showToast('Férias removidas'); }, 'Remover') }; });
    const VF = S.vacForm;
    const setVF = p => this.setState(s => ({ vacForm: { ...s.vacForm, ...p } }));
    const openVac = id => this.setState({ vacForm: { open: true, memberId: String(id ?? (order[0] ? order[0].id : '')), start: isoOf(tn), end: isoOf(tn + 6) } });
    const myId0 = S.plantId ?? cur.m.id, myM0 = members.find(m => m.id === myId0) || cur.m;
    const nextWs = Array.from({ length: 16 }, (_, k) => curW + k);
    const myWeeks = nextWs.filter(w => assign(w).m.id === myId0);
    const RQ = S.reqModal || { open: false };
    const setRQ = p => this.setState(s => ({ reqModal: { ...s.reqModal, ...p } }));
    const wOpt = w => ({ v: String(w), l: `Sem. ${isoWeek(w)} · ${wRange(w)} · ${assign(w).m.first}` });
    const reqModal = { ...RQ, isSwap: RQ.kind === 'swap', isVac: RQ.kind === 'vac', heading: RQ.kind === 'vac' ? 'Solicitar férias' : 'Solicitar troca de semana', myOpts: myWeeks.map(wOpt), otherOpts: nextWs.filter(w => assign(w).m.id !== myId0).map(wOpt), weekA: String(RQ.weekA ?? ''), weekB: String(RQ.weekB ?? ''), start: RQ.start || '', end: RQ.end || '', note: RQ.note || '' };
    const openSwapReq = () => { if (!myWeeks.length) { this.showToast('Você não tem semanas nas próximas 16 semanas'); return; } const a = assign(selW).m.id === myId0 ? selW : myWeeks[0]; const b = assign(selW).m.id !== myId0 ? selW : nextWs.find(w => assign(w).m.id !== myId0); this.setState({ reqModal: { open: true, kind: 'swap', weekA: a, weekB: b, note: '' } }); };
    const openVacReq = () => this.setState({ reqModal: { open: true, kind: 'vac', start: isoOf(tn + 14), end: isoOf(tn + 23), note: '' } });
    const submitReq = () => {
      const by = myM0;
      if (RQ.kind === 'swap') {
        const a = Number(RQ.weekA), b = Number(RQ.weekB);
        if (RQ.weekA === '' || RQ.weekB === '' || isNaN(a) || isNaN(b)) { this.showToast('Escolha as duas semanas'); return; }
        const other = assign(b).m;
        this.setState(s => ({ reqModal: { open: false }, requests: [{ id: Date.now(), kind: 'swap', byId: by.id, weekA: a, weekB: b, withId: other.id, note: (RQ.note || '').trim(), status: 'pending', at: Date.now() }, ...s.requests] }));
        pushNotif({ icon: 'swap_horiz', hue: 158, text: `${by.first} pediu para trocar a semana ${isoWeek(a)} com ${other.first} (semana ${isoWeek(b)})`, aud: 'admin', to: 'solicitacoes' });
        this.showToast('Solicitação enviada para a coordenação');
      } else {
        if (!RQ.start || !RQ.end) { this.showToast('Informe início e fim'); return; }
        const st = absOf(RQ.start), en = absOf(RQ.end);
        if (en < st) { this.showToast('A data final deve ser depois da inicial'); return; }
        this.setState(s => ({ reqModal: { open: false }, requests: [{ id: Date.now(), kind: 'vac', byId: by.id, start: st, end: en, note: (RQ.note || '').trim(), status: 'pending', at: Date.now() }, ...s.requests] }));
        pushNotif({ icon: 'beach_access', hue: 55, text: `${by.first} solicitou férias de ${dm(fromAbs(st))} a ${dm(fromAbs(en))}`, aud: 'admin', to: 'solicitacoes' });
        this.showToast('Pedido de férias enviado para a coordenação');
      }
    };
    const decide = (rq, ok) => {
      if (ok && rq.kind === 'swap') { const ma = assign(rq.weekA).m, mb = assign(rq.weekB).m; setOv({ [rq.weekA]: mb.id, [rq.weekB]: ma.id }); }
      this.setState(s => ({ vacations: ok && rq.kind === 'vac' ? [...s.vacations, { id: Date.now(), memberId: rq.byId, start: rq.start, end: rq.end }] : s.vacations, requests: s.requests.map(x => x.id === rq.id ? { ...x, status: ok ? 'approved' : 'rejected', decidedAt: Date.now() } : x) }));
      const what = rq.kind === 'swap' ? `troca da semana ${isoWeek(rq.weekA)}` : `férias de ${dm(fromAbs(rq.start))} a ${dm(fromAbs(rq.end))}`;
      pushNotif({ icon: ok ? 'check_circle' : 'cancel', hue: ok ? 160 : 25, text: `Sua solicitação de ${what} foi ${ok ? 'aprovada' : 'recusada'}`, aud: rq.byId });
      this.showToast(ok ? 'Solicitação aprovada. A escala foi atualizada.' : 'Solicitação recusada');
    };
    const reqView = rq => { const by = members.find(m => m.id === rq.byId) || ph, wi = members.find(m => m.id === rq.withId); const st = { pending: ['Pendente', 70], approved: ['Aprovada', 160], rejected: ['Recusada', 25] }[rq.status] || ['—', 230]; return { by, icon: rq.kind === 'swap' ? 'swap_horiz' : 'beach_access', title: rq.kind === 'swap' ? `Troca: sem. ${isoWeek(rq.weekA)} ↔ sem. ${isoWeek(rq.weekB)}${wi ? ' com ' + wi.first : ''}` : `Férias: ${dm(fromAbs(rq.start))} – ${dm(fromAbs(rq.end))}`, sub: `${by.first} · ${fmtAgo(rq.at)}${rq.note ? ' · ' + rq.note : ''}`, stLabel: st[0], st: tone(st[1]), pending: rq.status === 'pending', approve: () => askConfirm('Aprovar solicitação?', rq.kind === 'swap' ? `A troca entre ${by.first} e ${wi ? wi.first : 'o colega'} será aplicada na escala.` : `As férias de ${by.first} serão registradas e a cobertura ajustada.`, () => decide(rq, true), 'Aprovar', 'ok'), reject: () => askConfirm('Recusar solicitação?', `${by.first} será avisado de que o pedido foi recusado.`, () => decide(rq, false), 'Recusar') }; };
    const reqMine = S.requests.filter(r => r.byId === myId0).slice(0, 5).map(reqView);
    const RF = S.reqFilter || 'pending';
    const cnt = st => S.requests.filter(r => st === 'all' || r.status === st).length;
    const reqTabs = [['pending', 'Pendentes'], ['approved', 'Aprovadas'], ['rejected', 'Recusadas'], ['all', 'Todas']].map(([k, l]) => { const a = RF === k; return { l, n: cnt(k), bg: a ? 'rgba(var(--fg),0.09)' : 'transparent', color: a ? 'var(--t1)' : 'var(--t2)', shadow: a ? 'inset 0 1px 0 rgba(var(--fg),0.08), 0 4px 12px -4px rgba(var(--sh),calc(0.5 * var(--shk)))' : 'none', onClick: () => this.setState({ reqFilter: k }) }; });
    const reqPage = S.requests.filter(r => RF === 'all' || r.status === RF).slice().sort((a, b) => b.at - a.at).map((rq, i) => { const v = reqView(rq), wi = members.find(m => m.id === rq.withId) || ph; const nDays = rq.kind === 'vac' ? rq.end - rq.start + 1 : 0;
      return { ...v, delay: Math.min(i * 0.05, 0.3) + 's', kindLabel: rq.kind === 'swap' ? 'Troca de semana' : 'Férias', kindIcon: rq.kind === 'swap' ? 'swap_horiz' : 'beach_access', kt: tone(rq.kind === 'swap' ? 158 : 55), when: `Pedido ${fmtAgo(rq.at)}`, note: rq.note || '', hasNote: !!rq.note, decided: rq.decidedAt ? `${rq.status === 'approved' ? 'Aprovada' : 'Recusada'} ${fmtAgo(rq.decidedAt)}` : '', hasDecided: !!rq.decidedAt,
        details: rq.kind === 'swap' ? [{ t: `Semana ${isoWeek(rq.weekA)}`, d: `${wRange(rq.weekA)} · fica com ${wi.first}`, a: v.by.first }, { t: `Semana ${isoWeek(rq.weekB)}`, d: `${wRange(rq.weekB)} · fica com ${v.by.first}`, a: wi.first }] : [{ t: `${nDays} dias`, d: `De ${dm(fromAbs(rq.start))} a ${dm(fromAbs(rq.end))}. A cobertura das semanas é ajustada sozinha.`, a: '' }] }; });
    const reqEmptyText = { pending: 'Nenhuma solicitação pendente.', approved: 'Nenhuma solicitação aprovada ainda.', rejected: 'Nenhuma solicitação recusada.', all: 'Nenhuma solicitação.' }[RF];

    // registros
    const q = S.recQuery.trim().toLowerCase();
    const TABS = [['Todos', null], ['Chamados', 'Chamado'], ['Ocorrências', 'Ocorrência'], ['Anotações', 'Anotação'], ['Passagens', '__h']];
    const rw = S.recWeek === 'all' ? null : Number(S.recWeek);
    const inW = r => rw == null || (tOf(r) >= wStart(rw).getTime() && tOf(r) < wStart(rw + 1).getTime());
    const recTabs = TABS.map(([label, t]) => { const a = S.recTab === label; return { label, count: t === '__h' ? S.handovers.filter(x => rw == null || x.week === rw).length : S.records.filter(r => (!t || r.type === t) && inW(r)).length, onClick: () => this.setState({ recTab: label }), bg: a ? 'rgba(var(--fg),0.09)' : 'transparent', color: a ? 'var(--t1)' : 'var(--t2)', shadow: a ? 'inset 0 1px 0 rgba(var(--fg),0.08), 0 4px 12px -4px rgba(var(--sh),calc(0.5 * var(--shk)))' : 'none' }; });
    const tFilter = (TABS.find(t => t[0] === S.recTab) || [])[1];
    const canMan = r => isAdmin || role === 'plantonista';
    const isPass = tFilter === '__h';
    const recs = isPass ? [] : S.records.filter(r => (!tFilter || r.type === tFilter) && inW(r) && (!q || [r.title, r.id, r.who, r.desc, r.requester, r.system, r.ticket].join(' ').toLowerCase().includes(q))).sort((a, b) => (b.at || '').localeCompare(a.at || '')).map((r, i) => {
      const t = tone(TYPE[r.type].hue), pt = tone(PRIO[r.prio]), open = S.openRec === r.id;
      return { ...r, time: fmtAt(r.at, now), icon: TYPE[r.type].icon, tbg: t.bg, tc: t.c, pbg: pt.bg, pc: pt.c, pbd: pt.bd, sc: `oklch(0.78 0.14 ${STATUS[r.status] || 220})`, open, chev: open ? 'rotate(180deg)' : 'none', rowBg: open ? 'rgba(var(--fg),0.025)' : 'transparent', delay: Math.min(i * 0.035, 0.3) + 's',
        onClick: () => this.setState({ openRec: open ? null : r.id }),
        ...(() => { const meta = [r.requester && { icon: 'person', v: r.requester }, r.ticket && { icon: 'tag', v: r.ticket }, r.system && { icon: 'dns', v: r.system }, r.startAt && { icon: 'schedule', v: (() => { const [d, t] = r.startAt.split('T'); const [y, mo, da] = d.split('-'); return `Início ${da}/${mo} ${t || ''}`.trim(); })() }].filter(Boolean); return { meta, hasMeta: meta.length > 0 }; })(),
        canManage: canMan(r), readOnly: !canMan(r), stOpen: S.stMenu === r.id, stTop: S.stUp ? 'auto' : 'calc(100% + 6px)', stBottom: S.stUp ? 'calc(100% + 6px)' : 'auto', rowZ: S.stMenu === r.id ? 30 : 'auto', stBd: S.stMenu === r.id ? 'oklch(0.72 0.14 158 / 0.6)' : 'rgba(var(--fg),0.08)', stCursor: canMan(r) ? 'pointer' : 'default', stTitle: canMan(r) ? 'Alterar status' : r.status,
        toggleSt: e => { e.stopPropagation(); if (!canMan(r)) return; const up = e.currentTarget.getBoundingClientRect().bottom + 200 > window.innerHeight; this.setState(s => ({ stMenu: s.stMenu === r.id ? null : r.id, stUp: up })); }, closeSt: e => { e.stopPropagation(); this.setState({ stMenu: null }); },
        statusOpts: (r.type === 'Anotação' ? ['Registrado', 'Resolvido'] : ['Aberto', 'Em andamento', 'Monitorando', 'Resolvido']).map(st => { const on = r.status === st, hu = STATUS[st] || 220; return { l: st, on, dot: `oklch(0.74 0.14 ${hu})`, bg: on ? 'rgba(var(--fg),0.06)' : 'transparent', bd: on ? `oklch(0.74 0.13 ${hu} / 0.55)` : 'rgba(var(--fg),0.1)', color: on ? 'var(--t1)' : 'var(--t2)', onClick: e => { e.stopPropagation(); if (on) { this.setState({ stMenu: null }); return; } this.setState(s => ({ stMenu: null, records: s.records.map(x => x.id === r.id ? { ...x, status: st, resolvedAt: st === 'Resolvido' ? Date.now() : null, log: [...(x.log || []), { at: Date.now(), who: actor(), text: `Status alterado para ${st}` }] } : x) })); this.showToast(`${r.id} agora está ${st.toLowerCase()}`); } }; }),
        edit: () => this.setState({ recModal: { open: true, editId: r.id, type: r.type, title: r.title, prio: r.prio, status: r.status, desc: r.desc, requester: r.requester || '', ticket: r.ticket || '', system: r.system || '', startAt: r.startAt || '', at: r.at || toLocalDT(new Date()) } }),
        del: () => askConfirm(`Excluir ${r.id}?`, 'O registro e o histórico dele serão apagados. Essa ação não pode ser desfeita.', () => { this.setState(s => ({ records: s.records.filter(x => x.id !== r.id) })); this.showToast(`${r.id} excluído`); }),
        logs: (r.log || []).slice().reverse().map(l => ({ text: l.text, who: l.who, time: fmtMs(l.at), icon: l.kind === 'comment' ? 'chat_bubble' : 'history', ic: l.kind === 'comment' ? 'oklch(var(--tl) 0.12 158)' : 'var(--t3)', tc: l.kind === 'comment' ? 'var(--t1)' : 'var(--t2)' })), hasLogs: (r.log || []).length > 0,
        draft: S.comments[r.id] || '', onDraft: e => { const v = e.target.value; this.setState(s => ({ comments: { ...s.comments, [r.id]: v } })); },
        addComment: () => { const t = (S.comments[r.id] || '').trim(); if (!t) return; this.setState(s => ({ records: logRec(s, r.id, t, 'comment'), comments: { ...s.comments, [r.id]: '' } })); },
        onDraftKey: e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); const t = (S.comments[r.id] || '').trim(); if (!t) return; this.setState(s => ({ records: logRec(s, r.id, t, 'comment'), comments: { ...s.comments, [r.id]: '' } })); } } };
    });
    const passList = S.handovers.filter(x => rw == null || x.week === rw).slice().sort((a, b) => b.at - a.at).map(x => { const f = members.find(m => m.id === x.fromId) || ph, t = members.find(m => m.id === x.toId) || ph; return { f, t, week: `Semana ${isoWeek(x.week)} · ${wRange(x.week)}`, time: fmtMs(x.at), text: x.text }; });
    const recWeekOpts = Array.from({ length: 10 }, (_, k) => curW - k).map(w => ({ v: String(w), l: `Sem. ${isoWeek(w)} · ${wRange(w)} · ${assign(w).m.first}` }));
    const RM = S.recModal;
    const setRM = patch => this.setState(s => ({ recModal: { ...s.recModal, ...patch } }));
    const TF = {
      'Chamado': { hint: 'Atendimento feito para alguém durante o plantão.', hintIcon: 'confirmation_number', hue: 158, titleLabel: 'O que foi solicitado', titlePh: 'Ex.: Reset de senha da VPN', prioLabel: 'Prioridade', descLabel: 'O que foi feito', descPh: 'Passos executados, solução aplicada e pendências', rows: 4 },
      'Ocorrência': { hint: 'Falha, queda ou alerta em sistema ou infraestrutura.', hintIcon: 'warning', hue: 60, titleLabel: 'O que aconteceu', titlePh: 'Ex.: Queda do link MPLS na filial', prioLabel: 'Impacto', descLabel: 'Impacto e ações tomadas', descPh: 'Quem foi afetado, o que foi feito, protocolo da operadora…', rows: 4 },
      'Anotação': { hint: 'Lembrete ou observação para não esquecer ou repassar.', hintIcon: 'edit_note', hue: 175, titleLabel: 'Assunto', titlePh: 'Ex.: Verificar backup do volume D: amanhã', descLabel: 'Anotação', descPh: 'Escreva livremente…', rows: 6 },
    }[RM.type] || {};
    const recStOpts = RM.type === 'Anotação' ? ['Registrado', 'Resolvido'] : ['Aberto', 'Em andamento', 'Monitorando', 'Resolvido'];
    const recModal = { ...RM, ...TF, statusOpts: recStOpts, statusSel: recStOpts.includes(RM.status) ? RM.status : recStOpts[0], requester: RM.requester || '', ticket: RM.ticket || '', system: RM.system || '', startAt: RM.startAt || '', at: RM.at || '', isChamado: RM.type === 'Chamado', isOcorrencia: RM.type === 'Ocorrência', hasPrio: RM.type !== 'Anotação', hintBg: `oklch(0.74 0.13 ${TF.hue} / 0.1)`, hintC: `oklch(var(--tl) 0.12 ${TF.hue})`, heading: RM.editId ? `Editar ${RM.editId}` : 'Novo registro', btn: RM.editId ? 'Salvar alterações' : 'Registrar', types: Object.keys(TYPE).map(k => ({ label: k, icon: TYPE[k].icon, onClick: () => setRM({ type: k }), bg: RM.type === k ? 'rgba(var(--fg),0.1)' : 'transparent', color: RM.type === k ? 'var(--t1)' : 'var(--t2)' })) };

    // plantonista
    const onDuty = cur.m.id === myId;
    const myUpcoming = [];
    for (let k = 1; k < 30 && myUpcoming.length < 4; k++) { const a = assign(curW + k); if (a.m.id === myId) myUpcoming.push({ s: wStart(curW + k), kind: a.isSub ? a.subShort : 'Plantão semanal', icon: a.isSub ? 'beach_access' : 'event', c: a.isSub ? 'oklch(var(--tl) 0.12 55)' : 'oklch(var(--tl) 0.12 158)', time: wRange(curW + k), when: `Semana ${isoWeek(curW + k)}` }); }
    const pill = (hh, label) => ({ ...tone(hh), label });
    const dutySub = `Até ${curV.endStr} · ${curV.leftStr.toLowerCase()}`;
    let duty;
    const fmtLeft = ms => { const m = Math.max(0, Math.floor(ms / 60000)), d = Math.floor(m / 1440); return (d ? d + 'd ' : '') + `${Math.floor(m % 1440 / 60)}h ${p2(m % 60)}min`; };
    if (onDuty) duty = { pill: pill(160, 'Em plantão'), title: 'Você está de plantão', sub: `Até ${WDS[cur.e.getDay()].toLowerCase()} ${dm(cur.e)} às 17:30. Depois passa para ${nxt.m.name}.`, bigLabel: 'Tempo até a troca', big: fmtLeft(cur.e - now), btnLabel: '', btnIcon: '', showBar: true, noBtn: true };
    else { const n0 = myUpcoming[0]; duty = { pill: pill(230, 'Fora de turno'), title: n0 ? 'Próximo plantão' : 'Sem plantões previstos', sub: n0 ? `${n0.when} · ${n0.time}` : 'Nenhuma semana prevista', bigLabel: 'Começa em', big: n0 ? fmtDur(n0.s - now) : '—', btnLabel: 'Ver minha escala', btnIcon: 'calendar_month', showBar: false, hasBtn: true, onBtn: () => this.go('escala') }; }
    // itens configurados pela coordenação; as marcações valem só para a semana de plantão atual
    const CHECK = [...(S.checklistItens || []), ...(S.checklistMeu || []).map(it => ({ ...it, meu: true }))].filter(it => (it.text || '').trim());
    const ckKey = it => `${curW}:${it.id}`;
    const checklist = CHECK.map(it => { const i = ckKey(it), l = it.text; const on = !!S.checklist[i]; return { l, meu: !!it.meu, remover: ev => { ev.stopPropagation(); askConfirm('Remover este item do seu checklist?', `“${it.text}” deixa de aparecer para você.`, () => this.setState(s => ({ checklistMeu: (s.checklistMeu || []).filter(x => x.id !== it.id) })), 'Remover'); }, icon: on ? 'check_circle' : 'radio_button_unchecked', fill: on ? 1 : 0, c: on ? 'oklch(var(--tl) 0.14 160)' : 'var(--t4)', txt: on ? 'var(--t3)' : 'var(--t1)', deco: on ? 'line-through' : 'none', onClick: () => this.setState(s => ({ checklist: { ...s.checklist, [i]: !s.checklist[i] } })) }; });
    const ckDone = CHECK.filter(it => S.checklist[ckKey(it)]).length;
    const ckAdicionar = () => {
      const t = (this.state.ckMeuNovo || '').trim();
      if (!t) return;
      if ((this.state.checklistMeu || []).length >= 30) { this.showToast('Seu checklist pode ter no máximo 30 itens'); return; }
      this.setState(s => ({ checklistMeu: [...(s.checklistMeu || []), { id: 'm' + Date.now().toString(36), text: t.slice(0, 200) }], ckMeuNovo: '' }));
    };
    const ck = { done: ckDone, total: CHECK.length, w: (CHECK.length ? ckDone / CHECK.length * 100 : 0) + '%', vazio: CHECK.length === 0,
      novo: S.ckMeuNovo || '', onNovo: e => this.setState({ ckMeuNovo: e.target.value }), onNovoKey: e => { if (e.key === 'Enter') { e.preventDefault(); ckAdicionar(); } }, adicionar: ckAdicionar };
    const quick = [['Chamado', 'Abrir chamado', 'Solicitação ou incidente'], ['Ocorrência', 'Registrar ocorrência', 'Falhas, quedas e alertas'], ['Anotação', 'Nova anotação', 'Observações do turno']].map(([type, l, d], i) => ({ l, d, icon: TYPE[type].icon, ...tone(TYPE[type].hue), delay: (0.1 + i * 0.05) + 's', onClick: () => setRM({ open: true, editId: null, type, title: '', desc: '', prio: 'Média', status: '', at: toLocalDT(new Date()) }) }));
    const prevHand = S.handovers.filter(x => x.week === curW - 1).sort((a, b) => a.at - b.at).pop();
    const prevP = prevHand ? (members.find(m => m.id === prevHand.fromId) || ph) : assign(curW - 1).m;
    const handover = {
      prev: prevP, prevTime: prevHand ? 'Enviada ' + fmtMs(prevHand.at).toLowerCase() : 'Nenhuma passagem registrada', to: nxt.m.first, text: S.handoverText, sent: !!S.handoverSentAt, notSent: !S.handoverSentAt, sentStr: S.handoverSentAt ? hm(new Date(S.handoverSentAt)) : '',
      prevText: prevHand ? prevHand.text : 'A semana anterior não deixou passagem.',
      pending: S.records.filter(r => r.status !== 'Resolvido' && r.type !== 'Anotação').slice(0, 4).map(r => ({ id: r.id, title: r.title, c: `oklch(0.78 0.14 ${PRIO[r.prio]})` })),
      onText: e => this.setState({ handoverText: e.target.value }),
      onSend: () => { if (!S.handoverText.trim()) { this.showToast('Escreva um resumo antes de enviar'); return; } this.setState(s => ({ handoverSentAt: Date.now(), handovers: [...s.handovers.filter(x => x.week !== curW), { id: Date.now(), week: curW, fromId: cur.m.id, toId: nxt.m.id, text: S.handoverText.trim(), at: Date.now() }] })); pushNotif({ icon: 'sync_alt', hue: 158, text: `${cur.m.first} enviou a passagem de plantão da semana ${isoWeek(curW)}`, aud: nxt.m.id, to: 'inicio' }); this.showToast(`Passagem enviada para ${nxt.m.first}`); },
      onEdit: () => this.setState({ handoverSentAt: null }),
    };
    const support = [
      { ...sob, tag: `Reserva da semana · ${sob.phone}`, onCall: () => openLink(telHref(sob.phone)) },
      { name: S.me.name, ini: initials(S.me.name), color: 'oklch(0.85 0.09 30)', color2: 'oklch(0.7 0.14 40)', tag: `Coordenação · ${S.me.phone}`, onCall: () => openLink(telHref(S.me.phone)) },
    ];

    const hrsToSwap = (cur.e - now) / 3600e3;
    const friReminder = { show: role === 'plantonista' && onDuty && S.prefs.friday !== false && hrsToSwap <= 6 && hrsToSwap > 0, text: `Faltam ${Math.floor(hrsToSwap)}h ${p2(Math.floor((hrsToSwap % 1) * 60))}min para entregar o celular do plantão para ${nxt.m.first} (sexta às 17:30).${S.handoverSentAt ? '' : ' Não esqueça de enviar a passagem.'}` };
    const audOk = n => n.aud === 'all' || (isAdmin ? n.aud === 'admin' : n.aud === myId);
    const dynN = [];
    if (friReminder.show) dynN.push({ id: 'fri', icon: 'alarm', hue: 70, text: friReminder.text, read: false, to: 'inicio', dyn: true });
    if (role === 'plantonista' && S.prefs.remind !== false && nxt.m.id === myId && cur.e - now < DAY) dynN.push({ id: 'nx', icon: 'event_upcoming', hue: 158, text: `Você assume o plantão ${wLabel(cur.e)}. Combine a entrega do celular com ${cur.m.first}.`, read: false, to: 'inicio', dyn: true });
    const allN = isColab ? [] : [...dynN, ...S.notifs.filter(audOk)];
    const unread = allN.filter(n => !n.read).length;
    const notifs = allN.slice(0, 12).map(n => ({ icon: n.icon, color: `oklch(var(--tl) 0.13 ${n.hue || 158})`, text: n.text, time: n.dyn ? 'agora' : fmtAgo(n.at), bg: n.read ? 'transparent' : 'rgba(var(--fg),0.04)', dot: !n.read, onClick: () => { if (!n.dyn) this.setState(s => ({ notifs: s.notifs.map(x => x.id === n.id ? { ...x, read: true } : x) })); this.go(n.to || 'dashboard'); } }));

    // relatórios
    const pDays = { '7d': 7, '30d': 30, 'mes': now.getDate(), 'tri': 90 }[S.repPeriod];
    const wFrom = Math.floor((tn - pDays + 1 - 4) / 7);
    const weeksIn = (id, from, to) => { let c = 0; for (let w = from; w <= to; w++) if (assign(w).m.id === id) c++; return c; };
    const rStart = new Date(today.getTime() - (pDays - 1) * DAY), rS = rStart.getTime();
    const inP = S.records.filter(r => tOf(r) >= rS);
    const rowsAll = members.map(m => { const mine = inP.filter(r => r.who === m.name), res = mine.filter(r => r.resolvedAt), avg = avgRes(res); return { m, plantoes: weeksIn(m.id, wFrom, curW), registros: mine.length, chamados: mine.filter(r => r.type === 'Chamado').length, ocorr: mine.filter(r => r.type === 'Ocorrência').length, resolvidos: res.length, tma: avg ? fmtMin(avg) : '—' }; });
    const sel_m = S.repMember === 'all' ? null : Number(S.repMember);
    const rows = rowsAll.filter(r => !sel_m || r.m.id === sel_m);
    const sum = k => rows.reduce((a, r) => a + r[k], 0);
    const scope = sel_m ? inP.filter(r => rows[0] && r.who === rows[0].m.name) : inP;
    const maxCh = Math.max(1, ...rowsAll.map(r => r.registros));
    const fd = d => `${p2(d.getDate())}/${p2(d.getMonth() + 1)}/${d.getFullYear()}`;
    const sysMap = {}; scope.filter(r => r.type === 'Ocorrência').forEach(r => { const k = r.system || 'Não informado'; sysMap[k] = (sysMap[k] || 0) + 1; });
    const sysMax = Math.max(1, ...Object.values(sysMap));
    const avgAll = avgRes(scope);
    const rep = {
      who: sel_m ? (rows[0] ? rows[0].m.name : '—') : 'Toda a equipe', range: `${fd(rStart)} – ${fd(today)}`, periodLabel: PERIODS.find(p => p[0] === S.repPeriod)[1],
      summary: [
        { label: 'Semanas de plantão', v: Math.round(sum('plantoes') * ae) },
        { label: 'Registros', v: Math.round(sum('registros') * ae) },
        { label: 'Ocorrências', v: Math.round(sum('ocorr') * ae) },
        { label: 'Tempo médio para resolver', v: avgAll ? fmtMin(avgAll) : '—' },
      ],
      rows,
      bars: rowsAll.map(r => ({ name: r.m.first, v: r.registros, color: r.m.color, color2: r.m.color2, h: Math.max(4, (r.registros / maxCh) * 150 * ae) + 'px', op: !sel_m || r.m.id === sel_m ? 1 : 0.3 })),
      systems: Object.entries(sysMap).sort((a, b) => b[1] - a[1]).slice(0, 6).map(([name, v]) => ({ name, v, w: (v / sysMax * 100 * ae) + '%' })), hasSystems: Object.keys(sysMap).length > 0, noSystems: Object.keys(sysMap).length === 0,
    };
    const periods = PERIODS.map(([k, label]) => ({ label, onClick: () => { this.setState({ repPeriod: k }); this.startAnim(); }, bg: S.repPeriod === k ? 'rgba(var(--fg),0.1)' : 'transparent', color: S.repPeriod === k ? 'var(--t1)' : 'var(--t2)' }));

    // equipe
    const tq = S.teamQuery.trim().toLowerCase();
    const yearWeeks = {}; for (let w = Math.floor((dayAbs(new Date(now.getFullYear(), 0, 1)) - 4) / 7); w <= curW; w++) { const id = assign(w).m.id; yearWeeks[id] = (yearWeeks[id] || 0) + 1; }
    const maxYW = Math.max(1, ...Object.values(yearWeeks));
    const team = members.filter(m => !tq || (m.name + m.role).toLowerCase().includes(tq)).map((m, i) => {
      const status = statusOf(m);
      const wk = yearWeeks[m.id] || 0;
      return { ...m, status, st: tone(MSTATUS[status]), weeks: wk, hw: (wk / maxYW * 100 * ae) + '%', onVac: () => { openVac(m.id); this.go('ferias'); }, delay: Math.min(i * 0.05, 0.4) + 's', onEdit: () => this.setState({ memModal: { open: true, id: m.id, name: m.name, role: m.role, email: m.email, login: m.login || '', phone: m.phone, level: m.level, hue: m.hue } }) };
    });
    const MM = S.memModal;
    const setMM = patch => this.setState(s => ({ memModal: { ...s.memModal, ...patch } }));
    const memModal = {
      ...MM, editing: !!MM.id, foto: ((members.find(m => m.id === MM.id) || {}).foto) || '', fotoHint: S.fotoEnviando ? 'Enviando a foto…' : 'Aparece na escala e na tela inicial.', fotoBtn: S.fotoEnviando ? 'Enviando…' : 'Escolher foto', heading: MM.id ? 'Editar colaborador' : 'Novo colaborador',
      c: `oklch(0.84 0.1 ${MM.hue})`, c2: `oklch(0.66 0.15 ${MM.hue + 35})`, ini: initials(MM.name || '?'),
      swatches: [[158, 'Verde'], [130, 'Limão'], [175, 'Verde-água'], [205, 'Ciano'], [230, 'Azul'], [265, 'Índigo'], [295, 'Roxo'], [25, 'Coral'], [55, 'Laranja'], [85, 'Dourado']].map(([hu, name]) => { const on = MM.hue === hu; return { name, c: `oklch(0.84 0.1 ${hu})`, c2: `oklch(0.66 0.15 ${hu + 35})`, ring: on ? 'var(--t1)' : 'transparent', shadow: on ? `0 0 0 3px oklch(0.74 0.13 ${hu} / 0.35)` : 'none', onClick: () => setMM({ hue: hu }) }; }),
      fields: [['name', 'Nome completo', 'Ex.: Ana Ribeiro'], ['role', 'Cargo', 'Ex.: Analista de Suporte'], ['email', 'E-mail', 'nome@empresa.com.br'], ['login', 'Usuário de login', 'Ex.: ana.ribeiro'], ['phone', 'Telefone', '(11) 90000-0000']].map(([k, label, ph]) => ({ label, ph, value: MM[k], onChange: e => setMM({ [k]: e.target.value }) })),
    };
    const teamStats = [
      { label: 'Colaboradores', v: members.length, c: 'oklch(0.78 0.13 158)' },
      { label: 'No rodízio', v: order.length, c: 'oklch(0.8 0.14 160)' },
      { label: 'De férias hoje', v: members.filter(m => vacDay(m.id, tn)).length, c: 'oklch(0.78 0.13 55)' },
    ];

    // perfil
    const setMem = patch => this.setState(s => ({ members: s.members.map(m => m.id === myM.id ? { ...m, ...patch, ...(patch.name ? { ini: initials(patch.name) } : {}) } : m) }));
    const setMe = patch => this.setState(s => ({ me: { ...s.me, ...patch } }));
    const profileFields = !isAdmin ? [['name', 'Nome completo'], ['email', 'E-mail corporativo'], ['phone', 'Telefone'], ['role', 'Cargo']].map(([k, label]) => ({ label, value: myM[k], onChange: e => setMem({ [k]: e.target.value }) })) : [['name', 'Nome completo'], ['email', 'E-mail corporativo'], ['phone', 'Telefone'], ['ramal', 'Ramal'], ['role', 'Cargo'], ['dept', 'Departamento']].map(([k, label]) => ({ label, value: S.me[k], onChange: e => setMe({ [k]: e.target.value }) }));
    const sw = on => ({ track: on ? 'linear-gradient(135deg, oklch(0.6 0.15 158), oklch(0.52 0.12 172))' : 'rgba(var(--fg),0.12)', x: on ? '21px' : '3px' });
    const PREFS = [['email', 'Notificações por e-mail', 'Mudanças na escala, trocas e férias'], ['push', 'Notificações no navegador', 'Alertas em tempo real enquanto o portal está aberto'], ['friday', 'Lembrete de entrega na sexta', 'Avisar 6 horas antes da troca das 17:30'], ['remind', 'Lembrete de início', 'Avisar 24 horas antes da sua semana começar'], ['weekly', 'Resumo semanal', 'Receber o resumo da semana toda sexta após a troca']];
    const prefs = PREFS.map(([k, l, d]) => ({ l, d, ...sw(S.prefs[k]), onClick: () => { const on = !S.prefs[k]; this.setState(s => ({ prefs: { ...s.prefs, [k]: on } })); this.showToast(`${l} ${on ? 'ativado' : 'desativado'}`); } }));

    return {
      ambientGlow: this.props.ambientGlow ?? true,
      isMobile, isDesktop, overlayOpen: isMobile && S.menuOpen,
      ...(S.w < 600 ? { calGap: '3px', calHeadPad: '0 6px', calWdSize: '10px', calWkPad: '8px 6px', calCellH: '40px', calCellR: '8px', calCellPad: '3px', calNumJust: 'center', calNumSize: '12px', calLblSize: '0px', calChk: '13px' } : { calGap: '6px', calHeadPad: '0 10px', calWdSize: '12px', calWkPad: '10px', calCellH: '54px', calCellR: '10px', calCellPad: '6px', calNumJust: 'space-between', calNumSize: '13px', calLblSize: '10px', calChk: '18px' }),
      sidebarTransform: isMobile && !S.menuOpen ? 'translateX(-105%)' : 'translateX(0)',
      mainLeft: isMobile ? '0px' : collapsed ? '80px' : '264px',
      sideW: collapsed ? '80px' : '264px', sidePad: collapsed ? '22px 14px 16px' : '22px 16px 16px', logoPad: collapsed ? '0 7px 26px' : '0 8px 22px',
      sideOpen: !collapsed, sideClosed: collapsed, canCollapse: !isMobile, navJustify: collapsed ? 'center' : 'flex-start', indLeft: collapsed ? '-14px' : '-16px',
      userPad: collapsed ? '6px 0' : '10px', userBd: collapsed ? 'transparent' : 'rgba(var(--fg),0.06)', userBg: collapsed ? 'transparent' : 'rgba(var(--fg),0.02)',
      sideToggleIcon: collapsed ? 'chevron_right' : 'chevron_left', toggleLeft: collapsed ? '66px' : '250px', sideToggleTitle: collapsed ? 'Expandir menu' : 'Recolher menu',
      toggleSide: () => { const c = !S.collapsed; this.setState({ collapsed: c }); try { localStorage.setItem('ep-side-collapsed', c ? '1' : '0'); } catch (e) {} }, headerPad: isMobile ? '12px 16px' : '16px 32px', pagePad: isMobile ? '18px 16px 16px' : '28px 32px 18px',
      heroCols: S.w < 1100 ? '1fr' : 'minmax(0,1.45fr) minmax(0,1fr)', twoCols: S.w < 1100 ? '1fr' : 'minmax(0,1.55fr) minmax(0,1fr)', escalaCols: S.w < 1280 ? '1fr' : 'minmax(0,1fr) 340px',
      themeIcon: theme === 'dark' ? 'light_mode' : 'dark_mode', toggleTheme: () => this.setState({ theme: theme === 'dark' ? 'light' : 'dark' }),
      ...(() => {
        const L = S.login, loggedIn = S.loggedIn ?? !(this.props.requireLogin ?? true);
        const setL = p => this.setState(s => ({ login: { ...s.login, ...p } }));
        const attempt = (email, pwd) => {
          if (!email.trim() || !pwd) { setL({ error: 'Informe usuário e senha para continuar.' }); return; }
          setL({ loading: true, error: '' });
          window.EscalaAPI.req('POST', '/api/entrar', { email: email.trim(), senha: pwd, lembrar: !!L.remember })
            .then(r => { this.setState(s => ({ login: { ...s.login, loading: false, pwd: '', error: '' } })); this.entrarCom(r); })
            .catch(e => setL({ loading: false, error: e.message || 'Não foi possível entrar.' }));
        };
        return {
          showLanding: !loggedIn && !S.booting && !!S.landing, showLogin: !loggedIn && !S.booting && !S.landing, showApp: loggedIn, isNarrowLogin: S.w < 980, loginOuterPad: isMobile ? '12px' : '24px',
          login: { ...L, error: L.error || false, bd: L.error ? 'oklch(0.65 0.17 25 / 0.6)' : 'rgba(var(--fg),0.1)', pwdType: L.show ? 'text' : 'password', eye: L.show ? 'visibility_off' : 'visibility', btn: L.loading ? 'Entrando…' : 'Entrar', ckBg: L.remember ? 'oklch(0.62 0.17 158)' : 'transparent', ckBd: L.remember ? 'oklch(0.62 0.17 158)' : 'rgba(var(--fg),0.25)', ckOp: L.remember ? 1 : 0 },
          onLoginEmail: e => setL({ email: e.target.value, error: '' }), onLoginPwd: e => setL({ pwd: e.target.value, error: '' }),
          togglePwd: () => setL({ show: !L.show }), toggleRemember: () => setL({ remember: !L.remember }),
          doLogin: e => { e.preventDefault(); if (!L.loading) attempt(L.email, L.pwd); },
          publicView: () => this.carregarPublico(false, 'escala'),
          goLogin: () => { if (this.paginaDaUrl() !== 'login') history.pushState(null, '', window.EscalaAPI.url('login')); this.setState({ landing: false }); },
          goLanding: () => { if (this.paginaDaUrl()) history.pushState(null, '', window.EscalaAPI.url('')); this.setState({ landing: true }); },
          loginGrid: S.w < 900 ? '1fr' : 'minmax(0, 1fr) minmax(0, 1fr)', loginCardPad: S.w < 900 ? '16px 0' : '8px 0 10px',
          landPad: isMobile ? '16px' : '20px 40px 14px', landCardPad: isMobile ? '24px' : 'clamp(22px, 3.8vh, 40px) 44px',
          duty0: (() => {
            const has = !!cur.m.id;
            const quando = d => { const diff = Math.round((mid(d) - today) / DAY), hh = hm(d); return diff === 0 ? `hoje às ${hh}` : diff === 1 ? `amanhã às ${hh}` : `${WDS[d.getDay()].toLowerCase()}, ${dm(d)} às ${hh}`; };
            return {
              has, none: !has, name: cur.m.name, ini: cur.m.ini, foto: cur.m.foto || '', color: cur.m.color, color2: cur.m.color2, phone: DUTY_PHONE,
              role: [cur.m.role, cur.m.level].filter(x => x && x !== '-').join(' · '),
              ate: quando(cur.e), proximo: nxt.m.id ? nxt.m.name : '—', isSub: !!cur.isSub, subText: cur.subText,
              avSize: isMobile ? '72px' : '104px', iniSize: isMobile ? '24px' : '34px', nameSize: isMobile ? '34px' : '56px', phoneSize: isMobile ? '26px' : '40px',
              semCols: S.w < 760 ? 'repeat(2, minmax(0, 1fr))' : 'repeat(4, minmax(0, 1fr))',
              semanas: [1, 2, 3, 4].map(k => {
                const w = curW + k, a = assign(w), cobre = a.isSub && !a.manual && a.orig;
                const t = cobre ? { tag: `Cobrindo as férias de ${a.orig.first}`, hue: 55 } : k === 1 ? { tag: `Começa ${quando(cur.e)}`, hue: 160 } : { tag: `Semana ${isoWeek(w)}`, hue: null };
                return { name: a.m.name, ini: a.m.ini, foto: a.m.foto || '', color: a.m.color, color2: a.m.color2, range: wRange(w), tag: t.tag,
                  tagBg: t.hue == null ? 'rgba(var(--fg),0.05)' : `oklch(0.74 0.13 ${t.hue} / 0.13)`, tagC: t.hue == null ? 'var(--t3)' : `oklch(var(--tl) 0.12 ${t.hue})`,
                  bd: k === 1 ? 'oklch(0.72 0.15 158 / 0.35)' : 'rgba(var(--fg),0.07)' };
              }),
              onCall: () => openLink(telHref(DUTY_PHONE)), onWa: () => openLink(waHref(DUTY_PHONE), true),
            };
          })(),
          logout: () => askConfirm('Sair da conta?', 'Você volta para a tela inicial.', () => { this.sair(); }, 'Sair', 'ok'),
        };
      })(),
      gsRef: this.gsRef, gs: (() => {
        const q = S.gsQ.trim().toLowerCase(), norm = t => (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''), nq = norm(q);
        const hit = (...f) => f.some(x => norm(x).includes(nq));
        const done = () => this.setState({ gsQ: '', gsFocus: false, gsIdx: 0 });
        const pages = nav.filter(n => hit(n.label)).map(n => ({ icon: n.icon, ini: '', title: n.label, sub: 'Abrir página', ibg: 'rgba(var(--fg),0.06)', ic: 'var(--t2)', act: () => { done(); n.onClick(); } }));
        const people = members.filter(m => hit(m.name, m.role, m.email, m.phone)).map(m => ({ icon: '', ini: m.ini, title: m.name, sub: `${statusOf(m)} · ${m.phone}`, ibg: `linear-gradient(135deg, ${m.color}, ${m.color2})`, ic: '#0C0E14', act: () => { done(); if (isAdmin) { this.setState({ teamQuery: m.name }); this.go('equipe'); } else this.go('escala'); } }));
        const recsF = isColab ? [] : S.records.filter(r => hit(r.id, r.title, r.who, r.desc, r.requester, r.system, r.ticket)).slice(0, 6).map(r => { const t = tone(TYPE[r.type].hue); return { icon: TYPE[r.type].icon, ini: '', title: `${r.id} · ${r.title}`, sub: `${r.type} · ${r.status} · ${r.who}`, ibg: t.bg, ic: t.c, act: () => { done(); this.setState({ recTab: 'Todos', recQuery: '', openRec: r.id }); this.go('registros'); } }; });
        const groups = q ? [['PÁGINAS', pages], ['PESSOAS', people], ['REGISTROS', recsF]].filter(g => g[1].length) : [];
        const flat = groups.flatMap(g => g[1]); const idx = Math.min(S.gsIdx, Math.max(0, flat.length - 1));
        let k = 0;
        return {
          q: S.gsQ, hasQ: !!q, noQ: !q, open: S.gsFocus && !!q, empty: !!q && !flat.length,
          bd: S.gsFocus ? 'oklch(0.72 0.15 158 / 0.6)' : 'rgba(var(--fg),0.08)', ring: S.gsFocus ? '0 0 0 3px oklch(0.72 0.15 158 / 0.15)' : 'none',
          groups: groups.map(([label, items]) => ({ label, items: items.map(it => { const on = k++ === idx; return { ...it, bg: on ? 'rgba(var(--fg),0.07)' : 'transparent', onPick: ev => { ev.preventDefault(); it.act(); } }; }) })),
          onChange: ev => this.setState({ gsQ: ev.target.value, gsIdx: 0 }), onFocus: () => this.setState({ gsFocus: true }), onBlur: () => setTimeout(() => this.setState({ gsFocus: false }), 120),
          clear: ev => { ev.preventDefault(); this.setState({ gsQ: '', gsIdx: 0 }); },
          onKey: ev => { if (ev.key === 'ArrowDown') { ev.preventDefault(); this.setState({ gsIdx: Math.min(idx + 1, flat.length - 1) }); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); this.setState({ gsIdx: Math.max(idx - 1, 0) }); } else if (ev.key === 'Enter' && flat[idx]) { flat[idx].act(); ev.target.blur(); } else if (ev.key === 'Escape') { this.setState({ gsQ: '' }); ev.target.blur(); } },
        };
      })(),
      rodape: { ano: new Date().getFullYear(), selo: ((window.ESCALA && window.ESCALA.base) || '') + '/assets/images/selo-quanthum.png', alinha: S.w < 720 ? 'center' : 'space-between', pad: isMobile ? '22px 0 0' : '28px 0 0' },
      logoUnimed: ((window.ESCALA && window.ESCALA.base) || '') + '/assets/images/unimed-simbolo.png',
      isInicio: page === 'inicio', isConsulta: page === 'consulta', isColab, canSwap: role === 'plantonista', consultaPad: isMobile ? '22px' : '34px',
      callSel: () => openLink(telHref(sel.m.phone)), openTicket: () => this.showToast('Abrindo o portal de chamados…'),
      whenCall: [
        { icon: 'cloud_off', c: 'oklch(0.8 0.14 25)', l: 'Sistemas fora do ar', d: 'ERP, e-mail, servidores ou aplicações críticas indisponíveis' },
        { icon: 'wifi_off', c: 'oklch(var(--tl) 0.12 70)', l: 'Falha de rede ou internet', d: 'Queda de link, VPN ou rede em um setor ou filial' },
        { icon: 'gpp_maybe', c: 'oklch(0.8 0.13 55)', l: 'Incidente de segurança', d: 'Suspeita de invasão, vírus ou acesso indevido' },
      ], duty, checklist, ck, quick, handover, myUpcoming, support,
      nav, crumb: CRUMB[page], pageTitle: TITLES[page], clock,
      isDashboard: page === 'dashboard', isEscala: page === 'escala', isRegistros: page === 'registros', isRelatorios: page === 'relatorios', isEquipe: page === 'equipe', isPerfil: page === 'perfil',
      openMenu: () => this.setState({ menuOpen: true }), closeMenu: () => this.setState({ menuOpen: false }),
      notifOpen: S.notifOpen, toggleNotif: () => this.setState(s => ({ notifOpen: !s.notifOpen })),
      notifs, hasUnread: unread > 0, noNotifs: allN.length === 0, notifHead: unread ? `${unread} nova${unread > 1 ? 's' : ''}` : 'Tudo lido', markAllRead: () => this.setState(s => ({ notifs: s.notifs.map(n => audOk(n) ? { ...n, read: true } : n) })),
      isSolic: page === 'solicitacoes', reqTabs, reqPage, reqPageEmpty: reqPage.length === 0, reqEmptyText, hasPendBanner: isAdmin && pendN > 0, pendBanner: `${pendN} solicitaç${pendN > 1 ? 'ões' : 'ão'} aguardando aprovação`, goSolic: () => this.go('solicitacoes'),
      friReminder, reqMine,  hasReqMine: role === 'plantonista' && reqMine.length > 0, isPlant: role === 'plantonista', openVacReq, reqModal, submitReq, closeReq: () => setRQ({ open: false }),
      onRqA: e => setRQ({ weekA: e.target.value }), onRqB: e => setRQ({ weekB: e.target.value }), onRqStart: e => setRQ({ start: e.target.value }), onRqEnd: e => setRQ({ end: e.target.value }), onRqNote: e => setRQ({ note: e.target.value }),
      confirm: S.confirm, confirmNo: () => this.setState({ confirm: null }), confirmBackdrop: e => { if (e.target === e.currentTarget) this.setState({ confirm: null }); }, confirmYes: () => { const f = this.confirmYes; this.confirmYes = null; this.setState({ confirm: null }); if (f) f(); },
      isPass, notPass: !isPass, passList, passEmpty: isPass && passList.length === 0, recWeek: S.recWeek, recWeekOpts, onRecWeek: e => this.setState({ recWeek: e.target.value }),
      printEscala: () => window.print(),
      goRegistros: () => this.go('registros'), goEscala: () => this.go('escala'),
      cur: curV, nxt: nxtV, sob, kpis, chart, donut, donutTotal: Math.round(dSum * ae), activities, upcoming,
      dutyPhone: DUTY_PHONE, callOn: () => openLink(telHref(DUTY_PHONE)), msgOn: () => openLink(waHref(DUTY_PHONE), true),
      cal, sel, queue, vacList, vacEmpty: vacList.length === 0, canEdit,
      applyOpts: [['one', 'Só esta semana'], ['all', 'Esta e as próximas']].map(([k, l]) => ({ l, bg: S.applyMode === k ? 'rgba(var(--fg),0.1)' : 'transparent', color: S.applyMode === k ? 'var(--t1)' : 'var(--t3)', onClick: () => this.setState({ applyMode: k }) })),
      applyHint: allMode ? 'A troca muda o rodízio daqui em diante.' : 'Só esta semana muda. As outras continuam iguais.',
      canReset: S.rotations.length > 1 || Object.keys(S.overrides).length > 0, resetRot: () => askConfirm('Restaurar rodízio original?', 'Todas as trocas e mudanças de ordem feitas pela coordenação serão desfeitas.', () => { const b0 = segs[0] || ROT0, ids = b0.order.filter(id => members.some(m => m.id === id)); members.forEach(m => { if (!ids.includes(m.id)) ids.push(m.id); }); this.setState({ rotations: [{ from: -99999, anchor: b0.anchor, order: ids }], overrides: {} }); this.showToast('Rodízio original restaurado'); }, 'Restaurar'),
      onVacMember: e => setVF({ memberId: e.target.value }), onVacStart: e => setVF({ start: e.target.value }), onVacEnd: e => setVF({ end: e.target.value }),
      saveVac: () => {
        if (!VF.start || !VF.end) { this.showToast('Informe início e fim das férias'); return; }
        const st = absOf(VF.start), en = absOf(VF.end);
        if (en < st) { this.showToast('A data final deve ser depois da inicial'); return; }
        const vfId = Number(VF.memberId && members.some(x => String(x.id) === String(VF.memberId)) ? VF.memberId : (members[0] || {}).id); if (!vfId) { this.showToast('Cadastre um colaborador primeiro'); return; } const m = members.find(x => x.id === vfId);
        this.setState(s => ({ vacations: [...s.vacations, { id: Date.now(), memberId: vfId, start: st, end: en }], vacForm: { ...s.vacForm, open: false } }));
        this.showToast(`Férias de ${m ? m.first : ''} registradas. A escala foi ajustada.`);
      },
      prevMonth: () => this.setState(s => ({ monthOffset: s.monthOffset - 1 })), nextMonth: () => this.setState(s => ({ monthOffset: s.monthOffset + 1 })), thisMonth: () => this.setState({ monthOffset: 0, selWeek: null }),
      requestSwap: openSwapReq,
      recTabs, recs, recEmpty: recs.length === 0, recQuery: S.recQuery, onRecQuery: e => this.setState({ recQuery: e.target.value }),
      prioOpts: Object.keys(PRIO).reverse(), recModal, openRecModal: () => setRM({ open: true, editId: null, title: '', desc: '', prio: 'Média', status: '', requester: '', ticket: '', system: '', startAt: '', at: toLocalDT(new Date()) }), closeRecModal: () => setRM({ open: false }),
      onRecTitle: e => setRM({ title: e.target.value }), onRecPrio: e => setRM({ prio: e.target.value }), onRecStatus: e => setRM({ status: e.target.value }), onRecDesc: e => setRM({ desc: e.target.value }), onRecAt: e => setRM({ at: e.target.value }), recNow: () => setRM({ at: toLocalDT(new Date()) }), onRecRequester: e => setRM({ requester: e.target.value }), onRecTicket: e => setRM({ ticket: e.target.value }), onRecSystem: e => setRM({ system: e.target.value }), onRecStart: e => setRM({ startAt: e.target.value }),
      saveRec: () => {
        if (!RM.title.trim()) { this.showToast('Informe um título para o registro'); return; }
        const PRE = { 'Chamado': 'CH', 'Ocorrência': 'OC', 'Anotação': 'AN' };
        if (!RM.at) { this.showToast('Informe a data e hora do registro'); return; }
        const extra = RM.type === 'Chamado' ? { requester: (RM.requester || '').trim(), ticket: (RM.ticket || '').trim(), system: '', startAt: '' } : RM.type === 'Ocorrência' ? { system: (RM.system || '').trim(), startAt: RM.startAt || '', requester: '', ticket: '' } : { requester: '', ticket: '', system: '', startAt: '' };
        extra.at = RM.at;
        const stSel = recModal.statusSel;
        if (RM.editId) { const newId = PRE[RM.type] + RM.editId.slice(2); this.setState(s => ({ openRec: newId, records: s.records.map(x => x.id === RM.editId ? { ...x, id: newId, status: stSel, resolvedAt: stSel === 'Resolvido' ? (x.resolvedAt || Date.now()) : null, type: RM.type, title: RM.title.trim(), prio: RM.type === 'Anotação' ? 'Baixa' : RM.prio, desc: RM.desc.trim() || 'Sem descrição.', ...extra, log: [...(x.log || []), { at: Date.now(), who: actor(), text: 'Registro editado' }, ...(x.status !== stSel ? [{ at: Date.now(), who: actor(), text: `Status alterado para ${stSel}` }] : [])] } : x), recModal: { ...s.recModal, open: false, editId: null } })); this.showToast(`${newId} atualizado`); return; }
        const pre = { 'Chamado': 'CH', 'Ocorrência': 'OC', 'Anotação': 'AN' }[RM.type];
        const nums = S.records.filter(x => x.id.startsWith(pre)).map(x => +x.id.split('-')[1] || 0); const id = `${pre}-${String(Math.max(0, ...nums) + 1).padStart(4, '0')}`;
        this.setState(s => ({ records: [{ id, ...extra, type: RM.type, title: RM.title.trim(), prio: RM.type === 'Anotação' ? 'Baixa' : RM.prio, status: stSel, who: me.name, resolvedAt: stSel === 'Resolvido' ? Date.now() : null, log: [{ at: Date.now(), who: me.name, text: 'Registro criado' }, ...(stSel !== recStOpts[0] ? [{ at: Date.now(), who: me.name, text: `Status: ${stSel}` }] : [])], desc: RM.desc.trim() || 'Sem descrição.' }, ...s.records], recModal: { ...s.recModal, open: false }, recTab: 'Todos', openRec: id }));
        this.showToast(`${id} registrado`);
      },
      periods, repMember: S.repMember, memberOpts: members.map(m => ({ v: String(m.id), l: m.name })), onRepMember: e => { this.setState({ repMember: e.target.value }); this.startAnim(); }, rep,
      printReport: () => window.print(),
      exportCsv: () => {
        const head = 'Colaborador;Semanas;Registros;Chamados;Ocorrências;Resolvidos;Tempo médio para resolver';
        const csv = [head, ...rows.map(r => [r.m.name, r.plantoes, r.registros, r.chamados, r.ocorr, r.resolvidos, r.tma].join(';'))].join('\n');
        const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' })); a.download = `relatorio-plantao-${S.repPeriod}.csv`; a.click();
        this.showToast('Relatório exportado em CSV');
      },
      team, teamStats, teamQuery: S.teamQuery, onTeamQuery: e => this.setState({ teamQuery: e.target.value }),
      memModal, openAddMember: () => this.setState({ memModal: { open: true, id: null, name: '', role: '', email: '', login: '', phone: '', level: 'N2', hue: 158 } }),
      closeMemModal: () => setMM({ open: false }), onMemLevel: e => setMM({ level: e.target.value }),
      saveMember: () => {
        if (!MM.name.trim()) { this.showToast('Informe o nome do colaborador'); return; }
        const data = { name: MM.name.trim(), ini: initials(MM.name), role: MM.role.trim() || 'Analista de TI', email: MM.email.trim(), login: (MM.login || '').trim().toLowerCase() || MM.email.trim().toLowerCase().split('@')[0], phone: MM.phone.trim(), level: MM.level, hue: MM.hue };
        if (MM.id) this.setState(s => ({ members: s.members.map(m => m.id === MM.id ? { ...m, ...data } : m), memModal: { ...s.memModal, open: false } }));
        else this.setState(s => { const id = Math.max(0, ...s.members.map(m => m.id)) + 1; const g = segFor(curW + 1), o = ordOf(g).map(m => m.id), i0 = o.length ? md(curW + 1 - g.anchor, o.length) : 0; const ord = [...o.slice(i0), ...o.slice(0, i0), id]; return { members: [...s.members, { id, ...data }], rotations: [...s.rotations.filter(r => r.from < curW + 1), { from: curW + 1, anchor: curW + 1, order: ord }], memModal: { ...s.memModal, open: false } }; });
        this.showToast(MM.id ? 'Colaborador atualizado' : `${data.name} adicionado à equipe`);
      },
      removeMember: () => { const id = MM.id; askConfirm(`Remover ${MM.name}?`, 'A pessoa sai da equipe e do rodízio. Férias, trocas e solicitações dela também serão apagadas.', () => { this.setState(s => ({ members: s.members.filter(m => m.id !== id), vacations: s.vacations.filter(v => v.memberId !== id), overrides: Object.fromEntries(Object.entries(s.overrides).filter(([, v]) => v !== id)), rotations: s.rotations.map(r => ({ ...r, order: r.order.filter(x => x !== id) })), requests: s.requests.filter(r => r.byId !== id && r.withId !== id), memModal: { ...s.memModal, open: false } })); this.showToast('Colaborador removido'); }, 'Remover'); },
      me, meStats: isAdmin ? [{ v: String(members.length), l: 'Colaboradores' }, { v: String(S.records.filter(r => tOf(r) >= new Date(now.getFullYear(), now.getMonth(), 1).getTime()).length), l: 'Registros no mês' }, { v: String(pendingReq.length), l: 'Solicitações pendentes' }] : [{ v: String(yearWeeks[myM.id] || 0), l: `Semanas em ${now.getFullYear()}` }, { v: myUpcoming[0] ? myUpcoming[0].when.replace('Semana ', 'Sem. ') : '—', l: 'Próxima semana' }, { v: String(S.records.filter(r => r.who === myM.name).length), l: 'Registros feitos' }],
      onMemFoto: e => this.enviarFoto(MM.id, e),
      removeMemFoto: () => this.removerFoto(MM.id),
      onMyFoto: e => this.enviarFoto(myM.id, e),
      removeMyFoto: () => this.removerFoto(myM.id),
      myFotoHas: !!(role === 'plantonista' && myM.foto),
      isLanc: page === 'lancamentos',
      lan: (() => {
        const hojeIso = (() => { const d = new Date(now); return `${d.getFullYear()}-${p2(d.getMonth() + 1)}-${p2(d.getDate())}`; })();
        const LF = { data: hojeIso, inicio: '', fim: '', desc: '', arquivos: [], editId: null, membroId: '', ...(S.lf || {}) };
        const setLF = p => this.setState(s => ({ lf: { data: hojeIso, inicio: '', fim: '', desc: '', arquivos: [], editId: null, membroId: '', ...(s.lf || {}), ...p } }));
        const semana = S.lfW == null ? curW : S.lfW;
        const iniSem = fromAbs(semana * 7 + 4), fimSem = fromAbs(semana * 7 + 11);
        const minutos = l => {
          if (!l.inicio || !l.fim) return 0;
          const [a, b] = l.inicio.split(':').map(Number), [c, d] = l.fim.split(':').map(Number);
          let m = (c * 60 + d) - (a * 60 + b); if (m < 0) m += 1440; // passou da meia-noite
          return m;
        };
        const horas = m => m ? `${Math.floor(m / 60)}h${m % 60 ? p2(m % 60) : ''}` : '0h';
        const semanaDe = l => weekOfT(new Date(`${l.data}T${l.inicio || '12:00'}`).getTime());
        const pessoa = isAdmin ? String(S.lfPessoa || '') : String(myId);
        const daPessoa = (S.entries || []).filter(l => !pessoa || String(l.membroId) === pessoa);
        const daSemana = daPessoa.filter(l => semanaDe(l) === semana).sort((x, y) => (x.data + (x.inicio || '')).localeCompare(y.data + (y.inicio || '')));
        const totalMin = daSemana.reduce((s, l) => s + minutos(l), 0);
        const base = (window.ESCALA && window.ESCALA.base) || '';
        const DIAS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        const kb = n => n >= 1048576 ? `${(n / 1048576).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(n / 1024))} KB`;
        const itens = daSemana.map(l => {
          const m = members.find(x => x.id === l.membroId) || ph, d = new Date(`${l.data}T12:00`), mins = minutos(l);
          return {
            id: l.id, m, mostrarPessoa: isAdmin && !pessoa,
            dia: `${DIAS[d.getDay()]}, ${dm(d)}`,
            hora: l.inicio ? `${l.inicio}${l.fim ? ' – ' + l.fim : ''}` : 'Sem horário',
            dur: mins ? horas(mins) : '', temDur: mins > 0,
            desc: l.desc, editando: LF.editId === l.id,
            borda: LF.editId === l.id ? 'oklch(0.72 0.15 158 / 0.55)' : 'rgba(var(--fg),0.07)',
            anexos: (l.anexos || []).map(a => ({
              nome: a.nome, tam: kb(a.tam || 0), icon: a.tipo === 'application/pdf' ? 'picture_as_pdf' : 'image',
              url: `${base}/api/lancamentos/${encodeURIComponent(l.id)}/anexos/${encodeURIComponent(a.id)}`,
              remover: () => askConfirm('Remover este anexo?', `“${a.nome}” será apagado.`, () => this.removerAnexoLanc(l.id, a.id), 'Remover'),
            })),
            temAnexos: (l.anexos || []).length > 0,
            onAnexo: e => this.anexarLanc(l.id, e),
            editar: () => { setLF({ editId: l.id, data: l.data, inicio: l.inicio || '', fim: l.fim || '', desc: l.desc || '', membroId: String(l.membroId), arquivos: [] }); if (S.w < 1100) window.scrollTo({ top: 0, behavior: 'smooth' }); },
            remover: () => askConfirm('Remover este lançamento?', `${DIAS[d.getDay()]}, ${dm(d)} · ${(l.desc || '').slice(0, 80)}${(l.anexos || []).length ? ' (os anexos também serão apagados)' : ''}`, () => this.removerLanc(l.id), 'Remover'),
          };
        });
        const prevMin = minutos(LF);
        const pessoaOpts = [{ v: '', l: 'Todas as pessoas' }, ...members.map(m => ({ v: String(m.id), l: m.name }))];
        return {
          cols: S.w < 1100 ? '1fr' : 'minmax(0, 1fr) 380px', isAdmin,
          semana: `Semana ${isoWeek(semana)}`, periodo: `Sex ${dm(iniSem)} a Sex ${dm(fimSem)}`, ehAtual: semana === curW, naoAtual: semana !== curW,
          anterior: () => this.setState({ lfW: semana - 1 }), proxima: () => this.setState({ lfW: semana + 1 }), atual: () => this.setState({ lfW: null }),
          total: horas(totalMin), qtd: `${itens.length} lançamento${itens.length === 1 ? '' : 's'}`,
          itens, vazio: itens.length === 0,
          vazioTexto: semana === curW ? 'Nenhum lançamento nesta semana ainda. Use o formulário para registrar o que você fez.' : 'Nenhum lançamento nesta semana.',
          pessoa, pessoaOpts, onPessoa: e => this.setState({ lfPessoa: e.target.value }),
          form: {
            titulo: LF.editId != null ? 'Editar lançamento' : 'Novo lançamento', editando: LF.editId != null,
            membroId: LF.membroId, data: LF.data, inicio: LF.inicio, fim: LF.fim, desc: LF.desc,
            dur: prevMin ? `Duração: ${horas(prevMin)}${LF.fim && LF.inicio && LF.fim < LF.inicio ? ' (passou da meia-noite)' : ''}` : '', temDur: prevMin > 0,
            onMembro: e => setLF({ membroId: e.target.value }), onData: e => setLF({ data: e.target.value }),
            onInicio: e => setLF({ inicio: e.target.value }), onFim: e => setLF({ fim: e.target.value }), onDesc: e => setLF({ desc: e.target.value }),
            onArquivos: e => { const novos = Array.from(e.target.files || []); e.target.value = ''; setLF({ arquivos: [...(LF.arquivos || []), ...novos].slice(0, 6) }); },
            arquivos: (LF.arquivos || []).map((f, i) => ({ nome: f.name, tam: kb(f.size), icon: f.type === 'application/pdf' ? 'picture_as_pdf' : 'image', remover: () => setLF({ arquivos: (LF.arquivos || []).filter((_, j) => j !== i) }) })),
            temArquivos: (LF.arquivos || []).length > 0,
            salvar: () => this.salvarLanc(), enviando: !!S.lfEnviando, botao: S.lfEnviando ? 'Salvando…' : (LF.editId != null ? 'Salvar alterações' : 'Salvar lançamento'),
            cancelar: () => setLF({ editId: null, inicio: '', fim: '', desc: '', arquivos: [] }),
            pessoaOpts: [{ v: '', l: 'Escolha a pessoa…' }, ...members.map(m => ({ v: String(m.id), l: m.name }))],
          },
        };
      })(),
      isFerias: page === 'ferias',
      fer: (() => {
        const statusV = v => tn > v.end ? 'Concluída' : tn >= v.start ? 'Em andamento' : 'Programada';
        const corV = { 'Em andamento': 55, 'Programada': 265, 'Concluída': 230 };
        // semanas de plantão em que alguém cobre essa pessoa por causa das férias
        const cobertura = v => {
          const out = [];
          for (let w = Math.floor((v.start - 11) / 7); w <= Math.ceil((v.end - 4) / 7); w++) {
            const a = assign(w);
            if (a.isSub && !a.manual && a.orig && a.orig.id === v.memberId) out.push(`sem. ${isoWeek(w)} com ${a.m.first}`);
          }
          return out.length ? 'Cobertura: ' + out.join(' · ') : 'Não cai em semana de plantão dessa pessoa';
        };
        const item = v => {
          const m = members.find(x => x.id === v.memberId) || ph, status = statusV(v), dias = v.end - v.start + 1;
          return { m, status, st: tone(corV[status]), range: `${dm(fromAbs(v.start))} a ${dm(fromAbs(v.end))}/${fromAbs(v.end).getFullYear()}`, dias: `${dias} dia${dias > 1 ? 's' : ''}`, cobre: cobertura(v),
            remove: () => askConfirm(`Remover as férias de ${m.first}?`, `Período ${dm(fromAbs(v.start))} a ${dm(fromAbs(v.end))}. A escala volta a contar com ${m.first} nessas semanas.`, () => { this.setState(s => ({ vacations: s.vacations.filter(x => x.id !== v.id) })); this.showToast('Férias removidas'); }, 'Remover') };
        };
        const visiveis = S.vacations.filter(v => isAdmin || v.memberId === myId);
        const atuais = visiveis.filter(v => v.end >= tn).sort((a, b) => a.start - b.start).map(item);
        const antigas = visiveis.filter(v => v.end < tn).sort((a, b) => b.start - a.start).slice(0, 8).map(item);
        const pend = S.requests.filter(r => r.kind === 'vac' && r.status === 'pending');
        const meus = S.requests.filter(r => r.kind === 'vac' && r.byId === myId).sort((a, b) => b.at - a.at).slice(0, 6).map(reqView);
        const VFm = VF.memberId && members.some(m => String(m.id) === String(VF.memberId)) ? VF.memberId : (members[0] ? String(members[0].id) : '');
        const prevDias = VF.start && VF.end && absOf(VF.end) >= absOf(VF.start) ? absOf(VF.end) - absOf(VF.start) + 1 : 0;
        return {
          cols: S.w < 1100 ? '1fr' : 'minmax(0, 1fr) 380px',
          stats: [
            { label: 'De férias hoje', v: visiveis.filter(v => statusV(v) === 'Em andamento').length, c: 'oklch(0.78 0.13 55)' },
            { label: 'Programadas', v: visiveis.filter(v => statusV(v) === 'Programada').length, c: 'oklch(0.78 0.13 265)' },
            ...(isAdmin ? [{ label: 'Pedidos aguardando', v: pend.length, c: 'oklch(0.8 0.14 70)' }] : []),
          ],
          atuais, temAtuais: atuais.length > 0, semAtuais: atuais.length === 0, antigas, temAntigas: antigas.length > 0,
          pend: pend.map(reqView), temPend: isAdmin && pend.length > 0,
          meus, temMeus: !isAdmin && meus.length > 0, isAdmin, isPlant: role === 'plantonista',
          form: { memberId: VFm, start: VF.start || '', end: VF.end || '', dias: prevDias ? `${prevDias} dia${prevDias > 1 ? 's' : ''}` : '', temDias: prevDias > 0 },
          vazioTexto: isAdmin ? 'Nenhuma férias programada. Registre ao lado.' : 'Você não tem férias programadas.',
        };
      })(),
      goFerias: () => { openVac(); this.go('ferias'); },
      userMenu: (() => {
        const u = S.usuario || {};
        const itens = [
          { icon: 'account_circle', l: 'Meu perfil', onClick: () => this.go('perfil') },
          { icon: 'lock_reset', l: 'Alterar senha', onClick: () => { this.setState({ userMenu: false }); this.abrirSenha(false); } },
          ...(isAdmin ? [{ icon: 'tune', l: 'Configurações', onClick: () => this.go('configuracoes') }] : []),
          { icon: S.theme === 'light' ? 'dark_mode' : 'light_mode', l: S.theme === 'light' ? 'Tema escuro' : 'Tema claro', onClick: () => this.setState(s => ({ theme: s.theme === 'light' ? 'dark' : 'light' })) },
        ].map(it => ({ ...it, c: 'var(--t1)', ic: 'var(--t2)', hover: 'background:rgba(var(--fg),0.06)' }));
        return {
          open: !!S.userMenu && !isColab, nome: me.name, sub: u.usuario ? `${u.usuario}` : (u.email || ''), perfil: me.label,
          itens, sair: () => { this.setState({ userMenu: false }); askConfirm('Sair da conta?', 'Você volta para a tela inicial.', () => { this.sair(); }, 'Sair', 'ok'); },
          pos: collapsed ? 'left:88px;bottom:16px;width:250px' : 'left:16px;bottom:84px;width:232px', chevron: S.userMenu ? 'expand_more' : 'unfold_more',
        };
      })(),
      toggleUserMenu: () => isColab ? this.setState({ loggedIn: false, landing: false }) : this.setState(s => ({ userMenu: !s.userMenu })),
      isConfig: page === 'configuracoes',
      cfgCk: (() => {
        const itens = S.checklistItens || [];
        const setItens = fn => this.setState(s => ({ checklistItens: fn((s.checklistItens || []).slice()) }));
        const novo = S.ckNovo || '';
        const adicionar = () => {
          const t = (this.state.ckNovo || '').trim();
          if (!t) return;
          if (itens.length >= 30) { this.showToast('O checklist pode ter no máximo 30 itens'); return; }
          setItens(l => [...l, { id: 'c' + Date.now().toString(36), text: t }]);
          this.setState({ ckNovo: '' });
        };
        return {
          vazio: itens.length === 0, total: `${itens.length} ${itens.length === 1 ? 'item' : 'itens'}`, novo,
          onNovo: e => this.setState({ ckNovo: e.target.value }),
          onNovoKey: e => { if (e.key === 'Enter') { e.preventDefault(); adicionar(); } },
          adicionar,
          itens: itens.map((it, i) => ({
            n: i + 1, text: it.text,
            onText: e => { const v = e.target.value; setItens(l => l.map(x => x.id === it.id ? { ...x, text: v } : x)); },
            up: () => i > 0 && setItens(l => { [l[i - 1], l[i]] = [l[i], l[i - 1]]; return l; }),
            down: () => i < itens.length - 1 && setItens(l => { [l[i + 1], l[i]] = [l[i], l[i + 1]]; return l; }),
            upOp: i > 0 ? 1 : 0.3, downOp: i < itens.length - 1 ? 1 : 0.3,
            remove: () => askConfirm('Remover este item do checklist?', `“${it.text || 'Item sem texto'}” deixa de aparecer para os plantonistas.`, () => setItens(l => l.filter(x => x.id !== it.id)), 'Remover'),
          })),
        };
      })(),
      profileFields, prefs, saveProfile: () => this.aguardarSync().then(() => this.showToast('Alterações salvas')), changePwd: () => this.abrirSenha(false),
      pwdModal: (() => {
        const PM = S.pwdModal || { open: false };
        const setPM = p => this.setState(s => ({ pwdModal: { ...s.pwdModal, ...p, error: '' } }));
        return {
          open: !!PM.open && !!S.loggedIn && !isColab, canCancel: !PM.forced, error: PM.error || false,
          heading: PM.forced ? 'Crie sua senha' : 'Alterar senha',
          text: PM.forced ? 'Você entrou com uma senha temporária. Escolha uma senha pessoal, com pelo menos 8 caracteres, para continuar.' : 'A nova senha precisa ter pelo menos 8 caracteres. As outras sessões abertas com a senha antiga serão encerradas.',
          btn: PM.loading ? 'Salvando…' : 'Salvar senha',
          fields: [['atual', PM.forced ? 'Senha temporária' : 'Senha atual', 'current-password'], ['nova', 'Nova senha', 'new-password'], ['conf', 'Repita a nova senha', 'new-password']]
            .map(([k, label, ac]) => ({ label, ac, value: PM[k] || '', onChange: e => setPM({ [k]: e.target.value }) })),
        };
      })(),
      closePwd: () => this.setState({ pwdModal: { open: false } }),
      savePwd: () => {
        const PM = S.pwdModal || {};
        const erro = msg => this.setState(s => ({ pwdModal: { ...s.pwdModal, loading: false, error: msg } }));
        if (PM.loading) return;
        if (!PM.atual || !PM.nova || !PM.conf) { erro('Preencha os três campos.'); return; }
        if (PM.nova.length < 8) { erro('A nova senha precisa ter pelo menos 8 caracteres.'); return; }
        if (PM.nova !== PM.conf) { erro('As duas senhas novas não são iguais.'); return; }
        this.setState(s => ({ pwdModal: { ...s.pwdModal, loading: true, error: '' } }));
        window.EscalaAPI.req('PUT', '/api/perfil/senha', { atual: PM.atual, nova: PM.nova })
          .then(r => { this.setState({ pwdModal: { open: false }, usuario: r.usuario }); this.showToast('Senha alterada'); })
          .catch(e => { if (e.status === 401) { this.setState({ pwdModal: { open: false } }); this.sessaoExpirada(); } else erro(e.message); });
      },
      resetMemberPwd: () => {
        const id = MM.id, nm = MM.name;
        askConfirm(`Gerar nova senha para ${nm}?`, 'A senha atual dessa pessoa para de funcionar e ela terá que criar outra no próximo acesso.', () => {
          this.aguardarSync()
            .then(() => window.EscalaAPI.req('POST', `/api/membros/${encodeURIComponent(id)}/senha`))
            .then(r => this.mostrarSenha(nm, r.usuario || String(r.email || '').split('@')[0], r.senhaTemporaria))
            .catch(e => this.showToast(e.message));
        }, 'Gerar senha', 'ok');
      },

      toast: S.toast, toastIcon: /desativad|recusad|removid|excluíd/i.test(S.toast) ? 'toggle_off' : 'check_circle', toastColor: /desativad|recusad|removid|excluíd/i.test(S.toast) ? 'var(--t3)' : 'oklch(var(--tl) 0.14 160)',
    };
  }
}
