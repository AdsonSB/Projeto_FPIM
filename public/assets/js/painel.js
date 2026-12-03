/* FPIM — Campus Digital: menu responsivo, submenus e confirmação de ações. (As permissões são verificadas no servidor.) */
(function () {
  'use strict';
  const menu = document.getElementById('menu'), btn = document.getElementById('menuBtn');
  const fecharSubs = ex => document.querySelectorAll('.tem-sub').forEach(li => { if (li !== ex) { li.classList.remove('aberto'); li.querySelector('.sub-btn').setAttribute('aria-expanded', 'false'); } });
  const fecharMenu = () => { if (!menu) return; menu.classList.remove('aberto'); btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-label', 'Abrir menu'); btn.querySelector('use').setAttribute('href', '#i-menu'); };
  if (btn && menu) btn.addEventListener('click', () => {
    const abrir = !menu.classList.contains('aberto');
    menu.classList.toggle('aberto', abrir); btn.setAttribute('aria-expanded', String(abrir));
    btn.setAttribute('aria-label', abrir ? 'Fechar menu' : 'Abrir menu'); btn.querySelector('use').setAttribute('href', abrir ? '#i-close' : '#i-menu');
  });
  document.querySelectorAll('.sub-btn').forEach(b => b.addEventListener('click', e => {
    e.stopPropagation(); const li = b.closest('.tem-sub'); const abrir = !li.classList.contains('aberto');
    fecharSubs(li); li.classList.toggle('aberto', abrir); b.setAttribute('aria-expanded', String(abrir));
  }));
  document.addEventListener('click', e => { if (!e.target.closest('.tem-sub')) fecharSubs(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { fecharSubs(); fecharMenu(); } });
  document.querySelectorAll('form[data-confirmar]').forEach(f => f.addEventListener('submit', e => { if (!window.confirm(f.dataset.confirmar)) e.preventDefault(); }));
})();
