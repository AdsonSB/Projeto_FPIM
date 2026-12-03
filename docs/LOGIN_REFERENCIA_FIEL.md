# FPIM — Portal de acesso com dois cards (revisão do layout aprovado)

**Referência visual:** captura enviada pelo responsável em 26/11/2026. O desenho das artes oficiais da Terra, estação orbital, brasão e estrelas não deve ser recriado, alterado ou substituído.

## O que foi efetivamente implementado

- Dois cards de login: **Cadete** à esquerda e **Institucional** à direita.
- Dois formulários HTML POST para a mesma rota `login`, com CSRF, validação e senha oculta por padrão.
- Categorias de login verificadas pelo perfil REAL da conta no servidor. Cards não concedem privilégios.
- Faixas estilizadas como tecido dentro dos cards: movimento lento apenas na camada de fundo de cada card, sem deslocar as caixas nem os campos.
- Estrelas: brilho de opacidade; não há deslocamento de posição.
- Terra: cena original WebGL com movimento lento (período de 850 s apenas nesta tela).
- Estação: shader original com giro de perspectiva mais evidente (amplitude 6 graus, ciclo de 18 s apenas nesta tela).
- Preferência `prefers-reduced-motion` remove movimento decorativo.
- Links de recuperação/credenciais: caixas de orientação, sem simular funcionalidade de envio de e-mail inexistente.

## Arquivos modificados/adicionados

- `app/Views/auth/login.php`: marcação da tela dupla.
- `app/Views/layout/painel.php`: CSS/JS do login carregados exclusivamente na rota de login.
- `app/Controllers/AuthController.php`: associação segura entre categoria visual e perfil.
- `public/assets/css/login-portal.css`: layout e efeitos decorativos independentes.
- `public/assets/js/login-portal.js`: exibir/ocultar senha sem afetar a cena.
- `public/assets/js/login-cena-config.js`: velocidades exclusivas desta tela.
- `tests/TestePortalDuploSemBanco.php`: regras por perfil (11 casos).

## O que NÃO foi modificado

Nenhum dos arquivos:
`public/assets/img/hero-cena.jpg`, `hero-cena-mobile.jpg`, `brasao.png`, `lockup.png`, `estrelas.png`.
Os checksums SHA-256 conferem com o ZIP original enviado pelo responsável.
O conteúdo da homepage e a configuração de animação global `cena-config.js` também não foram alterados.

## Limitações de homologação

A imagem enviada é uma composição rasterizada. O portal implementado é HTML/CSS com imagens originais: o desenho não será literalmente pixel-a-pixel idêntico em todas as resoluções sem um teste comparativo real.
O projeto original utiliza simulação WebGL de profundidade **2.5D** na estação, portanto a animação visível é um giro de perspectiva, não uma rotação 3D integral de 360 graus.
O navegador automatizado desta sessão bloqueia sites locais; a homologação visual no Windows/Chrome e os testes de autenticação contra MySQL devem ocorrer antes da entrega.
