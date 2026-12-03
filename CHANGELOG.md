# Changelog

## Revisão de 29/11/2026 — animações fiéis, administração segura, dashboard visível
### Adicionado
- Cometa (interpretação artística do Halley) da direita para a esquerda, ciclo de 10 s, no login e no pré-cadastro; cintilação sobre as estrelas reais de `estrelas.png` (`partials/ceu_animado.php`).
- Brasão animado em todas as ocorrências (topo, login, hero desktop sobre a placa, lockup do celular): anel com luz percorrendo a órbita, estrela pulsando, ramos ondulando. Camadas derivadas dos pixels originais por `ferramentas/emblema/derivar_camadas.py`; parado exibe o PNG original (`partials/emblema.php`, `assets/anim/`).
- `fpim-movimento.js`: estado único de pausa (botão, memória na sessão, aba oculta, reduzir movimento); botão de pausa no rodapé do pré-cadastro e das páginas internas.
- Assistente `bin/criar_admin.php` (campo a campo, motivo exato, novas tentativas, `:sair`/Ctrl+C, senha oculta no Windows via PowerShell, UTF-8), `bin/diagnostico_acesso.php`, `bin/redefinir_senha.php`.
- `Services/PoliticaSenha`, `Services/ContaAdministrativa`, `Services/Navegacao`, `Core/Terminal`; `fpim-componentes.css`.
- Botão **Dashboard** na homepage para admin/diretoria (item no menu ☰ no celular); "Dashboard Acadêmico" na barra e no menu do Campus.
- Testes: `TesteAssistentesSemBanco.php` (33), `tests/cli/test_assistentes_cli.py` (50, terminal real), `testes_animacoes_navegacao.py` (134).
- Docs: `AUDITORIA_INICIAL`, `ANIMACOES_E_ACESSIBILIDADE`, `CRIACAO_ADMINISTRADOR`, `DASHBOARD_E_NAVEGACAO`, `MATRIZ_DE_PERMISSOES`, `TESTE_DE_HOMOLOGACAO_ATUAL`; capturas antes/depois.
### Alterado
- Homepage virou template (`home/home.php`) com 4 slots; HTML de visitante idêntico. Removidos `preg_replace`/`str_replace` de HTML.
- Mesma política de senha no site, no terminal e na carga DEMO (mínimo global 10 mantido; exceção legada de 9 só para a senha local da Direção na carga DEMO, com aviso).
- `login-portal.css` consolidado (regras mortas removidas, sem blocos de revisão sobrepostos; pixel a pixel igual).
- Brasão das bandeiras sem `skewY` (não deforma o ícone). "Dashboard de notas" → "Dashboard Acadêmico"; painéis com o sobretítulo "Meu painel".
- Docs renomeados: `11_MATRIZ_DE_PERMISSOES.md` → `MATRIZ_DE_PERMISSOES.md`; `DASHBOARD_NOTAS.md` → `DASHBOARD_E_NAVEGACAO.md`.
### Corrigido
- Senha visível no Windows; senhas com acento recusadas com mensagem errada; variável `FPIM_ADMIN_SENHA` usada em silêncio; terminal encerrando na 1ª falha; regras de nome/usuário divergentes entre terminal e site; carga DEMO sem validar senha e corrompendo acentos no Windows.
- Homepage sem acesso ao dashboard depois do login.
- Rolagem horizontal do dashboard em 768 px (rótulo `.sr` fora do contêiner da tabela).
- Encontrados pelos testes novos durante a revisão: lockup do celular visível no desktop, cintilação sincronizada, pulso da estrela estourado, Ctrl+C ignorado na senha.

## Homologação técnica — 26/11/2026
### Adicionado
- Núcleo MVC: `Core/Model` (prepare → bindValue tipado → execute, transações, `like()`, `paginar()`), `Paginacao`, `Request`, `Controller`, `Router` + `app/config/rotas.php`; `Policies/Permissoes`.
- Dashboard de monitoramento de notas (`?r=dashboard`, `?r=dashboard.disciplina`) para diretoria/admin, com aba na navbar.
- Detalhe e exclusão confirmada de cursos; exclusão confirmada na equipe; página institucional com cursos por escola e docentes fictícios; cursos em destaque na home.
- Migrações versionadas (`schema_migrations`, `bin/migrar.php`, modo "detectada"), migração 005 (período `AAAA/S` + CHECK + índice), `bin/gerar_sql_completo.php`.
- Login: tecido SVG animado por SMIL em cada card (pausável, respeita reduzir movimento), recortes esfumados da cena, ícones nos links.
- Testes: backend 207 verificações (PHP embutido e Apache), páginas internas no navegador (58), documentação em `docs/` e `RELATORIO_HOMOLOGACAO.md`.
### Alterado
- `bin/popular_demo.php` pede as senhas por digitação oculta (variáveis de ambiente continuam aceitas).
- `SET NAMES utf8mb4` em todos os `.sql`.
### Corrigido
- Seed DEMO (HY093), dashboard 500 (ORDER BY de agregado), catálogo público com cursos inativos, acentos via CLI, rolagem horizontal no celular, paralaxe após pausa, aviso de índice nulo para visitante.


## Etapa 01 — 22/11/2026
### Adicionado
- Backend PHP 8 + MySQL (PDO, prepared statements reais) com arquitetura em camadas (Core/Models/Services/Controllers/Views).
- Esquema: `escolas` (8 oficiais), `usuarios`, `login_tentativas`, `auditoria`. Instalador `bin/instalar.php`, `database/fpim_completo.sql`, `bin/criar_admin.php` (sem credenciais padrão).
- Login, logout (POST), pré-cadastro de cadete (pendente até ativação), painéis de cadete, professor e administração, “Meus dados”.
- CRUD de cadetes/contas: cadastro com validação, busca LIKE (nome, e-mail, usuário, matrícula), filtros (situação, Escola, perfil), ordenação por lista branca, paginação LIMIT/OFFSET (10/20/50), detalhes, edição, ativar/suspender/desativar, exclusão definitiva controlada, matrícula automática `FPIM-AAAA-NNNNN`, trilha de auditoria.
- Segurança: password_hash/verify (+ rehash), sessão com cookie HttpOnly/SameSite/Secure-em-HTTPS, regeneração de ID no login, expiração por inatividade (30 min), CSRF em todo POST, limite de tentativas (5 por conta / 20 por IP em 15 min), mensagens genéricas de login, tempo de resposta igual para conta inexistente, escape HTML em toda saída, CSP/nosniff/X-Frame-Options, `.htaccess` bloqueando tudo fora de `public/`.
- `painel.css` e `painel.js` (o visual da homepage não foi tocado).
- Testes de backend (73) e adaptação da suíte da v3 para a versão PHP.
### Alterado
- `cena-config.js`: `terra.periodoRotacao` 720 → **719.98**; `estacao.periodoGiro` 48 → **47.98**. Amplitude, eixos e estética inalterados.
- Homepage: destino dos links “Portal do Cadete” (cabeçalho e Acesso Rápido) e “Portal do Corpo Docente” → login real. Sem mudança visual.
### Corrigido durante os testes
- Listagem sem o parâmetro `por` causava divisão por zero (erro 500).
- Código 419 (CSRF) virava 500 no Apache → agora 403.
- Redirecionamento da raiz no Apache apontava para o caminho do disco.
- Ícones dos submenus sumiam nas páginas do painel (referência `<use>` alterada).
