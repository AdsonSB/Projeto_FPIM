# Resultado dos testes — FPIM v3

Executados com Playwright + Google Chrome (headless, WebGL por software SwiftShader). Script: `testes/testes_fpim.py`. Relatórios completos: `testes/resultado_*.md`. Capturas: `testes/capturas/` e `docs/comparativos/`.

| Execução | Resultado |
|---|---|
| `site/index.html` aberto por `file://` (duplo clique) | **152 aprovados · 0 reprovados** |
| `site/` servido por HTTP (`python -m http.server`) | **152 aprovados · 0 reprovados** |
| `FPIM_homepage_autossuficiente.html` copiado sozinho para outra pasta | **152 aprovados · 0 reprovados** |

## O que foi verificado (por execução)

**Layout em 12 tamanhos** — 360×780, 375×812, 390×844, 430×932, 768×1024, 1024×768, 1280×800, 1440×900, 1672×941, 1920×1080 e paisagem 844×390 e 667×375:
sem rolagem horizontal; nenhum elemento além da borda; nenhuma imagem visível quebrada; nenhum erro de JavaScript ou recurso; menor texto visível ≥ 11 px; alvos de toque ≥ 40 px nas telas de toque; cena WebGL ativa (1 canvas no desktop, 2 no tablet/celular).

**Animação (medições reais nos quadros renderizados):**
- Interface parada durante a animação (subtítulo, lema, CTAs, cartão Sede, menu): diferença ≈ 0.
- Terra gira: superfície muda (13,8 de diferença média em 48 s); **anel de espaço logo fora do disco: diferença 0,00** → o planeta não se desloca.
- Estação, no pico do giro (correlação de fase): **torre central 1,9 px · fundo do anel −10,7 px · frente +14,4 px** → giro em torno do eixo, sentidos opostos; deslocamento vertical < 3 px.
- Sem saltos: quadros consecutivos (1/30 s) diferem ≤ 0,10 inclusive no fim dos ciclos e na volta completa da Terra (t = 720 s).
- O giro fecha o ciclo (pose idêntica a cada 48 s).
- Botão “Pausar animações” congela e retoma; com `prefers-reduced-motion` nenhuma animação é criada e a arte estática aprovada é exibida.

**Navegação e funções:** todos os itens do menu e os 8 atalhos levam à rota certa; CTAs, Portal do Cadete e “Entrar na Arena”; submenu por teclado (Enter/Esc); foco visível; busca (ícone expansível, Enter, “sem resultado”); 8 escolas oficiais, busca e filtros; regra de ingresso (85 / 76 / 50 / valor inválido); Campus Digital docente; Arena: 26 marcadores, ranking de 26, abas por setas, cadastro com validação, tutorial até “Estou Pronto”, painel do apresentador (relógio, pausa, próxima missão); Biblioteca avisa “em desenvolvimento”; botão Voltar do navegador; menu mobile (abre, navega, fecha com Esc); atalhos roláveis no celular.

**Acessibilidade (axe-core, WCAG 2 A/AA):** Início, Arena e Ingresso em 1440 px e 390 px sem violações graves/críticas.

## Problemas encontrados pelos testes e corrigidos
- Gaveta do menu mobile com 1 linha de altura (bloco de contenção criado por `backdrop-filter`).
- Gaveta fora da tela gerava rolagem horizontal no celular.
- Menu desktop apertado em 1280 px (Arena encostando na busca) → busca recolhida em ícone entre 1280–1519 px.
- Textos de 10–10,5 px em 1280–1672 px → mínimo de 11 px.
- `aria-expanded` inválido no campo de busca; link “Portal do Cadete” sem nome acessível no celular; alvos de toque < 40 px; `favicon.ico` 404.

## NÃO verificado (limitações honestas)
- Firefox, Safari/iOS e aparelhos físicos: não testados. O WebGL foi executado por software; **FPS, CPU, memória e bateria em hardware real não foram medidos**.
- Leitor de tela real (NVDA/VoiceOver) e zoom de 200%: não testados manualmente.
- Contraste do texto sobre a arte foi checado pelo axe-core apenas onde ele consegue calcular (fundos de imagem não são avaliados por ele).
- Aprovação visual final: depende de você.
