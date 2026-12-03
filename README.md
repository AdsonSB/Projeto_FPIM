> **VERSÃO SUPABASE:** o documento principal de instalação deste pacote é `README_SUPABASE.md`. Os comandos de MySQL abaixo foram preservados como referência histórica da entrega acadêmica.

> **Versão PostgreSQL/Supabase**: comece por [README_SUPABASE.md](README_SUPABASE.md). A seção abaixo é o README histórico da versão MySQL e pode conter comandos antigos.

---

# FPIM — Faculdade de Pilotos Intergalácticos do Multiverso

**Projeto acadêmico "My Crazy University"** · portal institucional + Campus Digital em PHP 8 / MySQL 8 (PDO, MVC), com identidade visual espacial.

> Universidade **fictícia**. Todos os nomes de docentes, cadetes e funcionários exibidos são dados de demonstração.
> A Arena FPIM (jogo) é um módulo futuro e **não** faz parte desta entrega.

## Integrantes do grupo

| Nome | RA / matrícula | Papel no projeto |
|---|---|---|
| _(preencher)_ | | |
| _(preencher)_ | | |

## O que o sistema faz

- **Homepage** (`index.php`) com a cena da megaestação entre a Terra e Marte, cursos em destaque vindos do banco e acesso aos portais.
- **Página institucional** (`?r=institucional`): história, oito Escolas Superiores com seus cursos, quadro docente (fictício) e curiosidades.
- **Orientação vocacional** em 6 perguntas (`?r=orientacao`) que sugere até três cursos ativos do catálogo.
- **Portal de acesso** com dois cards (Cadete × Institucional); o servidor confere se o perfil pertence ao card escolhido.
- **Três CRUDs completos** (INSERT, SELECT, UPDATE, DELETE com confirmação): **Cadetes**, **Cursos Superiores** e **Equipe institucional**.
- **Diário acadêmico** (docente lança nota e frequência só das suas turmas), calendário e projetos estudantis.
- **Dashboard Acadêmico** (notas e frequência calculadas no MySQL) para diretoria e administração (`?r=dashboard`): aba na barra superior, botão **Dashboard** na homepage depois do login e item no menu do Campus Digital.
- **Identidade animada sem redesenho**: brasão com anel, estrela e ramos animados (camadas derivadas dos pixels originais), cometa e estrelas cintilantes no login e no pré-cadastro; tudo pausável e desligado com "reduzir movimento". Ver [`docs/ANIMACOES_E_ACESSIBILIDADE.md`](docs/ANIMACOES_E_ACESSIBILIDADE.md).

| Área | Rota (`public/index.php?r=…`) | Quem acessa |
|---|---|---|
| Início / Institucional / Cursos / Orientação | `''`, `institucional`, `cursos`, `orientacao` | Todos |
| Login / Pré-cadastro | `login`, `registro` | Visitante |
| Meu painel | `painel` | Qualquer conta ativa (tela por perfil) |
| CRUD Cadetes | `cadetes` | Diretoria, admin |
| CRUD Cursos | `cursos` (+ `cursos.form`, `cursos.excluir`) | Leitura pública; edição diretoria/admin |
| CRUD Equipe | `equipe` | Diretoria (só docentes e funcionários), admin |
| Diário acadêmico | `academico` | Docente (escopo próprio), diretoria, admin |
| Meu painel × Dashboard Acadêmico | `painel` × `dashboard` | Toda conta × diretoria/admin |

Matriz completa: [`docs/MATRIZ_DE_PERMISSOES.md`](docs/MATRIZ_DE_PERMISSOES.md).

## Tecnologia

- PHP 8.1+ orientado a objetos, MVC próprio (sem framework): front controller, roteador, Controllers, Models, Services e Policies.
- MySQL 8 via **PDO** com `prepare()`, `bindValue()` tipado e `execute()`, `ATTR_EMULATE_PREPARES=false`, transações, FKs e `CHECK`.
- HTML5, CSS3, JavaScript sem bibliotecas; WebGL na cena da homepage e do login.

## Instalação (Windows + XAMPP + MySQL 8)

Ambiente de referência: projeto em `C:\xampp\htdocs\fpim`, **Apache do XAMPP** ligado, **MySQL Server 8 independente** (serviço `MySQL80`, porta 3306). **Não inicie o MySQL do XAMPP** — ele disputaria a porta 3306.

### 1. Configuração local (uma vez)

