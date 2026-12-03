/* =====================================================================
   FPIM — Navegação e interações do portal (demonstração front-end)
   Rotas por hash: #inicio, #institucional, #escolas, #ingresso, #campus,
   #arena, #infra, #vida, #programas, #multiverso, #noticias
   Sub-rotas rolam até uma seção: ex. #infra/simulacao → #sec-simulacao
   ===================================================================== */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const TITULOS = { inicio: 'Início', institucional: 'A FPIM', escolas: 'Escolas Superiores', ingresso: 'Ingresso', campus: 'Campus Digital', arena: 'Arena FPIM', infra: 'Infraestrutura', vida: 'Vida no Campus', programas: 'Programas Especiais', multiverso: 'Multiverso', noticias: 'Notícias e Eventos' };
  const ROTAS = Object.keys(TITULOS);

  /* ---------------- Aviso (toast) ---------------- */
  let avisoT = 0;
  function aviso(msg) {
    const el = $('#aviso'); el.textContent = msg; el.classList.add('mostra');
    clearTimeout(avisoT); avisoT = setTimeout(() => el.classList.remove('mostra'), 3600);
  }

  /* ---------------- Roteamento ---------------- */
  function ir(hash, opts = {}) {
    const limpo = (hash || '').replace(/^#/, '');
    let [rota, sub] = limpo.split('/');
    if (!ROTAS.includes(rota)) rota = 'inicio';
    $$('.pagina').forEach(p => p.classList.toggle('ativa', p.dataset.pagina === rota));
    document.body.className = document.body.className.replace(/\brota-\S+/g, '').trim() + ' rota-' + rota;
    $$('.menu-link').forEach(a => {
      const on = a.dataset.rota === rota;
      a.classList.toggle('ativo', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    document.title = 'FPIM — ' + TITULOS[rota];
    fecharMenu(); fecharSubs();
    if (rota === 'escolas') destacarEscola(sub);
    if (rota === 'campus' && sub === 'docente') { $('#perfil').value = 'docente'; }
    const alvo = '#' + rota + (sub ? '/' + sub : '');
    if (location.hash !== alvo && !opts.semHistorico) history.pushState(null, '', alvo);
    requestAnimationFrame(() => {
      const sec = sub && document.getElementById('sec-' + sub);
      if (sec) { sec.scrollIntoView({ block: 'start' }); window.scrollBy(0, -80); }
      else if (!opts.manterScroll) window.scrollTo(0, 0);
      if (opts.foco !== false && !opts.inicial) $('#principal').focus({ preventScroll: true });
    });
    window.dispatchEvent(new CustomEvent('fpim:rota', { detail: rota }));
  }
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-rota]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    ir(a.getAttribute('href'));
  });
  window.addEventListener('popstate', () => ir(location.hash, { semHistorico: true }));

  /* ---------------- Menu (desktop: submenus; mobile: gaveta) ---------------- */
  const menu = $('#menu'), menuBtn = $('#menuBtn');
  function fecharMenu() { menu.classList.remove('aberto'); menuBtn.setAttribute('aria-expanded', 'false'); menuBtn.setAttribute('aria-label', 'Abrir menu'); menuBtn.querySelector('use').setAttribute('href', '#i-menu'); }
  function fecharSubs(exceto) { $$('.tem-sub').forEach(li => { if (li !== exceto) { li.classList.remove('aberto'); li.querySelector('.sub-btn').setAttribute('aria-expanded', 'false'); } }); }
  menuBtn.addEventListener('click', () => {
    const abrir = !menu.classList.contains('aberto');
    menu.classList.toggle('aberto', abrir);
    menuBtn.setAttribute('aria-expanded', String(abrir));
    menuBtn.setAttribute('aria-label', abrir ? 'Fechar menu' : 'Abrir menu');
    menuBtn.querySelector('use').setAttribute('href', abrir ? '#i-close' : '#i-menu');
    if (abrir) { const f = menu.querySelector('.menu-link'); f && f.focus(); }
  });
  $$('.sub-btn').forEach(b => b.addEventListener('click', e => {
    e.stopPropagation();
    const li = b.closest('.tem-sub'); const abrir = !li.classList.contains('aberto');
    fecharSubs(li); li.classList.toggle('aberto', abrir); b.setAttribute('aria-expanded', String(abrir));
  }));
  document.addEventListener('click', e => { if (!e.target.closest('.tem-sub')) fecharSubs(); if (!e.target.closest('.busca')) fecharBusca(); });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    const sub = $('.tem-sub.aberto');
    if (sub) { fecharSubs(); sub.querySelector('.sub-btn').focus(); return; }
    if (menu.classList.contains('aberto')) { fecharMenu(); menuBtn.focus(); return; }
    fecharBusca();
  });

  /* ---------------- Busca no portal (demonstrativa, sem banco) ---------------- */
  const INDICE = [
    ['institucional', 'A FPIM — missão e universidade', 'instituição universidade orbital missão história'],
    ['institucional/diretrizes', 'Diretrizes acadêmicas e regulamento', 'média 8 frequência 85 recuperação regulamento tcc'],
    ['escolas', 'Oito Escolas Superiores', 'escolas engenharia computação pilotagem ciências logística arquitetura civilizações exploração'],
    ['ingresso', 'Ingresso e matrícula', 'matrícula prova ingresso cadete avaliação 80'],
    ['campus', 'Campus Digital — Portal do Cadete', 'portal cadete docente professor matrícula notas frequência'],
    ['infra', 'Infraestrutura da Megaestação', 'megaestação cidade hangar manutenção energia segurança medicina espaçoporto'],
    ['infra/simulacao', 'Centro de Simulação', 'simulador simulação treinamento certificação'],
    ['vida', 'Vida no Campus', 'residência alimentação saúde convivência'],
    ['programas', 'Programa de Excelência e Comando de Frotas', 'excelência comando frotas capitão mérito'],
    ['multiverso', 'As seis civilizações', 'aurelith naquoris ceravox trakhor vespiryn velunari civilizações'],
    ['arena', 'Arena FPIM — Desafio dos Sete Circuitos', 'arena simulador qr corrida cockpit ranking circuitos competição'],
    ['noticias', 'Notícias e Eventos', 'notícias eventos inauguração inscrições']
  ];
  const campo = $('#buscaCampo'), res = $('#buscaResultados');
  let selBusca = -1;
  const norm = s => s.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[̀-ͯ]/g, '');
  function buscar() {
    const q = norm(campo.value.trim());
    const itens = q ? INDICE.filter(([, t, k]) => norm(t + ' ' + k).includes(q)) : INDICE.slice(0, 6);
    res.replaceChildren(); selBusca = -1;
    if (!itens.length) { const p = document.createElement('p'); p.textContent = 'Nenhuma seção encontrada.'; res.append(p); }
    itens.forEach(([rota, titulo]) => {
      const b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'option'); b.textContent = titulo;
      b.addEventListener('click', () => { fecharBusca(); campo.value = ''; ir('#' + rota); });
      res.append(b);
    });
    res.hidden = false; campo.setAttribute('aria-expanded', 'true');
  }
  function fecharBusca() { res.hidden = true; campo.setAttribute('aria-expanded', 'false'); }
  campo.addEventListener('focus', buscar);
  campo.addEventListener('input', buscar);
  campo.addEventListener('keydown', e => {
    const bs = $$('button', res);
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault(); if (!bs.length) return;
      selBusca = (selBusca + (e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length;
      bs.forEach((b, i) => b.setAttribute('aria-selected', String(i === selBusca)));
    }
  });
  $('#buscaForm button').addEventListener('click', e => {
    if (document.activeElement !== campo && !campo.value) { e.preventDefault(); campo.focus(); }
  });
  $('#buscaForm').addEventListener('submit', e => {
    e.preventDefault(); const bs = $$('button', res);
    const alvo = bs[selBusca >= 0 ? selBusca : 0]; if (alvo) alvo.click();
  });

  /* ---------------- Recursos ainda não implementados: status honesto ---------------- */
  $('#btnAvisos').addEventListener('click', () => aviso('Notificações: recurso em desenvolvimento (prévia sem conta de usuário).'));
  $$('[data-previa]').forEach(b => b.addEventListener('click', () => aviso(b.dataset.previa + ': prévia em desenvolvimento.')));

  /* ---------------- Pausar / retomar animações ---------------- */
  const movBtn = $('#movBtn');
  const reduz = window.matchMedia('(prefers-reduced-motion: reduce)');
  function estadoMov(p) {
    movBtn.setAttribute('aria-pressed', String(p));
    movBtn.querySelector('.mov-txt').textContent = p ? 'Retomar animações' : 'Pausar animações';
  }
  if (reduz.matches) { estadoMov(true); movBtn.querySelector('.mov-txt').textContent = 'Animações reduzidas (sistema)'; movBtn.disabled = true; }
  movBtn.addEventListener('click', () => {
    if (!window.FPIM_CENA) return;
    if (window.FPIM_CENA.pausado) { window.FPIM_CENA.retomar(); estadoMov(false); }
    else { window.FPIM_CENA.pausar(); estadoMov(true); }
  });

  /* ---------------- Escolas ---------------- */
  const ESCOLAS = [
    { id: 'pilotagem', nome: 'Pilotagem e Navegação Multiversal', grupo: 'Operações', ic: 'i-pilot', desc: 'Comando de aeronaves, rotas, manobras e navegação entre regiões e realidades.' },
    { id: 'engenharia', nome: 'Engenharia e Tecnologia de Naves', grupo: 'Ciência e tecnologia', ic: 'i-atom', desc: 'Projeto, manutenção, propulsão e evolução dos sistemas aeroespaciais.' },
    { id: 'computacao', nome: 'Computação e Inteligência Quântica', grupo: 'Ciência e tecnologia', ic: 'i-bolt', desc: 'Computação avançada, automação e sistemas de inteligência aplicada.' },
    { id: 'ciencias', nome: 'Ciências Fundamentais do Multiverso', grupo: 'Ciência e tecnologia', ic: 'i-star', desc: 'Física, matemática, pesquisa e princípios de universos distintos.' },
    { id: 'culturas', nome: 'Culturas e Civilizações', grupo: 'Sociedade', ic: 'i-users', desc: 'Comunicação, ética, convivência e diplomacia entre espécies.' },
    { id: 'arquitetura', nome: 'Arquitetura e Infraestrutura Espacial', grupo: 'Ciência e tecnologia', ic: 'i-bank', desc: 'Habitats adaptativos, estações, cidades e estruturas de grande escala.' },
    { id: 'exploracao', nome: 'Exploração e Ciências Planetárias', grupo: 'Operações', ic: 'i-planet', desc: 'Expedições, cartografia, ambientes planetários e pesquisa de campo.' },
    { id: 'logistica', nome: 'Logística e Economia Intergaláctica', grupo: 'Sociedade', ic: 'i-port', desc: 'Cadeias de suprimento, operações comerciais e recursos entre civilizações.' }
  ];
  let filtro = 'Todas', destaque = null;
  function renderEscolas() {
    const q = norm($('#escolaBusca').value.trim());
    const lista = ESCOLAS.filter(s => (filtro === 'Todas' || s.grupo === filtro) && norm(s.nome + ' ' + s.desc).includes(q));
    $('#escolaContagem').textContent = `${lista.length} de 8 escolas`;
    const g = $('#escolaGrade'); g.replaceChildren();
    if (!lista.length) { const d = document.createElement('div'); d.className = 'vazio'; d.textContent = 'Nenhuma escola encontrada. Tente outro termo ou limpe o filtro.'; g.append(d); return; }
    lista.forEach(s => {
      const art = document.createElement('article'); art.className = 'card escola-card' + (destaque === s.id ? ' destaque' : ''); art.id = 'sec-' + s.id;
      art.innerHTML = `<svg class="ic" aria-hidden="true"><use href="#${s.ic}"/></svg><span class="tag">${s.grupo}</span><h3></h3><p></p>`;
      art.querySelector('h3').textContent = s.nome; art.querySelector('p').textContent = s.desc;
      g.append(art);
    });
  }
  function destacarEscola(id) { destaque = ESCOLAS.some(s => s.id === id) ? id : null; renderEscolas(); }
  $('#escolaBusca').addEventListener('input', renderEscolas);
  $('#escolaFiltros').addEventListener('click', e => {
    const b = e.target.closest('[data-filtro]'); if (!b) return;
    filtro = b.dataset.filtro;
    $$('#escolaFiltros .pilula').forEach(x => { const on = x === b; x.classList.toggle('ativa', on); x.setAttribute('aria-pressed', String(on)); });
    renderEscolas();
  });

  /* ---------------- Ingresso: regra aprovada ---------------- */
  $('#notaForm').addEventListener('submit', e => {
    e.preventDefault();
    const v = $('#nota').value, n = Number(v), out = $('#notaRes');
    out.hidden = false;
    if (v === '' || !Number.isFinite(n) || n < 0 || n > 100) { out.className = 'resultado erro'; out.textContent = 'Informe um percentual entre 0 e 100.'; return; }
    if (n >= 80) { out.className = 'resultado ok'; out.textContent = 'Aprovado na avaliação de ingresso (mínimo 80%).'; }
    else if (n >= 74) { out.className = 'resultado alerta'; out.textContent = 'Segunda tentativa após 2 dias. Se falhar novamente, espera de 1 ano.'; }
    else { out.className = 'resultado alerta'; out.textContent = 'Primeira tentativa abaixo de 74%: regra ainda não definida no planejamento — a prévia não inventa uma consequência.'; }
  });

  /* ---------------- Campus Digital (demonstração) ---------------- */
  $('#entrarCampus').addEventListener('click', () => {
    const p = $('#perfil').value;
    $('#campusPortao').hidden = true; $('#campusDemo').hidden = false;
    $('#campusSaud').textContent = p === 'cadete' ? 'Painel do Cadete' : 'Painel Docente';
    $('#painelCadete').hidden = p !== 'cadete'; $('#painelDocente').hidden = p === 'cadete';
  });
  $('#sairCampus').addEventListener('click', () => { $('#campusPortao').hidden = false; $('#campusDemo').hidden = true; });

  /* ---------------- Arena: abas acessíveis ---------------- */
  const abas = $$('.aba');
  function ativarAba(b, foco) {
    abas.forEach(x => { const on = x === b; x.classList.toggle('ativa', on); x.setAttribute('aria-selected', String(on)); x.tabIndex = on ? 0 : -1; });
    $$('.arena-painel').forEach(p => { const on = p.id === 'arena-' + b.dataset.aba; p.hidden = !on; p.classList.toggle('ativo', on); });
    if (foco) b.focus();
  }
  abas.forEach((b, i) => {
    b.addEventListener('click', () => ativarAba(b));
    b.addEventListener('keydown', e => {
      if (e.key === 'ArrowRight') { e.preventDefault(); ativarAba(abas[(i + 1) % abas.length], true); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); ativarAba(abas[(i - 1 + abas.length) % abas.length], true); }
    });
  });
  const PILOTOS = ['Orion', 'Nova', 'Kael', 'Vega', 'Astra', 'Zyra', 'Nex', 'Lumi', 'Tal', 'Erya', 'Kron', 'Mira', 'Vox', 'Zen', 'Lira', 'Tyko', 'Ryn', 'Azul', 'Qira', 'Aven', 'Sol', 'Pax', 'Yara', 'Kiro', 'Venn', 'Tera'];
  let todos = false;
  function ranking() {
    const ol = $('#rankLista'); ol.replaceChildren();
    PILOTOS.slice(0, todos ? 26 : 8).forEach((n, i) => {
      const li = document.createElement('li'); if (i === 25) li.className = 'out';
      li.innerHTML = '<b></b><span></span><span class="pts"></span>';
      li.children[0].textContent = String(i + 1).padStart(2, '0'); li.children[1].textContent = n;
      li.children[2].textContent = i === 25 ? 'OUT' : (980 - i * 27) + ' pts';
      ol.append(li);
    });
    $('#rankMais').textContent = todos ? 'Mostrar Top 8' : 'Ver 26 pilotos';
  }
  ranking(); $('#rankMais').addEventListener('click', () => { todos = !todos; ranking(); });
  $('#marcadores').innerHTML = PILOTOS.map((n, i) => {
    const ang = (i / 26) * Math.PI * 2 - 1.57, r = 1 + (i % 5) * .025;
    return `<span class="marcador${i === 0 ? ' sel' : ''}" style="left:${(50 + Math.cos(ang) * 38 * r).toFixed(2)}%;top:${(50 + Math.sin(ang) * 36 * r).toFixed(2)}%">▲ ${n}</span>`;
  }).join('');
  $('#hudDet').addEventListener('change', e => $('#cockpit').classList.toggle('detalhado', e.target.checked));
  const CIVS = ['Aurelith', 'Naquoris', 'Ceravox', 'Trakhor', 'Vespiryn', 'Velunari'];
  let civ = 'Aurelith';
  function civs() {
    const g = $('#civs'); g.replaceChildren();
    CIVS.forEach(c => { const b = document.createElement('button'); b.type = 'button'; b.className = 'civ'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', String(c === civ)); b.textContent = c; b.addEventListener('click', () => { civ = c; civs(); g.querySelector('[aria-checked=true]').focus(); }); g.append(b); });
  }
  civs();
  const PASSOS = ['Gire o smartphone para a horizontal (no navegador real, depende da permissão do sistema).', 'Tutorial 1 de 4 — mova o joystick virtual à esquerda para orientar a nave.', 'Tutorial 2 de 4 — pressione ACELERAR à direita.', 'Tutorial 3 de 4 — use FREAR e desvie de obstáculos.', 'Tutorial 4 de 4 — cruze os portais obrigatórios nas duas voltas.', 'Tutorial concluído. Confirme “Estou Pronto”.', 'Você está na sala de espera demonstrativa. A largada depende do apresentador.'];
  let passo = 0;
  function renderPasso() { $('#fluxoTxt').textContent = PASSOS[passo]; $('#fluxoPasso').textContent = `Etapa ${passo + 1} de ${PASSOS.length} · dados simulados`; const b = $('#fluxoProx'); b.hidden = passo >= 6; b.textContent = passo === 5 ? 'Estou Pronto' : 'Continuar'; }
  $('#registrar').addEventListener('click', () => {
    const nome = $('#piloto').value.trim(), out = $('#registroRes'); out.hidden = false;
    if (!nome) { out.className = 'resultado erro'; out.textContent = 'Informe um nome de exibição para testar o fluxo.'; $('#fluxo').hidden = true; $('#piloto').focus(); return; }
    out.className = 'resultado ok'; out.textContent = `Prévia: ${nome} (${civ}). Nenhum cadastro real foi realizado.`;
    $('#fluxo').hidden = false; passo = 0; renderPasso();
  });
  $('#fluxoProx').addEventListener('click', () => { passo = Math.min(6, passo + 1); renderPasso(); });
  // Painel do apresentador (relógio acelerado: 5 s simulados por segundo)
  let missao = 1, seg = 60, iv = null;
  const fmt = s => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
  const upd = () => { $('#apMissao').textContent = String(missao).padStart(2, '0') + '/07'; $('#apRelogio').textContent = fmt(seg); };
  const est = s => { $('#apEstado').textContent = s; };
  const parar = () => { if (iv) { clearInterval(iv); iv = null; } };
  $('#apIniciar').addEventListener('click', () => { if (iv || seg <= 0) return; est('CORRIDA DEMONSTRATIVA'); iv = setInterval(() => { seg = Math.max(0, seg - 5); upd(); if (!seg) { parar(); est('MISSÃO ENCERRADA · RELATÓRIO E BOXES'); } }, 1000); });
  $('#apPausar').addEventListener('click', () => { if (iv) { parar(); est('PAUSADO PELO APRESENTADOR'); } });
  $('#apProx').addEventListener('click', () => { if (iv) { est('PAUSE ANTES DE TROCAR A MISSÃO'); return; } if (missao < 7) { missao++; seg = 60; est('AGUARDANDO LARGADA'); upd(); } else est('CAMPEONATO CONCLUÍDO · DEMONSTRAÇÃO'); });
  $('#apReset').addEventListener('click', () => { parar(); missao = 1; seg = 60; est('AGUARDANDO LARGADA'); upd(); });
  upd();

  /* ---------------- Início ---------------- */
  renderEscolas();
  ir(location.hash || '#inicio', { semHistorico: true, inicial: true, foco: false });
})();
