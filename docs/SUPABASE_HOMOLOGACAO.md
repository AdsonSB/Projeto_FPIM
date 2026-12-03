# FPIM — Checklist de homologação PostgreSQL / Supabase

## Migração e integridade

- [ ] Projeto Supabase de testes conectado; nenhuma senha publicada.
- [ ] `supabase/migrations/001_schema.sql` executado com sucesso no SQL Editor.
- [ ] Schema `fpim` separado de `public` e não exposto à Data API.
- [ ] 13 tabelas, 4+ indexes, FKs e 3 triggers de atualizado_em conferidos.
- [ ] Se existia MySQL, exportação privada realizada; contagens idênticas tabela por tabela; IDs preservados; identidades reajustadas.
- [ ] Se demo opcional, exatamente 10 cadetes, 16 docentes, 2 direção, 12 funcionários, 1 administrador, 20+ matrículas; sem e-mails duplicados.
- [ ] Períodos letivos no formato AAAA/S e sem colisões (e.g. 2026/2).
- [ ] Cadastro e recuperação de senhas com password_hash/password_verify.

## Controle de acesso

- [ ] Cadete ativo acessa só seus dados; cadete pendente não entra.
- [ ] Professor acessa só turmas autorizadas; não modifica outra disciplina.
- [ ] Diretoria pode gerenciar cursos/equipe permitida; não eleva privilégios de admin.
- [ ] Funcionários não recebem administração sem permissão.
- [ ] Acesso direto a URL proibida retorna 403 ou redirecionamento seguro.
- [ ] Tentativas repetidas de login respeitam rate limit e expiração.
- [ ] CSRF e escaping HTML conferidos em todos formulários.

## CRUDs e dashboard

- [ ] Cadete: INSERT, SELECT, UPDATE, DELETE (com confirmação), busca ILIKE, filtro, ordenação e paginação.
- [ ] Curso: INSERT, SELECT, UPDATE, DELETE, busca parcial, filtro, ordenação, paginação.
- [ ] Equipe: criação, consulta, edição, exclusão; FKs impedem remoções indevidas.
- [ ] Lançamentos de nota de 0 a 10, frequência coerente, nota e faltas visíveis só para cadete autorizado.
- [ ] Projetos: limite de vagas e inscrição duplicada sob concorrência.
- [ ] Dashboard: totais, média, aprovação >= 8, frequência >= 85%, risco, agregação por curso/escola e filtros; compare SQL contra exemplos manuais.
- [ ] Validar filtros vazios, apostrofes, caracteres especiais, Unicode, páginas fora do alcance.

## UX e deploy

- [ ] Homepage intacta (imagens originais, rotação, cometa, bandeiras).
- [ ] Login do Cadete e Institucional funcionam com os perfis corretos.
- [ ] Mobile, desktop, teclado, redução de movimentos e desempenho.
- [ ] Instalação por terceiro apenas com README_SUPABASE.md; nenhuma credencial embutida.
- [ ] Documentar que PostgreSQL não atende ao requisito específico de MySQL sem anuência do professor.

**Status atual:** checklist NÃO executado em Supabase. Preencher somente com testes e evidências reais.
