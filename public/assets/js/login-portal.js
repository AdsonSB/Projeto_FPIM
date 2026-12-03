/* FPIM | Portal de Acesso: mostrar/ocultar a senha no card clicado.
   (Pausa de animações: assets/js/fpim-movimento.js, comum a login, pré-cadastro e páginas internas.) */
(() => {
  'use strict';
  document.querySelectorAll('.login-ver-senha').forEach(botao => {
    botao.addEventListener('click', () => {
      const campo = botao.parentElement.querySelector('input[name="senha"]');
      if (!campo) return;
      const mostrar = campo.type === 'password';
      campo.type = mostrar ? 'text' : 'password';
      botao.setAttribute('aria-pressed', String(mostrar));
      botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });
  });
})();
