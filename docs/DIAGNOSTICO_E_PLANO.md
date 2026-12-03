# Diagnóstico inicial e plano de correção — FPIM v3

## 1. Inventário dos anexos

| Anexo | Situação |
|---|---|
| `FPIM_PACOTE_COMPLETO_PARA_CLAUDE.zip` | Extraído e analisado: briefing (857 linhas), documentação mestra, comando inicial, 10 imagens de referência, 2 vídeos, v2.4 (HTML + fontes) e v2.5 rejeitada. |
| `Website_hero_image_animation_a1fa0fbf.mp4` | Analisado. **É idêntico (mesmo MD5) a `03_VIDEOS/01_VIDEO_REFERENCIA_HOME.mp4`** do pacote. 1280×720, 7,93 s. |
| Imagem do layout aprovado (anexada na conversa) | Corresponde ao topo da `02_HOMEPAGE_COMPLETA_APROVADA.png` (1672×941), usada como referência principal por ter a maior resolução. |

Nenhum anexo ficou inacessível.

## 2. Vídeos de referência

- Ambos são vídeos gerados por IA. No vídeo da home, a **Terra gira no eixo** e a **estação muda levemente de perspectiva** (o anel “gira” em torno da torre). Porém o enquadramento desliza, os textos da UI estão rasterizados e oscilam, e o loop não fecha (último quadro ≠ primeiro).
- No vídeo da cidade, a câmera se aproxima e a arquitetura se deforma (o letreiro “FPIM” chega a duplicar).
- Conclusão: servem como **referência de ritmo e tipo de movimento**, não como camada do site.

## 3. Por que as versões anteriores perderam fidelidade

1. **Hero = captura de tela do mockup.** Textos, botões e o cartão Sede estavam embutidos na imagem (`hero-aprovado.png`), com “hotspots” invisíveis por cima. Resultado: textos com artefatos (“A ma_r instituição”), ilegíveis no celular, links artificiais.
2. **Menu e painéis inferiores trocados** por componentes genéricos (fontes pequenas, cartões com tags), diferentes da composição aprovada.
3. **Terra “realista” era um mapa procedural** (continentes em blocos de cor), e a rotação deformava/movia o disco.
4. **Cidade animada com transformações CSS** sobre um recorte 2D (escala, `rotateX/Y`), o que dava a sensação de balanço.
5. **Mobile virou outro layout** (cidade pequena, eyebrow novo, cartões resumidos).
6. **Arquivos isolados quebravam**: HTML separado da pasta `assets` perdia CSS/imagens; além disso, o Chrome bloqueia imagens `file://` em WebGL.

## 4. Solução técnica adotada

| Camada | Técnica |
|---|---|
| Fundo do hero | **Placa limpa** extraída da própria arte aprovada: removida apenas a UI embutida (menu, subtítulo, lema, botões, cartão Sede, faixa de atalhos) por preenchimento por convolução normalizada. Terra, brasão, logotipo FPIM, cidade, naves e Marte permanecem os pixels originais. |
| Interface | 100% HTML/CSS semântico. No desktop, posicionada no **sistema de coordenadas da arte** (1 px de projeto = largura/1672), então alinha com o fundo em qualquer largura ≥ 1280 px. |
| Terra | Esfera calculada no shader dentro do **mesmo contorno** da arte (centro 10,5/228, raio 141). Superfície: textura NASA Blue Marble ajustada às cores da arte, orientada para mostrar a América do Norte como no mockup. O disco não se move; halo e lado noturno são os da arte. |
| Megaestação | **Não há modelo 3D** da cidade aprovada. Implementado giro de perspectiva 2.5D em torno do eixo vertical central, com mapa de profundidade construído a partir da geometria medida do anel (elipse centro 1002/210, semieixos 312×60). Fundo e frente do anel deslizam em sentidos opostos; a torre central fica no eixo. Oscilação suave e fechada (sem salto) + pulsos de luz que percorrem o anel continuamente. **Não é uma rotação 3D de 360°.** |
| Luzes | Máscara das luzes da própria arte; “respiração” lenta com fases diferentes; faróis suaves na torre e nas pontas do anel. Sem estrobo. |
| Naves | Recortadas da arte e animadas em camadas próprias, com deriva lenta ao longo da rota. |
| Responsividade | Tablet/celular: recomposição real (identidade → cidade → Sede → atalhos roláveis → painéis empilhados), usando “janelas” da mesma arte. |
| Robustez | Texturas embutidas em JS (funciona por duplo clique) + versão de arquivo único. Sem WebGL, com “reduzir movimento” ou em falha: arte estática aprovada. |

## 5. Para uma rotação 3D verdadeira da estação

Seria necessário um **modelo 3D fiel** da cidade aprovada (glTF/GLB). Caminhos possíveis, sem redesenhar a cidade:
1. Modelagem 3D manual usando a arte como referência (Blender), validada lado a lado com a imagem.
2. Gerador imagem→3D a partir da arte oficial, com revisão manual (a qualidade atual desses geradores costuma alterar detalhes).
3. Vídeo de 360° renderizado a partir de um desses modelos, usado como camada (precisa de aprovação visual).

Com o modelo em mãos, a cena atual já está preparada para trocar a camada 2.5D por Three.js mantendo a mesma posição e escala.

## 6. Plano executado nesta etapa

1. Auditoria (este documento).
2. Homepage estática fiel em HTML/CSS sobre a placa limpa.
3. Animações da Terra, estação, luzes e naves (WebGL), com pausa e movimento reduzido.
4. Responsividade 360–1920 px, retrato e paisagem.
5. Navegação, páginas internas (conteúdo da v2.4 migrado para o novo design) e Arena.
6. Testes automatizados, comparativos e documentação.

Etapa 7 (PHP/MySQL, CRUDs, Firebase/multiplayer) aguarda a aprovação visual.
