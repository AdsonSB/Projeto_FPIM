# FPIM — Checkpoint técnico da evolução multiversal (26/11/2026)

> **Cópia de desenvolvimento. NÃO publicada nem instalada no computador do usuário.**
> A versão original `fpim.zip` foi mantida intacta. Não entregar até o usuário solicitar.

## Escopo implementado na cópia

1. Painéis independentes por papel: **cadete**, **docente**, **diretoria**, **administração**, **funcionário**.
2. CRUD de **cadetes** separado do CRUD da **equipe institucional**; cada controller verifica os perfis permitidos no servidor.
3. **Segundo CRUD acadêmico independente — Cursos** (além de Cadetes e Equipe): filtro, busca `LIKE`, ordenação, paginação, INSERT/SELECT/UPDATE/DELETE, validação e CSRF.
4. Pré-cadastro exclusivo de cadete: matrícula pendente, seleção de curso existente no banco e associação à Escola Superior definida pelo curso.
5. Orientação exploratória de **seis questões**, pontuação por oito escolas, até três cursos recomendados e origem da escolha registrada; não é prova de ingresso nem avaliação psicológica.
6. Diário acadêmico: secretaria registra matrícula em disciplina + docente, docente autorizado lança notas/faltas/aulas; cadete vê somente o próprio histórico e sua posição por média.
7. Agenda acadêmica: aulas, provas, eventos e prazos, com criação/edição/exclusão restrita à gestão.
8. Projetos: secretaria publica e gerencia, cadetes inscrevem-se mediante verificação transacional de vagas.
9. Página institucional PHP própria, vinculada ao catálogo de oito escolas.
10. Camada visual **não destrutiva**: rastros e luzes orbitais, entrada cinematográfica, movimento de paralaxe controlado, portal durante troca de seção, efeito nos cards e feedback de quiz; respeito ao `prefers-reduced-motion` e botão original de pausar animações.
11. Migrations SQL incrementais 003/004; catálogo com 16 cursos iniciais, 16 disciplinas básicas e mais 16 disciplinas de demonstração. Não executei no banco MySQL real.
12. Documentação de arquitetura, permissões, migração e testes.

## Recursos futuros não implementados

- Financeiro, orçamento, controle de custos, compras, estoque, fornecedores, cantina e refeitório.
- Carga horária individual, horários semanais por turma, editais, módulos de prova de ingresso e transcrição de histórico completo.
- Serviço multiplayer e Arena competitiva; o jogo permanece fora do escopo desta etapa.
- Notificação por e-mail, alertas automáticos e exportação avançada de relatórios.

## Qualidade — evidências e limitações

- `php -l` aplicado a todos os arquivos PHP.
- `node --check` aplicado aos arquivos JS locais.
- `php tests/TesteNovosModulosSemBanco.php`: 25 testes de regras de quiz/permissões aprovados.
- HTTP sem banco: homepage, login e quiz carregados; visitante bloqueado das rotas protegidas; CSRF e quiz inválido tratados.
- Sem PDO MySQL neste ambiente: operações reais de banco **não foram homologadas**.
- A página institucional usa as escolas do banco e não pode passar no teste local sem MySQL; o erro 500 nesse ambiente é esperado e precisa ser retestado na máquina do usuário.
- O navegador automático desta sessão bloqueou o servidor local; o comportamento visual final ainda precisa de avaliação na máquina do usuário.

## Critérios para futura entrega

1. Fazer backup e preparar um ambiente de teste no MySQL Server 8.0.
2. Aplicar a migration incremental, seguida dos seeds, **somente após autorização**.
3. Testar operações reais dos três CRUDs e a separação entre cadetes/docentes/diretoria/administração.
4. Testar responsividade, acessibilidade, navegação e efeitos em Firefox/Chrome/Android.
5. Revisar nomes dos cursos propostos antes da publicação institucional.
6. Publicar uma versão com README/SQL/documentação coerentes e sem `config.local.php`, senhas ou logs.

## Complemento (26/11/2026): base de demonstração e equipe

- 80 cadetes de demonstração em 8 escolas e 16 cursos, todos com situação ativa apenas na carga local.
- 16 docentes, 1 diretora-geral com e-mail indicado pelo proprietário, 1 vice-diretora, 12 funcionários por setores e 1 administrador fictício: 111 contas no total.
- Novos `VinculoFuncional.php`, `GestaoEquipe.php`, view `painel/funcionario.php`, migration `004_quadro_institucional.sql`, dataset `007_dados_demonstracao.php` e carregador `bin/popular_demo.php`.
- 160 avaliações acadêmicas fictícias, agenda, projetos e inscrições de testes; **não são notas reais**.
- Dataset e senhas ainda **NÃO** foram carregados no MySQL do usuário.
- Modo de verificação sem MySQL: `php bin/popular_demo.php --verificar`.
- Senha da diretoria somente via variável de ambiente na execução do carregador, usando `password_hash()`; não consta texto puro em nenhum arquivo do projeto.
- Guia: `docs/multiverso/CARGA_DEMONSTRACAO.md`.
