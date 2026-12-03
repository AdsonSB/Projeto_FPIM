# Auditoria inicial — revisão de 29/11/2026

Base: `FPIM_homologacao_2026-11-26.zip` (SHA-256 `b1d8a4f6…d528f`), extraído em pasta isolada e versionado em Git local antes de qualquer alteração (commit "Baseline"). O ZIP original foi mantido somente leitura; o banco de teste foi copiado com `mysqldump` antes da primeira mudança.

## Ambiente desta revisão (não é o PC do usuário)

Linux, PHP 8.3.6 (CLI, servidor embutido e Apache 2.4 + mod_php em `/var/www/html/fpim`, o mesmo layout de `C:\xampp\htdocs\fpim`), MariaDB 10.11.14, Google Chrome via Playwright, axe-core. **Windows, XAMPP e o serviço MySQL80 do usuário não foram acessados.**

## Baseline (antes de editar)

| Item | Valor |
|---|---|
| Arquivos do projeto | 212 (95 PHP, 8 JS) |
| Rotas em `app/config/rotas.php` | 39 |
| `php -l` / `node --check` | sem erros |
| Testes de regras sem banco | 25/25 e 11/11 |
| Backend HTTP + MySQL | 207/207 |
| Homepage (navegador) | 152/152 |
| Páginas internas (navegador) | 58/58 |
| Banco de teste | 111 contas (80 cadetes, 16 docentes, 2 diretoria, 12 funcionários, 1 admin), 160 matrículas |

SHA-256 dos arquivos-mestre (iguais antes e depois — conferido ao fim de cada suíte):

```text
22c7b2ffde1d56b7e8cd096680500781d6feb91f42c54609cb7703d4f42f2f86  hero-cena.jpg
36c45a8ac88a0bbc0b2cd94fab8c73a4ee579a27b2c869def712aa086e610bc9  hero-cena-mobile.jpg
8e4c2722f94e16215e7c8cb1ca4354575c98a6dd6af64a4655537322ddae596c  brasao.png
e0a586966cdebbe9d3f6d194b88e292372ef24ade350e53e82c158b1001f3f98  lockup.png
7c00502d30d70a8160260cd3914dd5d6582dc402d723449b30347d57f39400bc  fpim-wordmark.png
c6d9eae2d87ef7e94446efe2dbdc98fccb96d15eac8b89b7410b5b57e32984a0  estrelas.png
```

Capturas "antes" (movimento reduzido, para comparação estável): `docs/capturas/antes/`.

## Diagnóstico reproduzido

### F01/F02 — administrador pelo terminal

`bin/criar_admin.php` original executado em um banco isolado (`fpim_diag`, cópia do banco de teste), um caso por vez:

| Entrada | Saída do script antigo | Causa |
|---|---|---|
| senha `abcd12345` (9) | "A senha deve ter pelo menos 10 caracteres." (exit 1) | Regra de 10 |
| `senhamuitoforte` | "A senha deve combinar letras e números." | Falta número |
| confirmação diferente | "A confirmação não confere com a senha." | Digitação visível no Windows torna o erro comum |
| e-mail `adson.din@gmail.com` | "E-mail já cadastrado." | A carga DEMO já usa esse e-mail na conta `direcao.geral` |
| usuário `Adson Din` | "Usuário: 3–30 letras, números, ponto, hífen ou sublinhado." | Espaço no usuário |
| senha "Navegação2026" em bytes CP850 (console do Windows) | "A senha deve combinar letras e números." | Texto não-UTF-8: a regex `\pL` falha; mensagem enganosa |
| `FPIM_ADMIN_SENHA` definida no terminal | Nem pergunta a senha; recusa | Variável usada em silêncio |

Em todos os casos o script encerrava na primeira falha. A leitura oculta só existia em sistemas Unix (`stty`); no Windows, `fgets(STDIN)` ecoava a senha. Também foram encontradas regras divergentes: o terminal aceitava nome com 3 caracteres e usuário com maiúsculas, o site não; a carga DEMO não validava a senha pela política; e a leitura oculta da carga DEMO no Windows usava a página de código do console (acentos corrompidos).

**Não era problema de hash** nem de `password_verify`.

### F03 — login da diretoria

No banco de teste, `direcao.geral` (perfil diretoria, ativo, hash bcrypt válido) entra pelo card Institucional por usuário ou e-mail, ignorando maiúsculas e espaços nas pontas, e vê a aba Dashboard; pelo card do cadete recebe 403 com orientação. O e-mail digitado na captura (`diretor@gmail.com`) **não existe** na base nem no seed → a mensagem genérica estava correta. Não foi possível verificar se a carga DEMO foi executada no MySQL80 do usuário: o novo `bin/diagnostico_acesso.php` responde isso no PC dele.

### F04 — sem cadastro público de diretoria

Comportamento de segurança correto, mantido. Faltava o caminho oficial explicado: agora documentado (`docs/CRIACAO_ADMINISTRADOR.md`) e testado de ponta a ponta.

### F05/F06/F07 — dashboard "ausente"

O dashboard existia e funcionava para admin/diretoria. Causas: (a) a captura era de visitante; (b) **depois do login, a homepage não mostrava link algum** (topo estático com "Portal do Cadete") — captura `docs/capturas/antes/home_logado_diretoria_1672.jpg`; (c) o item era injetado com `preg_replace` no HTML do menu, e a homepage era montada com `str_replace`.

### F08 — pré-cadastro estático

Confirmado: só o login carregava CSS/JS de cena. As "estrelas" do login eram 6 pontos em porcentagens arbitrárias, não as estrelas do fundo.

### F11 — brasão

Imagem RGBA achatada; o lockup do hero no celular reutiliza os mesmos pixels (diferença média 1,6/255). No desktop, o brasão do hero está **pintado** na placa `hero-cena.jpg`; a cena já possui `plateNoBrand` (a placa sem a marca), o que permitiu animar sem reconstruir o fundo.

### F12 — CSS acumulado

`login-portal.css` tinha regras mortas (faixas CSS e `.login-card-brasao` substituídas pelo SVG) e um bloco "Revisão 26/11" sobrescrevendo regras anteriores — inclusive anulando, sem intenção aparente, a opacidade de movimento reduzido. Consolidado com verificação pixel a pixel (idêntico em 1672 e 1180 px).

## O que já funcionava e não foi refeito

Os três CRUDs, PDO preparado, LIKE/filtros/ordenação/paginação, RBAC e escopo do docente, dashboard (consultas e regras), migrações versionadas, carga DEMO idempotente, login de dois cards, cena WebGL da Terra/estação e o layout aprovado.

## Problemas encontrados pelos testes novos (corrigidos)

1. Regra base do brasão animado sobrescrevia `.hero-lockup{display:none}` no desktop (lockup do celular aparecia sobre a placa).
2. Dashboard com rolagem horizontal de 42 px em 768 px: rótulo `.sr` absoluto escapava do contêiner de rolagem da tabela (problema anterior a esta revisão).
3. Cintilação usando só 3 das 6 durações (todas as estrelas de um mesmo ladrilho piscavam juntas).
4. Pulso da estrela do brasão estourava o branco no primeiro ajuste.
5. Ctrl+C durante a senha oculta não encerrava o assistente (leitura bloqueante reiniciada pelo PHP).
