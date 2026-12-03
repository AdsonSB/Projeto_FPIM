# FPIM — Redução do demonstrativo para 10 cadetes

## O que foi alterado

- Dataset `database/seeds/007_dados_demonstracao.php`: contém exatamente **10 cadetes**; 2 nas escolas 1 e 2; 1 nas escolas 3, 4, 5, 6, 7, 8.
- Script `bin/popular_demo.php`: verifica a nova composição, gera **20 matrículas com nota/frequência** e distribui **10 inscrições por quatro projetos**.
- O CRUD de Cadetes mostra **5 por página** por padrão, para demonstrar `LIMIT` e `OFFSET` em duas páginas com apenas 10 alunos; ainda aceita 10, 20 e 50 por página.
- Diretora-geral, vice-diretora, 16 docentes, 12 funcionários e 1 administrador DEMO não foram alterados, para conservar os testes de permissões. Contagem total **41 contas** na carga.
- Não foram alterados os cursos, as oito escolas, a autenticação, o desenho do site ou o PDO.

## Como validar sem modificar o banco

```powershell
php bin/popular_demo.php --verificar
```

## Como instalar a base enxuta em banco novo

1. Após criar o schema PostgreSQL e executar o catálogo, configure a conexão segura em `config.local.php` fora do Git.
2. Faça backup e confirme que se trata de ambiente de desenvolvimento.
3. Use `php bin/popular_demo.php --verificar`.
4. Execute `php bin/popular_demo.php --executar --confirmo-backup`. As duas senhas são pedidas privadamente; não as exponha.
5. No Supabase SQL Editor, execute `supabase/diagnosticos/01_quantidade_demo.sql` para conferir a quantidade real.

## Se os 80 já tiverem sido inseridos no Supabase

**NÃO execute `DELETE FROM fpim.usuarios WHERE perfil='cadete'`.** Isso poderia apagar cadetes reais e quebrar vínculos.

1. Faça um backup verificado do Supabase.
2. Execute o arquivo **somente leitura** `supabase/diagnosticos/01_quantidade_demo.sql`.
3. Identifique exclusivamente as chaves `fpim-demo-cadete-011` até `fpim-demo-cadete-080`, nunca contas sem marcador DEMO.
4. Inspecione inscrições e matrículas ligadas a essas contas.
5. Se esses dados foram efetivamente criados como demonstração, prepare um script de limpeza transacional específico para esta instalação e teste em uma cópia; depois da autorização explícita, execute a limpeza.
6. Reexecute o seed de 10 cadetes, que é idempotente, e confira 10 contas DEMO.

**Não é possível concluir que a base remota foi reduzida sem executar e verificar SQL nela.** A redução deste pacote modifica a carga de demonstração para instalações futuras.

## PDO e banco

Menos contas = menos linhas e relatórios de demonstração. O PDO continua obrigatório e praticamente igual; seu custo de conexão não depende de haver 10 ou 80 cadetes. A base fica mais simples para apresentar, sem comprometer os CRUDs acadêmicos.
