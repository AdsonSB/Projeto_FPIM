# Estado verificável da conversão FPIM → Supabase PostgreSQL

Base: `FPIM_homologacao_2026-11-29.zip` fornecido pelo usuário.

## Implementações feitas nesta cópia

- A conexão server-side usa `PDO_PGSQL` com TLS obrigatório e `search_path=fpim,public`.
- SQL do schema privado: `supabase/migrations/001_schema.sql` (13 tabelas de negócio + `schema_migrations`).
- Catálogo idempotente de oito escolas, 16 cursos e 16 disciplinas: `supabase/seeds/002_catalogo.sql`.
- Arquivo combinado opcional para projeto **novo e vazio**: `supabase/setup_fpim.sql`.
- Models adaptados ao PostgreSQL (`ILIKE`, `ON CONFLICT`, `LASTVAL`, agregados e datas).
- Exportação de dados do MySQL original: `bin/exportar_mysql.php`.
- Importação de dados preservando os IDs e ajustando sequências: `bin/importar_postgres.php`.
- Gerenciamento de migrações: `bin/migrar.php`, `app/Core/Migrador.php`.
- Diagnóstico da conexão: `bin/verificar_supabase.php`.
- Carga opcional fictícia: `bin/popular_demo.php` com confirmação e validação.
- Migrações MySQL originais arquivadas em `database/legacy_mysql`.

## Resultados efetivamente medidos nesta execução

- 112 arquivos PHP aprovados em `php -l`.
- 9 scripts JS aprovados em `node --check`.
- 11 testes sem banco (`tests/TestePortalDuploSemBanco.php`) aprovados.
- 25 verificações sem banco (`tests/TesteNovosModulosSemBanco.php`) aprovadas.
- `php bin/popular_demo.php --verificar` validou 41 identidades únicas: 10 cadetes, 16 docentes, 2 diretoras, 12 funcionários e 1 admin.
- 59 recursos visuais binariamente idênticos aos do ZIP de origem.
- `tests/TesteAssistentesSemBanco.php` não executou integralmente porque `mbstring` não está instalado neste ambiente, embora o código compile.

## NÃO testado (bloqueia a homologação final)

- Execução do DDL contra um projeto Supabase PostgreSQL real.
- Conexão via PDO_PGSQL e credenciais de um projeto real (não disponíveis neste runtime).
- CRUDs, autenticação, importação de backup real, desempenho e segurança no banco remoto.
- Testes completos no Windows/XAMPP do usuário.

## Segurança

1. A integração proposta é **PHP MVC → PDO PostgreSQL → schema fpim privado**; não usa Supabase Auth nem expõe tabelas pela Data API.
2. **Nunca** exponha host/senha de conexão nos arquivos do navegador ou envie a senha pelo chat.
3. Mantenha `app/config/config.local.php` e `app/config/mysql.import.local.php` só no computador/servidor e fora do Git.
4. Os JSONs de exportação MySQL podem conter dados pessoais e hashes de senhas: armazenamento privado, backup e remoção controlada.
5. A exigência específica do professor de **MySQL** deixa de ser satisfeita com PostgreSQL; solicite autorização antes da entrega.

### Ajuste de escopo do demonstrativo
A carga local foi reduzida para **10 cadetes, 20 matrículas e 10 inscrições em projetos**. Relatórios de execução antigos, se existirem, são históricos e NÃO validam a nova carga. Não houve atualização automática do banco remoto.
