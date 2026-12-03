/* FPIM | Microinterações multiversais: progressivas e sem dependências.
 * O JavaScript só adiciona animação; o site mantém conteúdo acessível sem ele.
 * Não envia dados, não armazena identidade, não interfere em autenticação.
 */
(() => {
  'use strict';
  const reduzir = window.matchMedia('(prefers-reduced-motion: reduce)');
  const ativos = !reduzir.matches;

  // Animação de entrada de cards observados; não anima elementos invisíveis.
  if (ativos && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entradas => {
      entradas.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('fx-visivel');
          observer.unobserve(e.target);
        }
      });
    }, { threshold: .09, rootMargin: '0px 0px 60px 0px' });
    const observar = () => {
      document.querySelectorAll('.pagina.ativa .card, .pagina.ativa .painel, .pag-painel .portal-reveal').forEach(el => {
        if (!el.classList.contains('fx-visivel')) {
          el.classList.add('portal-reveal'); observer.observe(el);
        }
      });
    };
    observar();
    document.documentElement.classList.add('fx-on');
    window.addEventListener('fpim:rota', observar);
  }

  // Acessibilidade: honrar o controle de pausa que já existia no cenário.
  // Usamos uma classe no html para que Terra, estações e novas luzes tenham
  // estado de movimento sincronizado, inclusive após trocar de seção.
  const botaoMovimento = document.querySelector('#movBtn');
  if (botaoMovimento) {
    const sincronizarPausa = () => {
      document.documentElement.classList.toggle(
        'fpim-mov-pausado', reduzir.matches || botaoMovimento.getAttribute('aria-pressed') === 'true'
      );
    };
    sincronizarPausa();
    botaoMovimento.addEventListener('click', () => requestAnimationFrame(sincronizarPausa));
  }

  // Paralaxe restrita à camada de luz, nunca aos elementos clicáveis.
  const hero = document.querySelector('.hero');
  const luzes = document.querySelector('.multiverso-fx');
  if (ativos && hero && luzes && window.matchMedia('(pointer:fine)').matches) {
    let agendado = false;
    hero.addEventListener('pointermove', e => {
      if (agendado || document.documentElement.classList.contains('fpim-mov-pausado')) return;
      agendado = true;
      const rect=hero.getBoundingClientRect();
      const x=((e.clientX-rect.left)/rect.width-.5)*11;
      const y=((e.clientY-rect.top)/rect.height-.5)*7;
      requestAnimationFrame(() => {
        luzes.style.setProperty('--fx-x',`${x.toFixed(1)}px`);
        luzes.style.setProperty('--fx-y',`${y.toFixed(1)}px`);
        agendado = false;
      });
    }, { passive:true });
    hero.addEventListener('pointerleave', () => {
      luzes.style.setProperty('--fx-x','0px');luzes.style.setProperty('--fx-y','0px');
    });
  }

  // Transição cinematográfica curta entre seções institucionais (não intercepta foco/cliques).
  // Simula passagem por um portal e nunca altera o conteúdo, a rota ou a estação WebGL.
  if (ativos && document.body.classList.contains('rota-inicio')) {
    const passagem = document.createElement('div');
    passagem.className='fpim-passagem';
    passagem.setAttribute('aria-hidden','true');
    document.body.append(passagem);
    let fim=0;
    window.addEventListener('fpim:rota', () => {
      if (document.documentElement.classList.contains('fpim-mov-pausado')) return;
      clearTimeout(fim);
      passagem.classList.remove('ativada');
      void passagem.offsetWidth; // reinicia a animação quando o visitante muda de dimensão
      passagem.classList.add('ativada');
      fim=setTimeout(() => passagem.classList.remove('ativada'),850);
    });
  }

  // Confirmações exigem digitar identificador exato antes do POST protegido por CSRF.
  document.querySelectorAll('form.curso-exclusao, form.equipe-exclusao, form.confirmar-exclusao').forEach(form => {
    form.addEventListener('submit', event => {
      const exigido=form.dataset.codigo || form.dataset.usuario || form.dataset.confirmacao;
      const valor=window.prompt(`Para confirmar a exclusão, digite exatamente: ${exigido}`);
      if (valor === null || valor.trim()!==exigido) {
        event.preventDefault();return;
      }
      const campo=form.querySelector('[name="confirmacao"]');
      if (campo) campo.value=valor.trim();
    });
  });
})();
