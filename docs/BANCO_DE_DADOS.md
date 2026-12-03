> **NOTA DE COMPATIBILIDADE SUPABASE:** este documento descreve a versão histórica MySQL. Para a migração PostgreSQL, consulte `../README_SUPABASE.md` e `STATUS_MIGRACAO_SUPABASE.md`. Não execute SQL/MySQL desta documentação em Supabase.

# Banco de dados FPIM — modelo, dicionário e migrações

Gerado a partir do `information_schema` do banco de testes após `bin/instalar.php` (MariaDB 10.11, sintaxe compatível com MySQL 8). Charset `utf8mb4`, motor InnoDB, chaves estrangeiras com `RESTRICT` onde há histórico acadêmico.

## Diagrama entidade-relacionamento

```mermaid
erDiagram
  usuarios ||--o{ agenda_academica : "criado_por"
  escolas ||--o{ cursos : "escola_id"
  cursos ||--o{ disciplinas : "curso_id"
  projetos ||--o{ inscricoes_projetos : "projeto_id"
  usuarios ||--o{ inscricoes_projetos : "cadete_id"
  usuarios ||--o{ matriculas_disciplinas : "cadete_id"
  disciplinas ||--o{ matriculas_disciplinas : "disciplina_id"
  usuarios ||--o{ matriculas_disciplinas : "docente_id"
  usuarios ||--o{ preferencias_curso : "usuario_id"
  cursos ||--o{ preferencias_curso : "curso_id"
  usuarios ||--o{ projetos : "criado_por"
  usuarios ||--o{ registros_demo : "usuario_id"
  escolas ||--o{ usuarios : "escola_id"
  usuarios ||--o{ vinculos_funcionais : "usuario_id"
```

## Dicionário de dados

### `agenda_academica`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `titulo` | `varchar(150)` | não | - |  |
| `descricao` | `text` | sim | - | NULL  |
| `tipo` | `enum('aula','prova','evento','prazo')` | não | - |  |
| `inicio` | `datetime` | não | MUL |  |
| `fim` | `datetime` | sim | - | NULL  |
| `criado_por` | `int(10) unsigned` | sim | MUL | NULL  |

### `auditoria`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `bigint(20) unsigned` | não | PRI | auto_increment |
| `ator_id` | `int(10) unsigned` | sim | MUL | NULL  |
| `acao` | `varchar(40)` | não | - |  |
| `alvo_tipo` | `varchar(30)` | não | MUL |  |
| `alvo_id` | `int(10) unsigned` | sim | - | NULL  |
| `detalhes` | `text` | sim | - | NULL  |
| `ip` | `varchar(45)` | sim | - | NULL  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `cursos`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `escola_id` | `tinyint(3) unsigned` | não | MUL |  |
| `codigo` | `varchar(24)` | não | UNI |  |
| `nome` | `varchar(120)` | não | MUL |  |
| `descricao` | `text` | não | - |  |
| `semestres` | `tinyint(3) unsigned` | não | - | 4  |
| `ativo` | `tinyint(1)` | não | - | 1  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `disciplinas`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `curso_id` | `int(10) unsigned` | não | MUL |  |
| `codigo` | `varchar(24)` | não | UNI |  |
| `nome` | `varchar(120)` | não | - |  |
| `periodo` | `tinyint(3) unsigned` | não | - | 1  |
| `ativa` | `tinyint(1)` | não | - | 1  |

### `escolas`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `tinyint(3) unsigned` | não | PRI |  |
| `slug` | `varchar(30)` | não | UNI |  |
| `nome` | `varchar(80)` | não | UNI |  |
| `grupo` | `varchar(30)` | não | - |  |
| `ordem` | `tinyint(3) unsigned` | não | - |  |

### `inscricoes_projetos`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `projeto_id` | `int(10) unsigned` | não | PRI |  |
| `cadete_id` | `int(10) unsigned` | não | PRI |  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `login_tentativas`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `bigint(20) unsigned` | não | PRI | auto_increment |
| `chave` | `varchar(190)` | não | MUL |  |
| `ip` | `varchar(45)` | não | MUL |  |
| `sucesso` | `tinyint(1)` | não | - | 0  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `matriculas_disciplinas`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `bigint(20) unsigned` | não | PRI | auto_increment |
| `cadete_id` | `int(10) unsigned` | não | MUL |  |
| `disciplina_id` | `int(10) unsigned` | não | MUL |  |
| `docente_id` | `int(10) unsigned` | sim | MUL | NULL  |
| `periodo_letivo` | `varchar(16)` | não | MUL |  |
| `nota` | `decimal(4,2)` | sim | - | NULL  |
| `faltas` | `smallint(5) unsigned` | não | - | 0  |
| `aulas_dadas` | `smallint(5) unsigned` | não | - | 0  |
| `atualizado_em` | `datetime` | sim | - | NULL on update current_timestamp() |

