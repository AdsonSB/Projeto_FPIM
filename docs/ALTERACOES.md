# Registro de alterações — v3 (22/11/2026)

## Mantido da referência aprovada
- Composição do hero: Terra na extrema esquerda, brasão + logotipo FPIM, subtítulo, lema, dois CTAs, megaestação no centro-direita, naves, Marte, cartão “Sede Principal” à direita.
- Faixa de oito atalhos (Vida Acadêmica, Infraestrutura, Vida no Campus, Treinamento, Saúde, Segurança, Tecnologia, Frotas).
- Linha de quatro painéis (Oito Escolas Superiores, Diretrizes Acadêmicas, Programas Especiais, Acesso Rápido) e linha com Infraestrutura Integrada, Arena FPIM e Notícias e Eventos — mesmas proporções de coluna da arte.
- Imagens dos painéis recortadas da própria arte; paleta, molduras, brilhos e ícones no mesmo estilo.

## Alterado em relação à arte (por decisão documentada no briefing)
| Item | Arte | v3 | Motivo |
|---|---|---|---|
| Menu | sem Arena | **+ “Arena FPIM”** | Briefing C2: item obrigatório no menu. |
| Escolas no painel | “Engenharia e Tecnologia Espacial”, “Ciências Planetárias”, “Defesa, Estratégia e Segurança” | Engenharia e Tecnologia de Naves; Exploração e Ciências Planetárias; Pilotagem e Navegação Multiversal | Briefing B3: só os oito nomes oficiais; “Defesa…” não é escola. |
| Diretrizes | textos genéricos | Formação fundamental interdisciplinar; ensino teórico e prático; média 8,0 · frequência 85%; especializações, TCC e certificação (+ link “Ver regulamento”) | Briefing C5. |
| Acesso Rápido | “Central de Ajuda” | “Ingresso e Matrícula” | Briefing C5. |
| Card Arena | sem botão | **+ “Entrar na Arena”** | Briefing C5/G9. |
| Programa de Excelência | “Aprofundamento avançado…” | “Trilha voluntária: projetos especiais e pesquisa de fronteira.” | Briefing B5 (programa voluntário). |
| Botão “Pausar animações” | — | discreto, canto inferior direito do hero | Exigência de acessibilidade. |
| Tipografia | fontes do mockup (imagem) | Open Sans / Montserrat (aproximação) | Fontes exatas do mockup não são identificáveis; logotipo “FPIM” e brasão continuam sendo os pixels da arte. |

## Corrigido (erros das versões anteriores)
- Hero deixou de ser captura de tela: toda a interface é HTML real.
- Terra com aparência realista, contorno e posição fixos; rotação real de superfície.
- Cidade sem balanço/deslocamento: pivô no eixo central, sem translação vertical.
- Mobile recomposto (não é o desktop reduzido); sem rolagem horizontal.
- Funciona por duplo clique (texturas embutidas) e em versão de arquivo único.
- Bug encontrado durante os testes e corrigido: gaveta do menu mobile ficava com 1 linha de altura (o `backdrop-filter` do cabeçalho virava bloco de contenção).
- Recursos não implementados agora informam “em desenvolvimento” em vez de links mortos.

## Arquivos
- Novos: `site/index.html`, `site/assets/css/fpim.css`, `site/assets/js/{app.js,cena.js,cena-config.js,cena-texturas.js}`, `site/assets/img/*`, `site/assets/fonts/*`, `ferramentas/*`, `testes/*`, `docs/*`.
- Reaproveitado da v2.4: conteúdo das páginas internas, lógica demonstrativa da Arena (ranking, tutorial, painel do apresentador), regra de ingresso, `cockpit.webp` e `avatar.webp`.
- Descartado da v2.4/v2.5: hero rasterizado, hotspots, textura procedural da Terra, animações CSS 3D da cidade.
