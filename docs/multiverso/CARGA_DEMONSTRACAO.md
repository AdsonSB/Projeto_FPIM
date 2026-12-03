# FPIM — Carga fictícia enxuta para Supabase PostgreSQL

**Versão atual:** 10 cadetes fictícios distribuídos pelas 8 Escolas Superiores; 16 docentes, diretora e vice-diretora, 12 funcionários e 1 administrador de teste. **Total: 41 contas.**

- Cadetes: 2 nas escolas 1 e 2 e 1 nas escolas 3 a 8.
- 20 matrículas de disciplinas com notas e frequência fictícias.
- 4 projetos demonstrativos e 10 inscrições, 6 eventos de agenda.
- 16 disciplinas adicionais, para complementar as 16 do catálogo inicial.
- E-mails dos cadetes e funcionários com domínio reservado `.invalid`; e-mail institucional de direção fornecido pelo solicitante.
- Nenhum hash de senha ou credencial aparece neste arquivo ou no dataset.

## Instalação somente em ambiente de teste

1. Backup verificável do banco que já existe.
2. Configure PDO PostgreSQL no `app/config/config.local.php` (arquivo privado, não publicar).
3. Verifique e aplique o schema `supabase/migrations/001_schema.sql` e o catálogo `supabase/seeds/002_catalogo.sql` somente em projeto apropriado.
4. Valide sem escrever dados:

```powershell
php bin/popular_demo.php --verificar
```

5. Quando quiser inserir a carga demonstrativa e já tiver o backup, use:

```powershell
php bin/popular_demo.php --executar --confirmo-backup
```

O sistema solicita uma senha da Direção Geral e outra senha temporária das demais contas DEMO em modo oculto, aplica `password_hash()` e impede duplicatas. A conta de direção possui o e-mail fornecido pelo solicitante; troque qualquer senha de demonstração antes de colocar o site na internet.

## Verificação

No SQL Editor, execute `supabase/diagnosticos/01_quantidade_demo.sql` (somente SELECT). Confirme 10 cadetes DEMO, 20 registros acadêmicos referentes a esses cadetes e 41 contas DEMO no total.

**IMPORTANTE:** se o banco remoto já contiver 80 cadetes fictícios, a alteração deste código NÃO os remove. Consulte `docs/REDUCAO_PARA_10_CADETES.md`. Jamais exclua todos os cadetes sem filtrar os marcadores DEMO e validar dependências.