Restrição `nota`: `` `nota` is null or `nota` >= 0 and `nota` <= 10 ``

Restrição `ck_frequencia_coerente`: `` `faltas` <= `aulas_dadas` ``

Restrição `ck_periodo_formato`: `` `periodo_letivo` regexp '^20[0-9]{2}/[12]$' ``

### `preferencias_curso`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `usuario_id` | `int(10) unsigned` | não | UNI |  |
| `curso_id` | `int(10) unsigned` | não | MUL |  |
| `origem` | `enum('escolha','questionario')` | não | - | 'escolha'  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `projetos`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `titulo` | `varchar(150)` | não | - |  |
| `descricao` | `text` | não | - |  |
| `vagas` | `smallint(5) unsigned` | não | - | 10  |
| `inscricoes_ate` | `date` | não | - |  |
| `ativo` | `tinyint(1)` | não | MUL | 1  |
| `criado_por` | `int(10) unsigned` | sim | MUL | NULL  |

### `registros_demo`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `chave` | `varchar(60)` | não | PRI |  |
| `usuario_id` | `int(10) unsigned` | não | UNI |  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |

### `schema_migrations`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `versao` | `varchar(60)` | não | PRI |  |
| `modo` | `enum('aplicada','detectada')` | não | - |  |
| `checksum` | `char(64)` | não | - |  |
| `aplicada_em` | `datetime` | não | - | current_timestamp()  |

### `usuarios`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `id` | `int(10) unsigned` | não | PRI | auto_increment |
| `matricula` | `varchar(16)` | sim | UNI | NULL  |
| `nome_completo` | `varchar(120)` | não | MUL |  |
| `usuario` | `varchar(30)` | não | UNI |  |
| `email` | `varchar(160)` | não | UNI |  |
| `senha_hash` | `varchar(255)` | não | - |  |
| `perfil` | `enum('cadete','professor','diretoria','admin','funcionario')` | não | MUL | 'cadete'  |
| `situacao` | `enum('pendente','ativo','suspenso','inativo')` | não | - | 'pendente'  |
| `escola_id` | `tinyint(3) unsigned` | sim | MUL | NULL  |
| `criado_em` | `datetime` | não | - | current_timestamp()  |
| `atualizado_em` | `datetime` | sim | - | NULL on update current_timestamp() |
| `ultimo_login` | `datetime` | sim | - | NULL  |
| `desativado_em` | `datetime` | sim | - | NULL  |

### `vinculos_funcionais`

| Coluna | Tipo | Nulo | Chave | Padrão / extra |
|---|---|:---:|:---:|---|
| `usuario_id` | `int(10) unsigned` | não | PRI |  |
| `cargo` | `varchar(100)` | não | MUL |  |
| `setor` | `varchar(100)` | não | MUL |  |
| `categoria` | `enum('docente','gestao','administrativo','tecnico','servicos')` | não | - |  |
| `admissao` | `date` | não | - |  |
| `atualizado_em` | `datetime` | sim | - | NULL on update current_timestamp() |

## Migrações versionadas

| Passo | Arquivo | Conteúdo |
|---|---|---|
| 001_esquema | `database/001_esquema.sql` | Tabelas base: `escolas`, `usuarios`, `login_tentativas`, `auditoria` |
| 002_escolas | `database/002_escolas.sql` | As oito Escolas Superiores |
| 003_campus_multiverso | `database/migrations/003_campus_multiverso.sql` | `cursos`, `preferencias_curso`, `disciplinas`, `matriculas_disciplinas`, `agenda_academica`, `projetos`, `inscricoes_projetos` |
| 004_quadro_institucional | `database/migrations/004_quadro_institucional.sql` | Perfil `funcionario`, `vinculos_funcionais`, `registros_demo` |
| 005_periodo_letivo_canonico | `database/migrations/005_periodo_letivo_canonico.sql` | Converte `2026.2` → `2026/2`, adiciona `CHECK ck_periodo_formato` e índice por período |
| seed_004 / seed_005 | `database/seeds/` | 16 cursos iniciais e 32 disciplinas |

Cada passo fica registrado em `schema_migrations` (criada pelo próprio `Migrador`).

```bash
php bin/migrar.php --status                     # somente leitura
php bin/migrar.php --aplicar --confirmo-backup   # depois de um mysqldump
php bin/instalar.php                            # banco VAZIO: cria tudo
php bin/gerar_sql_completo.php                  # regenera database/fpim_completo.sql
```

Proteções verificadas nesta entrega: rodar o instalador duas vezes não altera nada; importar `fpim_completo.sql` sobre um banco já populado falha antes de alterar dados; a carga DEMO aborta com *rollback* completo se encontrar um usuário real com o mesmo e-mail ou login.
