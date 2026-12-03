# FPIM — Supabase PostgreSQL (versão de migração preparada)

**Origem**: `FPIM_homologacao_2026-11-29.zip` (entrega Claude). Este pacote é uma CÓPIA adaptada; os elementos visuais, assets e scripts de animação foram preservados.

> **IMPORTANTE**: o professor exige MySQL. Esta versão PostgreSQL deixa de cumprir esse item específico até autorização formal do professor. Não substitua a entrega MySQL sem essa autorização.

## Estado de execução

- Código adaptado e testes de sintaxe aprovados localmente.
- SQL PostgreSQL preparado para uso no Supabase em schema privado `fpim`.
- **Não instalado nem testado em uma conta Supabase real**: nenhuma conexão de usuário foi estabelecida nesta sessão.
- Arquivos de configuração local e senhas **não** estão neste ZIP.
- Autenticação permanece em PHP (hashes `password_hash` existentes). Não foi feita migração para Supabase Auth.

## Instalação no Windows, passo a passo

1. Crie um **projeto Supabase de testes** (não use banco de produção). Abra `Supabase > SQL Editor`.
2. Execute somente `supabase/migrations/001_schema.sql` (schema privado `fpim`, 13 tabelas de negócio + controle).
3. **Escolha um caminho:**
   - **A: Banco MySQL com dados existentes** — exporte com `php bin/exportar_mysql.php` após configurar `app/config/mysql.import.local.php`; execute `php bin/importar_postgres.php CAMINHO_DO_JSON --confirmo-backup`; então execute `supabase/seeds/002_catalogo.sql` no SQL Editor.
   - **B: Projeto novo sem dados MySQL a preservar** — execute `supabase/seeds/002_catalogo.sql` no SQL Editor. Depois, se desejar, rode a carga de 41 contas DEMO (10 cadetes e 31 pessoas de equipe) conforme abaixo.
   - NÃO execute A e B indiscriminadamente: importar exige banco PG vazio (sem escolas/cursos/usuários).
4. No dashboard do Supabase, clique em **Connect > Session pooler**, copie os parâmetros da conexão na **porta 5432** (host, database, usuário e a senha do banco de dados, NÃO a senha da conta do site). Em redes Windows IPv4, prefira Session pooler. TLS é obrigatório.
5. Em `C:\xampp\php\php.ini`, verifique `extension=pdo_pgsql` e `extension=mbstring` (reinicie terminal/Apache ao alterar). No PowerShell: `php -m | Select-String "pdo_pgsql|mbstring"`.
6. Copie `app/config/config.local.example.php` para `app/config/config.local.php`, preencha localmente host, porta 5432, banco `postgres`, usuário do pooler `postgres.<REF>`, senha e `schema=fpim`. Não compartilhe prints da senha ou commit esse arquivo.
7. Rode `php bin/verificar_supabase.php`. Se passar, rode `php bin/criar_admin.php` e faça login em `http://localhost:8000/index.php?r=login` ou no Apache de seu XAMPP.
8. Execute **todos** os testes de homologação em `docs/SUPABASE_HOMOLOGACAO.md` antes de publicar.

## Carga demonstrativa (opcional, ambiente desenvolvimento)

Somente após esquema + catálogo instalado, e somente em projeto de testes sem contas reais conflitantes:

```powershell
php bin/popular_demo.php --verificar
php bin/popular_demo.php --executar --confirmo-backup
```

O script solicita **duas senhas** no terminal: direção-geral e contas fictícias. Os hashes são gerados durante a execução; o pacote não contém as senhas. Os cadetes, professores, direção e equipe ficam ligados a cursos e registros acadêmicos.

## Comandos de migração pela CLI (alternativa ao SQL Editor)

```powershell
php bin/migrar.php --status
php bin/migrar.php --aplicar --confirmo-backup
php bin/verificar_supabase.php
```

Não use `bin/instalar.php` ou `bin/migrar.php` sem confirmar backup; o código não cria/destrói bancos Supabase, apenas instala o schema da aplicação.

## Segurança

- `fpim` **não** é schema exposto pela Data API do Supabase. Não habilite a exposição em API Settings.
- Não coloque chave `service_role`, connection string ou senha em JS, HTML ou em variáveis públicas.
- O navegador fala com PHP; somente PHP fala com o banco. As Policies PHP continuam obrigatórias.
- Para produção, usar usuário de banco de privilégios mínimos, TLS `verify-full`/CA confiável, backup e rotação de credenciais; `sslmode=require` é o mínimo de desenvolvimento.
- `storage/backups/*.json` contém hashes e dados pessoais. Guarde-o em pasta privada, fora do repositório, e elimine-o conforme política de retenção.
- A página de login institucional **não** permite autocadastro de direção/administradores.

## Limitações verificáveis

A versão ainda depende de **homologação no Supabase real**, incluindo interpretação de SQL, testes de desempenho e testes de permissão. Não considerar uma migração finalizada até que as 13 tabelas estejam criadas, os registros conferidos e os CRUDs completos validados com banco e credenciais reais.

## Compatibilidade

O projeto original MySQL foi mantido no arquivo de entrega do Claude. As migrações antigas estão preservadas em `database/legacy_mysql/` apenas como referência; **NÃO execute esses SQLs no Supabase**.

## Redução de cadetes fictícios (versão enxuta)

- O script `bin/popular_demo.php` agora prepara **10 cadetes** e **20 matrículas acadêmicas**, mantendo as oito escolas e o CRUD com paginação de 5 registros por tela.
- As 31 contas de equipe permanecem para testar as cinco categorias de autorização.
- **A alteração do seed NÃO apaga cadetes já gravados no Supabase.** Para conferir o banco, use `supabase/diagnosticos/01_quantidade_demo.sql` e só planeje a exclusão dos registros DEMO adicionais após backup.
- Nenhuma modificação no PDO é necessária: reduzir dados não altera o protocolo, a segurança ou a arquitetura da conexão.
