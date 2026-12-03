# FPIM | Arquitetura MVC e Campus Digital multiversal

**Status:** implementação em desenvolvimento; não homologada com o MySQL 8 do usuário.
**Base:** cópia fiel do `fpim.zip` fornecido em 26/11/2026. A homepage não foi substituída.

## Conceito multiversal aplicado à arquitetura

A narrativa multiversal não representa ciência comprovada: é a linguagem **ficcional** da universidade.
Na interface, cada grande área constitui uma «dimensão»: Ingresso, Campus Acadêmico,
Diretoria, Secretaria, Docentes, Cursos e Projetos. O mesmo sistema central de sessão,
segurança e dados garante consistência entre as experiências visuais.

## Modelo MVC

1. `public/index.php` é o **front controller**: lista explicitamente GET/POST e confere CSRF nos POSTs.
2. `Controllers/` recebem dados da requisição, exigem perfil, validam e chamam Models/Services.
3. `Services/` guardam regras não dependentes de HTML, como `OrientacaoVocacional` e `CadastroUsuario`.
4. `Policies/Permissoes.php` centraliza regras de perfil de equipe e gestão.
5. `Models/` executam SELECT, INSERT, UPDATE e DELETE com PDO/prepared statements.
6. `Views/` exibem os dados com `e()` (`htmlspecialchars`), sem executar consultas SQL.
7. `public/assets/css/multiverso.css` e `public/assets/js/multiverso.js` são efeitos progressivos,
   sem dependências remotas e com `prefers-reduced-motion`.

### Fluxo de pré-cadastro com orientação

`GET orientacao → POST orientacao.resultado → OrientacaoVocacional::pontuar(6 respostas) →
Curso::todos() → sugestão top 3 → GET registro?curso_id=N → POST registro →
verificação do curso ativo → CadastroUsuario::validar() → Usuario::criar() (transação) →
preferencias_curso (mesma transação) → status PENDENTE → aprovação posterior do admin`.

O questionário não tem caráter psicométrico; não diagnostica aptidão e não determina aprovação.
O usuário pode escolher QUALQUER curso ativo por conta própria. O teste sugere **uma opção por
cada uma das três escolas com maior afinidade** para dar diversidade à recomendação.

### Matriz de permissões (verificação no servidor)

| Ação | Cadete | Docente | Diretoria | Administração |
|---|---|---|---|
| Consultar apenas as próprias notas e faltas | Sim | Não | Não | Não |
| Consultar agenda | Sim | Sim | Sim | Sim |
| Inscrever-se em projeto | Sim | Não | Não | Não |
| Lançar nota/frequência | Não | Apenas registros atribuídos | Sim | Sim |
| Vincular cadete à disciplina/docente | Não | Não | Sim | Sim |
| CRUD de cadetes | Não | Não | Sim | Sim |
| CRUD de equipe | Não | Não | Gerir docentes | Toda a equipe |
| CRUD de cursos | Não | Não | Sim | Sim |
| CRUD de agenda e projetos | Não | Não | Sim | Sim |
| Autoatribuir perfil administrativo | Não | Não | Não | Não pelo pré-cadastro |

**Importante:** a secretaria administrativa NÃO é o mesmo que a função pública de professor;
as contas de professor, diretoria e administração estão no CRUD independente `EquipeController`.
O CRUD de cadetes **força perfil=cadete**, ignora tentativa de elevar cargo e nunca mostra contas de staff.

## Rotas implementadas

- Público: ``, `login`, `registro`, `orientacao`, `orientacao.resultado`, `cursos`
- Cadetes: `painel`, `perfil`, `agenda`, `projetos`, `projetos.inscrever`
- Docentes: `painel`, `academico`, `academico.lancar`, `agenda`
- Diretoria/admin: `equipe`, `equipe.form`, `equipe.salvar`, `equipe.excluir`,
  `cadetes.*`, `cursos.form`, `cursos.salvar`, `cursos.excluir`,
  `academico.matricular`, `agenda.form`, `agenda.salvar`, `agenda.excluir`,
  `projetos.form`, `projetos.salvar`, `projetos.excluir`

Todos os POST exigem token CSRF. As exclusões exigem identificador exato. O banco impede
exclusão de cursos, docentes e cadetes com relacionamentos acadêmicos vinculados.

## Banco de dados

O banco original possui `usuarios`, `escolas`, `login_tentativas`, `auditoria`.
A migration 003 adiciona um perfil (`diretoria`) e sete novas tabelas:

- `cursos` — relação N:1 com `escolas`.
- `preferencias_curso` — curso de interesse do cadete, não matrícula efetiva.
- `disciplinas` — unidade curricular associada ao curso.
- `matriculas_disciplinas` — vínculo cadete/disciplina/docente e lançamento de notas/faltas.
- `agenda_academica` — aulas, provas, eventos e prazos.
- `projetos` — vagas e período de inscrições.
- `inscricoes_projetos` — cadetes inscritos, com restrição UNIQUE e controle transacional de vagas.


## Segurança: decisões explícitas

- Visibilidade do botão não substitui autorização por rota (Policy + Controller).
- PDO com emulação de prepared statements desabilitada.
- Mutações auditadas em `auditoria`.
- Senhas exclusivamente em `config.local.php` (fora do Git), nunca no código público.
- Pré-cadastro: situação sempre `pendente`, perfil sempre `cadete`, mesmo se o POST for forjado.
- Professor lança apenas no registro onde `docente_id` é seu ID.
- Ranking estudantil exibe somente a **posição do próprio cadete**.
- Matrículas em disciplina e projetos possuem FKs/índices de unicidade.

## Fases seguintes (não implementadas)

- Presenças por data de aula (atualmente há contadores por matrícula).
- Notas divididas por avaliações teóricas e práticas e a recuperação regulamentada.
- Calendário individual por turma e sala, histórico letivo por semestre.
- Painéis de cantina/refeitório e controle de estoque, custos, orçamento e recursos.
- Professores vinculados à escola e verificação de atribuição por coordenação.
- Programas de excelência/Comando de Frotas com critérios e TCC.
- Campeonato multiplayer: ficará separado, por decisão do usuário.

Não divulgar dados simulados como reais na apresentação.

## Complemento — quadro funcional e dataset fictício

- A migração `004_quadro_institucional.sql` acrescenta o perfil `funcionario` (somente acesso ao próprio portal, calendário e dados pessoais), a tabela de cargo/setor `vinculos_funcionais` e os marcadores idempotentes `registros_demo`.
- O CRUD de `EquipeController` inclui funcionários, professores, diretoria e administração; não inclui cadetes.
- A diretoria pode gerenciar docentes e funcionários, mas não eleva outra pessoa a diretor/admin nem altera contas de diretores/admins.
- Somente administrador pode gerir contas de diretoria e administração.
- Cargo e setor informativos **não concedem permissões**.
- Dataset de apresentação: 10 cadetes ativos, 16 docentes, diretora-geral e vice-diretora, 12 funcionários e 1 administrador demo, mais 20 matrículas, eventos e projetos fictícios.
- Consulte `CARGA_DEMONSTRACAO.md` para a carga segura, sem sobrescrever dados reais ou publicar senhas.
