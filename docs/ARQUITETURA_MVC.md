# Arquitetura MVC, PDO e fluxo HTTP → MySQL

Documento técnico da organização do código PHP da FPIM (atualizado em 29/11/2026).

## Camadas

```mermaid
flowchart LR
  B[Navegador] -->|GET/POST ?r=rota| FC[public/index.php<br/>front controller]
  FC --> RT[Core/Router<br/>rotas.php · 404/405 · CSRF]
  RT --> CT[Controllers<br/>fluxo + validação]
  CT --> PO[Policies/Permissoes<br/>RBAC + escopo]
  CT --> SV[Services<br/>regras compostas]
  CT --> MD[Models<br/>SQL com prepare/bindValue]
  SV --> MD
  MD --> BM[Core/Model<br/>PDO · transações · paginação]
  BM --> DB[(MySQL 8<br/>utf8mb4 · FKs · CHECK)]
  CT --> VW[Views<br/>htmlspecialchars via e]
  VW --> B
```

| Pasta | Responsabilidade | Não faz |
|---|---|---|
| `public/` | Único diretório servido: `index.php`, CSS, JS, imagens, fontes | Não contém regra de negócio |
| `app/Core/` | Infraestrutura: `Router`, `Request`, `Controller`, `Model`, `Paginacao`, `Database`, `Session`, `Auth`, `Csrf`, `Validator`, `View`, `Migrador`, `Terminal` (entrada oculta/UTF-8 dos assistentes de `bin/`), `helpers.php` | Não conhece entidades da FPIM |
| `app/config/` | `config.php` (padrões), `config.local.php` (senha local, fora do Git), `rotas.php` | — |
| `app/Controllers/` | Lê a requisição (`Request`), autoriza (`Permissoes`), valida, chama Models/Services, renderiza ou redireciona com *flash* | Não escreve SQL |
| `app/Policies/` | `Permissoes`: quem pode cada ação e com qual escopo | Não acessa a sessão diretamente |
| `app/Services/` | Regras de negócio: `CadastroUsuario`, `GestaoEquipe`, `LimiteLogin`, `OrientacaoVocacional`, `PoliticaSenha` (regra única de senha: web, terminal e carga DEMO), `ContaAdministrativa` (contas criadas pelo operador local), `Navegacao` (itens de menu a partir da matriz RBAC) | Não renderiza HTML |
| `app/Models/` | Todo o SQL, sempre parametrizado; um Model por agregado (`Usuario`, `Curso`, `Escola`, `Academico`, `Desempenho`, `Agenda`, `Projeto`, `Auditoria`, `VinculoFuncional`) | Não lê `$_GET/$_POST` |
| `app/Views/` | Templates PHP; toda saída dinâmica passa por `e()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. `partials/`: `emblema` (brasão animado), `ceu_animado` (cometa + estrelas), `nav_topo_extra`, `nav_campus`, `sessao_topo`. `home/home.php`: homepage aprovada com 4 *slots* | Não consulta o banco nem decide permissão |
| `database/` | Migrações versionadas `001…005`, seeds `004/005`, `fpim_completo.sql` gerado | Não é servido pela web (`.htaccess`) |
| `bin/` | CLI: `instalar.php`, `migrar.php`, `popular_demo.php`, `criar_admin.php` (assistente), `diagnostico_acesso.php`, `redefinir_senha.php`, `gerar_sql_completo.php` | Recusa execução via web (`PHP_SAPI`) |

## Conexão e PDO

`Core/Database::pdo()` cria **uma** conexão por requisição (lazy) com:

- DSN `mysql:host=…;port=…;dbname=…;charset=utf8mb4`;
- `ERRMODE_EXCEPTION`, `DEFAULT_FETCH_MODE = FETCH_ASSOC`;
- `ATTR_EMULATE_PREPARES = false` (prepared statements reais no servidor MySQL);
- credenciais lidas de `app/config/config.local.php`, que não entra no Git nem no ZIP.

`Core/Model` é a classe base de todos os Models:

| Método | O que faz |
|---|---|
| `consulta($sql, $params)` | `prepare()` → `bindValue()` tipado (`PARAM_INT`, `PARAM_BOOL`, `PARAM_NULL`, `PARAM_STR`) → `execute()` |
| `um / todos / valor / executar` | Atalhos de leitura e escrita (`executar` devolve `rowCount`) |
| `transacao(callable)` | `beginTransaction/commit/rollBack`; reutiliza transação externa já aberta |
| `like($texto)` | Escapa `%`, `_` e `\` antes de montar `%texto%` |
| `paginar($colunas, $from, $params, $ordem, Paginacao)` | `COUNT(*)` + `LIMIT ? OFFSET ?` com inteiros vinculados |

**ORDER BY** nunca recebe texto do usuário: cada Model expõe `ORDENS` (lista branca) e o Controller usa `Request::opcao()`.

## Fluxo de uma requisição (exemplo: excluir curso)

1. `POST index.php?r=cursos.excluir` chega ao front controller, que envia cabeçalhos de segurança (CSP `script-src 'self'`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`) e inicia a sessão segura.
2. `Router` localiza a rota em `rotas.php`; método não previsto → **405**; rota inexistente → **404**; token CSRF ausente/inválido → **403**.
3. `CursoController::excluir()` exige perfil (`Permissoes::pode('cursos.gerir')`), carrega o curso por `Request::id()` (só dígitos) → 404 se não existir.
4. Confere a confirmação digitada (código do curso). Chama `Curso::excluir($id)` → `DELETE … WHERE id = ?`.
5. Se o MySQL recusar por chave estrangeira (SQLSTATE 23000), a tela explica e sugere **inativar**.
6. `Auditoria::registrar()` grava ação, alvo e IP (sem senhas); `voltar()` faz *redirect* com mensagem *flash*.