```powershell
cd C:\xampp\htdocs\fpim
copy app\config\config.local.example.php app\config\config.local.php
notepad app\config\config.local.php      # preencha usuário/senha do SEU MySQL
```

`config.local.php` está no `.gitignore` e não vai para o ZIP nem para o GitHub.

### 2a. Banco NOVO (vazio)

```powershell
mysql -u root -p -e "CREATE DATABASE fpim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
C:\xampp\php\php.exe bin\instalar.php
```

O instalador aplica as migrações `001…005` e os seeds de cursos/disciplinas, registrando cada passo em `schema_migrations`. Rodar de novo não altera nada.
Alternativa sem PHP: importar `database/fpim_completo.sql` (somente em banco vazio).

### 2b. Banco que JÁ EXISTE com dados

```powershell
mysqldump -u root -p fpim > backup_fpim_AAAA-MM-DD.sql          # 1) backup obrigatório
C:\xampp\php\php.exe bin\migrar.php --status                     # 2) só leitura: o que falta
C:\xampp\php\php.exe bin\migrar.php --aplicar --confirmo-backup  # 3) aplica só o pendente
```

Passos que já existiam no banco (aplicados à mão) aparecem como **detectada** e são apenas registrados, sem reexecução. A migração 005 converte períodos `2026/2` → `2026/2`. **Não** importe `fpim_completo.sql` sobre um banco com dados.

### 3. Contas

- **Base DEMO (opcional, 41 contas: 10 cadetes, 16 docentes, 2 diretoras, 12 funcionários, 1 admin):**
  ```powershell
  C:\xampp\php\php.exe bin\popular_demo.php --verificar                     # confere o plano sem gravar
  C:\xampp\php\php.exe bin\popular_demo.php --executar --confirmo-backup    # pede as senhas de forma oculta
  ```
  O script pede a senha da Direção Geral (conta `direcao.geral`, e-mail definido pelo proprietário) e uma senha comum para as contas DEMO. As senhas são digitadas pelo operador, gravadas só como `password_hash` e **nunca** ficam em arquivo, SQL, log ou commit. Se encontrar um usuário real com o mesmo login ou e-mail, desfaz tudo (*rollback*).
- **Administrador técnico (primeira conta mestre):** assistente no terminal — pergunta campo a campo, explica cada recusa e oculta a senha (inclusive no Windows):
  ```powershell
  C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\criar_admin.php
  ```
  Depois, entre pelo card **Acesso Institucional** e crie a diretoria, docentes e funcionários em **Campus Digital → Equipe**.
- **Login não funciona?** `C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\diagnostico_acesso.php` mostra o motivo real (conta inexistente, situação, card errado, bloqueio) sem expor senhas. Esqueceu a senha? `bin\redefinir_senha.php`.
- Guia completo: [`docs/CRIACAO_ADMINISTRADOR.md`](docs/CRIACAO_ADMINISTRADOR.md). Não existe usuário ou senha padrão.

### 4. Abrir

`http://localhost/fpim/` (redireciona para `public/`). Apenas `public/` é servido; `app/`, `database/`, `docs/`, `bin/`, `storage/` e `tests/` respondem **403** por `.htaccess`.

## Estrutura MVC

```text
fpim/
├── public/                 # ÚNICA pasta servida: index.php (front controller) + assets
├── app/
│   ├── config/             # config.php, config.local.php (privado), rotas.php
│   ├── Core/               # Router, Request, Controller, Model (PDO), Paginacao, Database,
│   │                       # Session, Auth, Csrf, Validator, View, Migrador, Terminal, helpers
│   ├── Controllers/        # 12 controllers (Home, Institucional, Auth, Cadete, Curso, Equipe,
│   │                       # Academico, Dashboard, Agenda, Projeto, Painel, Orientacao)
│   ├── Models/             # Usuario, Curso, Escola, Academico, Desempenho, Agenda, Projeto, ...
│   ├── Services/           # CadastroUsuario, GestaoEquipe, LimiteLogin, OrientacaoVocacional,
│   │                       # PoliticaSenha, ContaAdministrativa, Navegacao
│   ├── Policies/           # Permissoes (RBAC + escopo)
│   └── Views/              # templates (e() = htmlspecialchars); partials/: emblema, ceu_animado, navegação
├── database/               # 001, 002, migrations/003–005, seeds/, fpim_completo.sql
├── bin/                    # instalar, migrar, popular_demo, criar_admin, diagnostico_acesso,
│                           # redefinir_senha, gerar_sql_completo
├── ferramentas/emblema/    # derivação reprodutível das camadas do brasão (a partir dos pixels originais)
├── tests/                  # backend (HTTP + MySQL), frontend (Playwright), cli (terminal), sem banco
└── docs/                   # auditoria, arquitetura, banco, permissões, dashboard, animações, admin, homologação
```

