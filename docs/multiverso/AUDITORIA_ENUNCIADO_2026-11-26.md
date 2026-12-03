# FPIM — Auditoria de conformidade ao enunciado "My Crazy University"

**Data:** 26/11/2026. **Objeto:** cópia de desenvolvimento `FPIM_MULTIVERSO_DEV_NAO_ENVIAR.zip`; não representa a versão instalada em XAMPP. **Decisão:** NÃO homologado para entrega até os testes de MySQL e a publicação documental.

## Legenda
- **Implementado no código:** foram encontrados arquivos/rotas/consultas, mas isso não garante funcionamento com MySQL instalado.
- **Parcial:** parte do requisito está demonstrada, mas a documentação ou a evidência de execução é incompleta.
- **Pendente:** não se comprovou o cumprimento.

| Nº | Critério do enunciado | Evidência | Conclusão |
|---|---|---|---|
| 1 | Página inicial `index.php`: nome, slogan, tema, cursos, diferenciais e links | `index.php` redireciona a `public/index.php`; `app/Views/home/home.html` traz identidade, lema, 8 escolas, diferenciais e links ao catálogo, mas não destaca diretamente cursos individuais na primeira página | Parcial: listar cursos reais em seção na homepage e fixar slogan oficial |
| 2 | Página institucional | `r=institucional`, `InstitucionalController`, `Views/institucional/index.php`: história, missão, visão, valores, estrutura, ingresso, 8 escolas; depende de MySQL | Implementada, execução com banco pendente |
| 3 | Dois CRUDs diferentes | `CadeteController` + `Usuario`; `CursoController` + `Curso` (terceiro de `EquipeController`); criam/listam/editam/excluem | Implementados, ciclo real MySQL pendente |
| 4 | MySQL, PDO, prepared statements e `prepare`, `bindValue`, `execute` | `Core/Database.php`, `Models/Usuario.php`, `Models/Curso.php`; `ATTR_EMULATE_PREPARES=false` | Implementado, conexão MySQL pendente |
| 5 | Validação | `Services/CadastroUsuario`, `Core/Validator`, validações de cursos/equipe e quiz; mensagens e HTTP 422 | Implementado, testes positivos/negativos com banco pendentes |
| 6 | LIKE, filtro e ordenação | `Usuario::listar`, `Curso::listar` e views com pesquisa/filtros; colunas de ordenação em lista permitida | Implementado, consulta real pendente |
| 7 | Paginação LIMIT/OFFSET, preservação de parâmetros | `Usuario::listar`, `Curso::listar`; links de paginação mantêm os filtros | Implementado, conferir com 80 cadetes carregados |
| 8 | Edição e exclusão por ID, confirmação e UPDATE/DELETE | Views/forms e controllers de cadetes/cursos/equipe; confirmação e restrições FK | Implementado, execução real pendente |
| 9 | Segurança: htmlspecialchars/prepared | `Core/helpers.php::e`, CSRF para POST, `Auth`, parâmetros PDO; testes de rotas e CSRF | Implementado; auditoria adicional de segurança recomendada |
| 10 | Organização | Separação MVC em `app/{Controllers,Models,Services,Views,Core,Policies}` e pasta public/database/docs | Implementado |
| 11 | Embelezamento/identidade própria | Paleta FPIM, homepage WebGL, Terra/estação originais, cartões de login e animações; cinco assets centrais idênticos ao ZIP de origem | Implementado no código; homologação visual em navegador pendente |
| 12 | Documentação sistêmica | `README.md`, `docs/multiverso/*`, SQL e tabelas; faltam quadro completo de campos, problemas/soluções formalizados em um único relatório e integrantes | Parcial |
| 13 | GitHub e README reproduzível | README, SQL, código e imagens presentes; integrantes ainda como placeholder; não há evidência de Git remoto/publicação e instalação limpa não testada | Pendente |

## Bateria executada nesta auditoria
- **73 arquivos PHP:** `php -l`, todos sem erro.
- **8 arquivos JavaScript:** `node --check`, todos sem erro.
- **25** testes `TesteNovosModulosSemBanco.php` + **11** testes `TestePortalDuploSemBanco.php`: todos passaram.
- `php bin/popular_demo.php --verificar`: 80 cadetes, 16 docentes, 2 diretoras, 12 funcionários e 1 admin; unicidade e distribuição de demo coerentes.
- HTTP local (PHP sem banco): homepage 200; login 200; quiz GET 200; rota desconhecida 404; assets login 200; visitantes em cadetes/equipe recebem redirecionamento ao login; CSRF ausente retorna 403; quiz incompleto/adulterado retorna 422.
- Institucional e cursos retornam 500 neste ambiente pela **ausência de `pdo_mysql`**; não é evidência de defeito do SQL, nem aprovação da funcionalidade.
- Cinco imagens centrais (`hero-cena.jpg`, `hero-cena-mobile.jpg`, `brasao.png`, `lockup.png`, `estrelas.png`) têm hashes iguais aos arquivos do ZIP original.
- Arquivo ZIP de desenvolvimento não contém `app/config/config.local.php` nem logs reais; inclui apenas `storage/logs/.gitkeep`.

## Bloqueadores antes de declarar conclusão
1. **Executar em ambiente de teste com MySQL 8**: backup, migrações 003/004, seeds, cadastrar/consultar/editar/excluir cursos/cadetes/equipe; testar FKs e recuperação de erros.
2. **Carregar ou criar dados de teste**: 111 contas demonstrativas ainda não importadas no MySQL do usuário; comprovar paginação, LIKE, filtro e ordenação com os 80 cadetes.
3. **Login e autorização por perfis**: login institucional/cadete, restrições de docentes e funcionários, aprovação de cadetes e edição/exclusão por ID.
4. **Validar interface real**: desktop/mobile, movimentos localizados no tecido do card, giro da estação, rotação lenta da Terra, cintilação de estrelas, foco/teclado e `prefers-reduced-motion`.
5. **Completar conteúdo de entrega**: cursos em destaque na home, slogan oficial, lista dos integrantes, documentação de tabela/colunas, fluxo HTTP→PHP→validação→PDO→MySQL, testes de instalação limpa e repositório GitHub.

## Melhorias sem caráter obrigatório no enunciado
- O quiz vocacional de seis questões e painéis cadete/docente/diretoria estão implementados estruturalmente, mas exigem teste real com banco.
- Contadores agregados de faltas e notas não equivalem a uma gestão acadêmica completa com presença por aula, avaliações teóricas/práticas individuais, cantina e orçamento.
- O jogo multiplayer não é parte dos requisitos obrigatórios do projeto My Crazy University.
- A carga demonstrativa usa período `2026.2` enquanto o formulário de matrícula valida `2026/2`; padronizar antes da homologação, embora a coluna aceite ambos.
- A conta de diretoria de demonstração ainda depende da importação em terminal local e senha temporária; não considerar o acesso testado. Usar senha forte antes da publicação.

**Conclusão:** 10 requisitos apresentam implementação identificável, 2 estão parciais (1 e 12) e 1 está pendente (13). **Nenhum CRUD novo está homologado end-to-end no MySQL 8 do usuário.** A homologação deve ser realizada antes de concluir a entrega, sem reimportar destrutivamente o banco existente.
