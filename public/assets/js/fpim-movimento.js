/* FPIM · Controle ÚNICO de movimento das páginas do Campus Digital (login, pré-cadastro e internas).
   Um estado só — html.fpim-mov-pausado — vale para tudo: cena WebGL (Terra/estação), tecido das
   bandeiras (SMIL), cometa, estrelas e brasão (CSS). Fontes do estado:
     1) prefers-reduced-motion do sistema (sempre vence e desativa o botão);
     2) botões [data-fpim-movimento] ("Pausar/Retomar animações"), lembrados na sessão do navegador
        para que a escolha valha ao ir do login para o pré-cadastro e para as páginas internas.
   A aba em segundo plano só congela os efeitos (html.fpim-aba-oculta), sem mudar a escolha.
   A homepage aprovada mantém o próprio botão (app.js), que usa a mesma classe no <html>. */
(() => {
  'use strict';
  const html = document.documentElement;
  const reduz = window.matchMedia('(prefers-reduced-motion: reduce)');
  const CHAVE = 'fpim-movimento-pausado';
  let escolha = false;
  try { escolha = window.sessionStorage.getItem(CHAVE) === '1'; } catch (_) { /* armazenamento indisponível */ }
  const botoes = Array.from(document.querySelectorAll('[data-fpim-movimento]'));

  function aplicar() {
    const pausado = reduz.matches || escolha;
    html.classList.toggle('fpim-mov-pausado', pausado);
    html.classList.toggle('fpim-mov-reduzido', reduz.matches);
    document.querySelectorAll('svg[data-fpim-smil]').forEach(svg => {
      try { pausado ? svg.pauseAnimations() : svg.unpauseAnimations(); } catch (_) { /* SVG sem SMIL */ }
    });
    if (window.FPIM_CENA) { pausado ? window.FPIM_CENA.pausar() : window.FPIM_CENA.retomar(); }
    botoes.forEach(b => {
      b.setAttribute('aria-pressed', String(pausado));
      b.disabled = reduz.matches;
      const alvo = b.querySelector('.mov-txt') || b;
      alvo.textContent = reduz.matches ? 'Animações reduzidas (sistema)' : (pausado ? 'Retomar animações' : 'Pausar animações');
    });
  }

  botoes.forEach(b => b.addEventListener('click', () => {
    escolha = !escolha;
    try { window.sessionStorage.setItem(CHAVE, escolha ? '1' : '0'); } catch (_) { /* ignora */ }
    aplicar();
  }));
  if (reduz.addEventListener) reduz.addEventListener('change', aplicar);
  document.addEventListener('visibilitychange', () => html.classList.toggle('fpim-aba-oculta', document.hidden));
  // A cena WebGL termina de carregar depois: reaplica quando ela existir.
  window.addEventListener('load', aplicar);
  window.FPIM_MOVIMENTO = { get pausado() { return reduz.matches || escolha; }, aplicar };
  aplicar();
})();
