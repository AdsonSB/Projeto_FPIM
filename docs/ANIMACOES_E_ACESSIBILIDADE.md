# Animações e acessibilidade

Regra que orientou tudo: **a identidade aprovada não muda**. Nenhum arquivo-mestre foi editado; o SHA-256 de `hero-cena.jpg`, `hero-cena-mobile.jpg`, `brasao.png`, `lockup.png`, `fpim-wordmark.png` e `estrelas.png` é conferido ao fim de cada suíte de testes. Cards, campos, botões, menu e títulos ficam parados; o que se move é decorativo e pausável.

## Mapa do movimento

| Elemento | Onde | Como | Ciclo |
|---|---|---|---|
| Cometa (interpretação artística do Halley — não representa efeméride real) | Login e pré-cadastro, atrás do conteúdo | CSS `transform: translate3d` em um trilho com a largura do contêiner | 10 s, linear, infinito, direita → esquerda |
| Cintilação de estrelas | Login e pré-cadastro | Só `opacity` sobre as estrelas **existentes** de `estrelas.png` | 3,6 a 6,8 s, defasadas |
| Brasão: anel azul | Topo de todas as páginas, cabeçalho do login, hero (desktop) e lockup (celular) | Luz que percorre a órbita original do anel | 18 s, linear |
| Brasão: estrela central | idem | Pulso de luminosidade com halo | 5,6 s |
| Brasão: ramos dourados | idem | Rotação de até 1,4° na base de cada ramo, fases diferentes | 6,8 s e 7,6 s |
| Tecido das bandeiras | Dentro dos dois cards do login | SVG SMIL (`_bandeira.php`) | 12 s |
| Terra e estação | Homepage e login | Renderizador WebGL original (`cena.js`), giro 2,5D da estação | `cena-config.js` / `login-cena-config.js` |

## Cometa

- Parciais: `app/Views/partials/ceu_animado.php` (mesmo componente no login e no pré-cadastro, sem ids duplicados). Estilos com prefixo `fpim-` em `public/assets/css/fpim-componentes.css`.
- Variáveis centrais em `.fpim-ceu`: `--cometa-duracao: 10s`, `--cometa-cauda` (240 px; 140 px abaixo de 720 px), `--cometa-y`, `--cometa-queda`.
- Começa totalmente fora da borda direita e termina com núcleo **e cauda** fora da borda esquerda; por isso o reinício não aparece. A cauda fica sempre atrás do núcleo (à direita, pois ele anda para a esquerda).
- Camada `aria-hidden="true"`, `pointer-events:none`. No login ela está dentro de `.login-cosmos` (z-index −1, atrás de Terra/estação e de todo o conteúdo); no pré-cadastro fica no `<body>` com `z-index:0` e o `<main>` acima (`z-index:1`). No login, a faixa do cometa é a área livre entre o subtítulo e os cards.
- Medido em quadros congelados (0 / 2,5 / 5 / 7,5 / 10 / 12 s) em 1672 e 390 px: entrada à direita, deslocamento constante (~198 px/s em 1672 px), saída completa e quadro de 12 s igual ao de 2 s. Capturas: `docs/capturas/depois/cometa_*`.

## Estrelas

As posições são as 12 estrelas mais brilhantes do ladrilho 600×600 de `estrelas.png`, medidas nos pixels do arquivo. Como o fundo repete esse ladrilho a partir do canto do contêiner, cada brilho cai exatamente sobre uma estrela real (o teste confere a luminância do pixel original em cada posição). Metade das estrelas por ladrilho, alternando, para o padrão não se repetir igual. Nada se desloca.

## Brasão animado sem redesenho

O PNG é uma imagem achatada, então as partes foram **derivadas dos pixels originais** por `ferramentas/emblema/derivar_camadas.py` (reprodutível):

