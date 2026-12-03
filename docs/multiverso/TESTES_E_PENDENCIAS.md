# FPIM multiverso — testes e pendências

## Testes efetuados na cópia isolada (26/11/2026)

- [x] Sintaxe PHP, incluindo controllers/views/models/rotas.
- [x] Sintaxe JS (Node `--check` nos scripts).
- [x] 25 testes de regras puras do questionário e de permissões (`tests/TesteNovosModulosSemBanco.php`).
- [x] Homepage, login e quiz públicos servidos por PHP devolveram HTTP 200.
- [x] Tela de login servida com HTTP 200.
- [x] GET do questionário serviu HTTP 200.
- [x] Visitante redirecionado das áreas acadêmica, equipe e agenda administrativa.
- [x] Rota inexistente devolveu HTTP 404.
- [x] CSS, JS e brasão novos servidos com HTTP 200.
- [x] Quiz incompleto/adulterado respondeu HTTP 422; ausência de CSRF respondeu HTTP 403.
- [ ] Página institucional via banco: sem `pdo_mysql` neste ambiente, respondeu HTTP 500. Revalidar no MySQL8 antes de entregar.
- [ ] Testes de INSERT/UPDATE/DELETE/SELECT contra MySQL 8 real (driver `pdo_mysql` ausente neste ambiente).
- [ ] Validação visual interativa em navegador real (o Chromium desta execução bloqueou localhost pela política do ambiente).
- [ ] Aplicar migrations 003 e 004 no MySQL8 do usuário **após backup e autorização**.
- [ ] Teste end-to-end com contas de perfis distintos e dados fictícios de testes.
- [ ] Audit trail pós-migração e testes de concorrência nas inscrições em projetos.
- [ ] Testes WCAG de teclado, foco, contraste e movimento reduzido.
- [ ] Teste responsivo em 360px/390px/768px/1366px/1920px.

## Casos negativos obrigatórios na máquina do usuário

1. Visitante solicita `r=equipe` → vai para login.
2. Cadete autenticado solicita `r=equipe.form`, `r=academico.lancar` → 403.
3. Diretor tenta alterar administrador existente → 403.
4. POST `registro` com `perfil=admin` → criado somente cadete pendente.
5. POST `cadetes.novo` com `perfil=admin` → criado somente cadete.
6. Professor tenta alterar nota de matrícula atribuída a outro → não altera, informa erro.
7. Quiz com 5 respostas / opção inválida → 422, nenhum resultado.
8. Pré-cadastro com `curso_id` inexistente/inativo → 422.
9. Tentativa de excluir curso vinculado a alunos/disciplinas → rejeitada pelas FKs.
10. Inscrição repetida no projeto → rejeitada pela chave composta.
11. Mais inscrições que vagas disponíveis → bloqueadas sob transação.
12. Média, notas e frequência exibidas somente com valores gravados; dados ausentes aparecem como “—” ou “Pendente”.
13. Trocar o tema para `prefers-reduced-motion: reduce` → efeitos opcionais não animam.
14. Troca de seções no portal → animação de portal aparece, não impede cliques ou foco.
15. Sem JavaScript → formulários, links e conteúdo de base continuam acessíveis.

## Critérios do enunciado atendidos por estrutura

- Dois CRUDs independentes: **Cadetes** + **Cursos** (e um terceiro CRUD de **Equipe**).
- Busca `LIKE` / filtro / ordenação / paginação: cadetes, cursos e equipe.
- `INSERT`, `SELECT`, `UPDATE`, `DELETE`: models preparados.
- PDO `prepare()`, `bindValue()`, `execute()`; exclusão com confirmação.
- MVC organizado, validadores e regras separados, escapes HTML, CSRF e controle de sessão.

**Cuidado:** conformidade de implementação não substitui homologação com MySQL real.

## Testes adicionais do quadro funcional

- [x] `php bin/popular_demo.php --verificar`: 80 cadetes, 16 docentes, 2 diretoras, 12 funcionários e um admin fictício, sem IDs de usuários duplicados no dataset.
- [x] Cadetes distribuídos 10 por escola e cinco por curso.
- [x] 25 testes de quiz e políticas, incluindo funcionário sem privilégio de gestão ou lançamento de notas.
- [x] Sintaxe de código PHP/JS da extensão conferida.
- [ ] Banco MySQL real: aplicar migrations e executar `bin/popular_demo.php --executar --confirmo-backup`.
- [ ] Reexecutar carregador e conferir que não duplica contas/notas nem redefine senhas.
- [ ] Login da Direção Geral com e-mail informado no terminal local; vice-diretora e funcionários possuem perfis corretos.
- [ ] Funcionário autenticado acessa somente `r=painel`, `r=agenda`, `r=perfil` e páginas públicas; `r=equipe` e `r=academico` são negadas.
- [ ] Conselho Diretor não altera conta administrativa ou outra conta de diretoria; administra docentes/funcionários.
- [ ] Verificar contagens e ranking de 80 cadetes, 16 docentes e 160 matrículas DEMO.