Detalhes: [`docs/ARQUITETURA_MVC.md`](docs/ARQUITETURA_MVC.md) · [`docs/BANCO_DE_DADOS.md`](docs/BANCO_DE_DADOS.md) · [`docs/MATRIZ_DE_PERMISSOES.md`](docs/MATRIZ_DE_PERMISSOES.md) · [`docs/DASHBOARD_E_NAVEGACAO.md`](docs/DASHBOARD_E_NAVEGACAO.md) · [`docs/ANIMACOES_E_ACESSIBILIDADE.md`](docs/ANIMACOES_E_ACESSIBILIDADE.md) · [`docs/CRIACAO_ADMINISTRADOR.md`](docs/CRIACAO_ADMINISTRADOR.md) · [`docs/AUDITORIA_INICIAL.md`](docs/AUDITORIA_INICIAL.md).

## Requisitos do enunciado → onde estão

| Requisito | Implementação |
|---|---|
| Homepage `index.php` | `public/index.php` → `HomeController` |
| Página institucional | `?r=institucional` |
| ≥ 2 CRUDs com INSERT/SELECT/UPDATE/DELETE | Cadetes, Cursos, Equipe |
| PDO `prepare` / `bindValue` / `execute` | `app/Core/Model.php::consulta()` usado por todos os Models |
| Validações | `Core/Validator` + `Services/CadastroUsuario`; erros 422 por campo |
| `LIKE`, filtros, ordenação | listas de Cadetes, Cursos, Equipe, Diário e Dashboard (`Model::like()`, `ORDENS` em lista branca) |
| `LIMIT` / `OFFSET` | `Model::paginar()` + `Core/Paginacao` + `Views/layout/_paginacao.php` |
| Confirmação de exclusão | telas `excluir.php` exigindo digitar o usuário/código, via POST com CSRF |
| `htmlspecialchars` | helper `e()` em todas as views |
| MVC | estrutura acima |

## Testes

```bash
# Regras sem banco
php tests/TesteNovosModulosSemBanco.php
php tests/TestePortalDuploSemBanco.php
php tests/TesteAssistentesSemBanco.php       # política de senha, script do PowerShell, navegação

# Integração HTTP + MySQL (cria e apaga registros "tst…"; use banco de desenvolvimento)
FPIM_URL=http://localhost/fpim/public/index.php FPIM_DEMO_SENHA=… FPIM_DB="mysql --defaults-extra-file=meu_mysql.cnf fpim" \
  python3 tests/backend/test_backend.py

# Navegador (Playwright + Chrome; axe-core opcional)
FPIM_PHP=1 python3 tests/frontend/testes_fpim.py http://localhost/fpim/public/index.php saida
FPIM_DEMO_SENHA=… python3 tests/frontend/testes_paginas_internas.py
FPIM_DEMO_SENHA=… python3 tests/frontend/testes_animacoes_navegacao.py   # cometa, estrelas, brasão, pausa, dashboard

# Assistentes de terminal num terminal real (pexpect), em banco DESCARTÁVEL recriado pelo teste
FPIM_DB_VAZIO=fpim_cli FPIM_URL=http://127.0.0.1:8081/index.php python3 tests/cli/test_assistentes_cli.py
```

`FPIM_DB_NOME=<banco>` (somente linha de comando) aponta os scripts de `bin/` para outro banco, útil em testes; o site ignora essa variável.

Resultados da última execução (29/11/2026: 877/877) estão em `tests/**/resultado_*.md`, em [`docs/TESTE_DE_HOMOLOGACAO_ATUAL.md`](docs/TESTE_DE_HOMOLOGACAO_ATUAL.md) e no [`RELATORIO_HOMOLOGACAO.md`](RELATORIO_HOMOLOGACAO.md).

## GitHub

O repositório remoto ainda **não** foi criado/publicado. Antes do `git push`, confira que `git status` não lista `app/config/config.local.php`, `storage/logs/*` nem dumps `.sql` de backup.

## Créditos

Arte, brasão, lockup e cenas: assets originais do projeto FPIM. Fontes Montserrat e Open Sans sob SIL Open Font License (licenças em `public/assets/fonts/`).