| Camada (`public/assets/anim/`) | Origem |
|---|---|
| `*-folhas-esq.png`, `*-folhas-dir.png` | Pixels originais dos ramos (máscara de cor dourada + geometria; a moldura prateada e o anel ficam de fora) |
| `brasao-base.png`, `lockup-base.png` | Original com o fundo sob os ramos reconstruído (inpainting) — só aparece nas bordas enquanto os ramos oscilam |
| `hero-base.png` | **A placa sem a marca** (`plateNoBrand`, já usada pela cena): o fundo verdadeiro sob o brasão do hero; recomposição em repouso = placa original, diferença 0 |
| `*-anel-mascara.png`, `*-estrela-mascara.png` | Máscaras (só alfa) dos pixels do anel e da estrela |
| `fpim-emblema-geometria.css` (gerado) | Elipse do anel ajustada aos pixels (centro, eixo, achatamento, inclinação), centro da estrela, pivôs dos ramos |

- **Anel**: o anel original é uma órbita inclinada; girar a imagem plana mudaria a inclinação e mostraria pixels inexistentes. A rotação é representada por uma faixa de luz que **percorre a órbita** (um círculo com gradiente cônico gira dentro de um quadro achatado e inclinado igual à elipse ajustada), aplicada só onde há pixels do anel. O desenho do anel não muda.
- **Estrela**: luz somada (`screen`) só na área da estrela e halo proporcional; pico limitado (opacidade 0,3) para não estourar o branco — o primeiro ajuste estourava e foi corrigido após inspeção quadro a quadro.
- **Ramos**: rotação de até 1,4° a partir da base de cada ramo.
- **Parado** (pausa, `prefers-reduced-motion`) mostra-se o **PNG original**, inteiro; as camadas só aparecem durante a animação. No hero, o original é a própria placa WebGL e a sobreposição some.
- Componente único: `app/Views/partials/emblema.php` (`fonte` brasao/lockup/hero; `caixa` para tamanhos fixos, com unidades de contêiner para coincidir com o `object-fit:contain` do original). Regras base com `:where()` (especificidade zero) para nunca sobrepor classes do layout aprovado — um teste encontrou e corrigiu o caso em que o lockup do celular aparecia no desktop.
- Limitação: enquanto anima, as bordas semitransparentes da recomposição podem diferir levemente do PNG (algumas centenas de pixels; em repouso, nenhuma, pois o original é exibido). No hero em larguras diferentes de 1672 px o PNG é reamostrado pelo navegador e a placa pela GPU (diferença média ≈ 6/255 durante a animação).
- A wordmark "FPIM" e os títulos não são animados. O brasão dentro das bandeiras do login acompanha o tecido sem deformação (a inclinação `skewY` anterior foi removida para não deformar o ícone).

## Controle de movimento (WCAG 2.2.2 — pausar, parar, ocultar)

`public/assets/js/fpim-movimento.js` mantém **um** estado (`html.fpim-mov-pausado`) para cometa, estrelas, brasão (CSS), tecido (SMIL) e cena WebGL:

- `prefers-reduced-motion: reduce` sempre vence: tudo parado, cometa oculto, brasão original e botão desativado com o texto "Animações reduzidas (sistema)";
- botões `[data-fpim-movimento]`: "Pausar animações" no login (já existia), no rodapé do pré-cadastro e das páginas internas (novo, discreto), com `aria-pressed` e texto atualizado; a escolha é lembrada na sessão do navegador entre login, pré-cadastro e páginas internas;
- aba em segundo plano (`visibilitychange`) congela os efeitos sem alterar a escolha do usuário;
- homepage: mantém o próprio botão aprovado (`#movBtn`, `app.js`), que aplica a mesma classe no `<html>` — o brasão para junto.

## Breakpoints verificados

360, 390, 768, 1024, 1366, 1672 e 1920 px, sem rolagem horizontal em login, pré-cadastro, homepage, painel e dashboard; cometa menor e trajeto ajustado abaixo de 720 px; brasão do hero só ≥ 1280 px (abaixo disso o hero usa o lockup, também animado).

## Desempenho

Somente `transform` e `opacity` são animados (camadas compostas na GPU); nenhum `left/top` por quadro, nenhum vídeo/GIF, nenhuma biblioteca externa. Os números de FPS não foram medidos de forma confiável neste ambiente (renderização por software, sem GPU) e por isso não são informados.