## Tratamento de erro

- Exceção não tratada → página 500 genérica, sem *stack trace*; detalhe técnico vai apenas para o log de erros do PHP (`error_log`), nunca para a tela.
- Formulário inválido → **422** com mensagens por campo (`erro_campo()`, `aria-invalid`, `aria-describedby`).

## Migrações

`php bin/migrar.php --status` lista cada passo como `aplicada`, `detectada` (estrutura já existia, aplicada à mão), `existe-sem-registro` ou `pendente`. `--aplicar --confirmo-backup` registra os detectados sem reexecutá-los e aplica apenas os pendentes, cada um verificando suas guardas `-- @verificar`. Detalhes em `docs/BANCO_DE_DADOS.md`.

## Front-end: camadas de CSS e módulos de JS

| Arquivo | Responsabilidade |
|---|---|
| `css/fpim.css` | Tokens, base e layout aprovados da homepage (composição intocada) |
| `css/fpim-componentes.css` | Componentes compartilhados com prefixo `fpim-`: sessão no topo, atalho do dashboard, brasão animado, céu (cometa/estrelas), botão de pausa do rodapé. Regras base com `:where()` para não sobrepor classes do layout aprovado |
| `css/fpim-emblema-geometria.css` | **Gerado** por `ferramentas/emblema/derivar_camadas.py` (geometria medida nos pixels) |
| `css/painel.css` | Páginas do Campus Digital (CRUDs, painéis, dashboard) |
| `css/login-portal.css` | Login de dois cards (consolidado: sem blocos de revisão sobrepostos) |
| `css/multiverso.css` | Efeitos de luz da homepage |
| `js/fpim-movimento.js` | Estado único de movimento (pausa, `prefers-reduced-motion`, aba oculta) para cena, SMIL e CSS nas páginas do Campus |
| `js/cena.js` + `cena-config.js` + `login-cena-config.js` | Renderizador WebGL original (Terra, estação 2,5D) |
| `js/login-portal.js` | Mostrar/ocultar senha |
| `js/app.js`, `js/multiverso.js` | Homepage aprovada (rotas por hash, busca, botão de pausa próprio) |
| `js/painel.js` | Menu responsivo e utilidades das páginas internas |

Nenhum script decide permissão: links são montados no servidor (`Navegacao` + `Permissoes`) e cada controller autoriza de novo.

## Exemplo completo de CRUD com PDO preparado (Cursos)

SELECT com LIKE (escapado por `Model::like()`), filtro, ordenação por lista branca (`ORDENS`) e `LIMIT/OFFSET` (`Model::paginar()`); INSERT, UPDATE e DELETE. A exclusão só é chamada pelo controller após confirmação digitada e CSRF; havendo vínculo, a FK `RESTRICT` recusa e a tela sugere inativar.


```php
// Trecho REAL de app/Models/Curso.php (linhas 44–72)
    public static function listar(array $f, Paginacao $pg, bool $somenteAtivos): array
    {
        $where = ['1=1']; $p = [];
        if (($f['q'] ?? '') !== '') { $where[] = '(c.nome LIKE ? OR c.codigo LIKE ?)'; $p[] = self::like($f['q']); $p[] = self::like($f['q']); }
        if (!empty($f['escola'])) { $where[] = 'c.escola_id = ?'; $p[] = (int)$f['escola']; }
        if ($somenteAtivos) $where[] = 'c.ativo = 1';
        elseif (($f['status'] ?? '') !== '') { $where[] = 'c.ativo = ?'; $p[] = $f['status'] === 'ativo' ? 1 : 0; }
        $ordem = (self::ORDENS[$f['ordem'] ?? 'nome'] ?? self::ORDENS['nome']) . ', c.id ASC';
        return self::paginar('c.*, e.nome AS escola_nome', 'FROM cursos c JOIN escolas e ON e.id = c.escola_id WHERE ' . implode(' AND ', $where), $p, $ordem, $pg);
    }

    public static function inserir(array $d): int
    {
        self::executar('INSERT INTO cursos (codigo, nome, escola_id, descricao, semestres, ativo) VALUES (?,?,?,?,?,?)',
            [$d['codigo'], $d['nome'], $d['escola_id'], $d['descricao'], $d['semestres'], $d['ativo']]);
        return self::ultimoId();
    }

    public static function atualizar(int $id, array $d): int
    {
        return self::executar('UPDATE cursos SET codigo = ?, nome = ?, escola_id = ?, descricao = ?, semestres = ?, ativo = ? WHERE id = ?',
            [$d['codigo'], $d['nome'], $d['escola_id'], $d['descricao'], $d['semestres'], $d['ativo'], $id]);
    }

    /** DELETE físico; FK RESTRICT bloqueia se houver disciplinas ou preferências vinculadas. */
    public static function excluir(int $id): int
    {
        return self::executar('DELETE FROM cursos WHERE id = ?', [$id]);
    }
```

`Model::consulta()` faz `prepare()` → `bindValue()` com o tipo certo (`PDO::PARAM_INT` para ids, `LIMIT` e `OFFSET`) → `execute()`.
