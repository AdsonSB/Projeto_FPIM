# Progresso FPIM — estado real

_Atualizado em 22/11/2026 — checkpoint da Etapa 01._

| # | Item (prioridade do pedido) | Estado |
|---|---|---|
| 1 | Preservar integralmente a v3 | ✅ Homepage servida pelo PHP é idêntica byte a byte à v3, exceto o destino de 3 links (Portal do Cadete / Docente → login real). Suíte da v3: 152/152. |
| 2 | Ajustar parâmetros da animação | ✅ `periodoRotacao` 720 → 719.98 e `periodoGiro` 48 → 47.98 (−0,02 s). Confirmado em execução; HTML autossuficiente regenerado. |
| 3 | Estrutura PHP/MySQL | ✅ Controlador frontal, PDO, esquema, sementes das 8 escolas, instalador idempotente, SQL para phpMyAdmin. |
| 4 | Autenticação | ✅ Login/logout/pré-cadastro reais, sessões seguras, CSRF, limite de tentativas, painéis por perfil. |
| 5 | CRUD de cadetes | ✅ Create/Read (LIKE, filtros, ordenação, LIMIT/OFFSET)/Update/desativação + exclusão controlada, auditoria. |
| 6 | CRUD de cursos/disciplinas | ⏳ Próxima etapa (relacionamentos já planejados em `database/PLANEJAMENTO_ACADEMICO.md`). |
| 7 | Campus Digital integrado ao banco | 🟡 Parcial: painel do cadete com dados reais da conta; notas/frequência dependem do item 6. |
| 8–11 | Arena 3D, multiplayer, regras competitivas, testes de carga | ⏳ Não iniciados nesta execução (por decisão do pedido). A Arena da homepage continua sendo a prévia demonstrativa da v3. |
| 12 | Entrega final | ⏳ |

## O que é real × demonstrativo hoje
- **Real:** login, sessões, permissões, cadastro, pré-cadastro, CRUD de cadetes/contas, auditoria, MySQL.
- **Demonstrativo (herdado da v3):** páginas internas da homepage (Campus Digital de exemplo, Arena, ingresso simulado), que ainda não leem o banco.

## 26/11/2026 — Homologação técnica
- MVC reorganizado, 3 CRUDs completos, dashboard de notas, migrações versionadas, login fiel à referência.
- Testes: backend 207/207 (PHP e Apache), home 152/152, páginas internas 58/58, regras 25+11. Detalhes em `RELATORIO_HOMOLOGACAO.md`.
- Pendente: execução no Windows/MySQL80 do proprietário e publicação no GitHub.

## 29/11/2026 — Correções pós-entrega
- Cometa, cintilação e brasão animado (pixels originais); controle único de movimento.
- Administrador pelo terminal no Windows (assistente, senha oculta, diagnóstico, redefinição); política de senha única.
- Dashboard Acadêmico visível na homepage e no Campus; navegação declarativa; MVC sem HTML montado por regex.
- 877/877 testes (Linux, PHP 8.3, MariaDB, Apache, Chrome). Pendente: Windows/MySQL80, PowerShell, Firefox/Edge, GitHub.
