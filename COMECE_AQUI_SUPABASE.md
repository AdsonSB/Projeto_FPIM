# FPIM — Início rápido para Supabase

**Esta versão não altera seu MySQL atual.** Para adaptar sua instalação no Windows:

1. Faça backup do projeto que já funciona e não substitua a pasta ativa antes de completar o teste.
2. Abra `README_SUPABASE.md` e decida se vai **importar os dados reais** ou **começar com uma base nova de demonstração**.
3. Use um **projeto novo, de testes**, no Supabase. Supabase > SQL Editor > cole e execute `supabase/migrations/001_schema.sql`.
4. Para projeto **novo sem dados MySQL a migrar**, execute `supabase/seeds/002_catalogo.sql`. Para preservar dados, **exporte e importe o MySQL antes de executar o seed** (veja README).
5. Copie o template local `app/config/config.local.example.php` → `app/config/config.local.php` e preencha com os parâmetros do **Session pooler na porta 5432** de Supabase > Connect, somente no servidor. Não imprima a senha.
6. No Windows, habilite `pdo_pgsql` e `mbstring` no `php.ini` utilizado pelo PHP, e execute `php bin/verificar_supabase.php`.
7. Execute o site pelo Apache ou servidor PHP e teste login, cadastro, consulta, filtro, atualização e exclusão antes de usá-lo em apresentação.
8. Leia `docs/STATUS_MIGRACAO_SUPABASE.md` e `docs/SUPABASE_HOMOLOGACAO.md` para entender o que está testado e o que ainda falta.

**Cuidado:** PostgreSQL/Supabase não satisfaz a exigência literal de MySQL no enunciado original sem aprovação do professor.
