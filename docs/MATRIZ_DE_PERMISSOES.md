# 11 — PERMISSÕES POR PERFIL, ESCOPO E AÇÃO (RBAC + ABAC)

## Princípios obrigatórios

- **Perfil ≠ cargo ≠ escola ≠ status ≠ categoria visual do login**.
- Papéis válidos no backend após migração 004: `cadete`,`professor`,`diretoria`,`admin`,`funcionario`.
- Diretora-geral e vice-diretora são **duas contas** de `diretoria`; cargo funcional diferencia atribuições, mas não concede superpoderes automáticos.
- Funcionário da secretaria, refeitório, manutenção, biblioteca ou TI **não tem privilégios administrativos por usar o portal institucional**.
- Professor só pode consultar/alterar dados acadêmicos dos cadetes **vinculados às suas turmas/matrículas**.
- Cadete só consulta dados seus; ranking público, se houver, deve ser anonimizado ou com consentimento.
- Negação por padrão; cada ação autentica e autoriza no servidor antes de consultar ou alterar.

## Matriz-alvo para a entrega acadêmica

Legenda: `P` permitido; `E` permitido sob escopo; `N` proibido; `D` desenhar depois (não implementado).

| Recurso/ação | Cadete | Docente | Diretoria | Admin | Funcionário |
|---|:---:|:---:|:---:|:---:|:---:|
| Ler homepage/institucional/cursos públicos | P | P | P | P | P |
| Ler próprio perfil | P | P | P | P | P |
| Editar dados limitados do próprio perfil | E | E | E | E | E |
| Consultar próprias notas/faltas/disciplinas | P | N | N | N | N |
| Consultar cadetes de disciplina atribuída | N | E | P | P | N |
| Lançar notas/frequência | N | E | P | P | N |
| Inscrever-se em projeto estudantil | P | N | N | N | N |
| Consultar agenda geral | P | P | P | P | P |
| Cadastrar/editar/excluir evento ou projeto | N | N | P | P | N |
| CRUD de cadetes | N | N | P | P | N |
| CRUD de cursos | N | N | P | P | N |
| CRUD de docente comum | N | N | E | P | N |
| CRUD de funcionário comum | N | N | E | P | N |
| CRUD de diretores/admins | N | N | N | E | N |
| Promover a si mesmo por POST | N | N | N | N | N |
| Aprovar pré-cadastros | N | N | E | P | N |
| Ler audit trail institucional | N | N | E | P | N |
| Controle de cantina/estoque/financeiro | N | N | D | D | D |

## Casos de abuso obrigatórios

1. Cadete altera `?id=` de outro aluno em nota/disciplinas → negação.
2. Docente substitui `matricula_id` por registro de outro professor no POST → negação **e nenhuma linha alterada**.
3. Diretoria tenta editar `perfil=admin` → negação; idem autoelevação e diretoras se a política não permitir.
4. Funcionário tenta rota `equipe.salvar`, `academico.lancar` ou `cadetes.excluir` → negação.
5. POST público para registro enviando `perfil=admin`/`situacao=ativo` → servidor força cadete/pendente e audita se apropriado.
6. Card do cadete com conta institucional válida → não aceita acesso ao ambiente errado; card institucional com cadete idem. Sem conceder role pela flag do form.
7. Usuário suspenso/inativo/pendente tenta autenticar → bloqueio correspondente sem expor detalhes desnecessários.
8. Usuário autorizado a listar curso não pode necessariamente deletar curso; autorizar por ação.
9. Identificadores inexistentes não podem revelar dados privados; 403/404 consistente sem enumeração excessiva.
10. Dois operadores alteram ao mesmo tempo status de projeto/vagas → transação/unique impede duplicação.

## Implementação sugerida

`Permissoes::pode($acao, $autor, $registro = null)` / policies especializadas. Controllers verificam ação antes de chamar o modelo e fazem a leitura filtrada por dono/atribuição. Em migrations posteriores, mapa de permissões por setor pode ser uma tabela independente, **somente se houver necessidade testada**. Nenhum acesso é conferido por uma classe CSS, atributo do botão ou JavaScript client-side.

## Orientação para apresentação

Ter contas fictícias distintas de cadete, docente, diretor, vice, funcionário e admin; não mostrar senhas. Demonstrar lado a lado como o mesmo link é autorizado ou negado para cada perfil. Mostrar que diretoria tem gestão acadêmica e administração pode administrar acessos, mas não que todas as contas do “portal institucional” possuem os mesmos privilégios.

---

## Implementação conferida nesta versão (26/11/2026)

A matriz acima é aplicada por `app/Policies/Permissoes.php` (constante `MATRIZ`, negação por padrão e exigência de `situacao = 'ativo'`). Linha acrescentada nesta entrega:

| Recurso/ação | Cadete | Docente | Diretoria | Admin | Funcionário |
|---|:---:|:---:|:---:|:---:|:---:|
| **Dashboard de monitoramento de notas** (`?r=dashboard`, `?r=dashboard.disciplina`) | N | N | P | P | N |

Escopos adicionais aplicados no código (e verificados em `tests/backend/test_backend.py`):

- `Usuario::buscarComPerfil($id, $perfis)` — o CRUD de cadetes só alcança `perfil='cadete'`; o CRUD de equipe só alcança `professor`/`funcionario`/`diretoria`/`admin`. ID de outro perfil → **404** (não revela existência).
- `Permissoes::editaEquipe()` — diretoria gerencia apenas `professor` e `funcionario`; não cria/edita `admin` nem outra conta de `diretoria`.
- `Academico::lancar()` — o docente só altera matrícula cujo `docente_id` é o seu; diretoria/admin alteram qualquer uma.
- O card escolhido no login (cadete × institucional) não concede perfil: o servidor confere se o perfil pertence ao portal e responde **403** caso contrário.

---

## Revisão de 29/11/2026 — contas institucionais e navegação

**Administrador técnico ≠ Diretoria.** `perfil=admin` é a conta técnica (cria qualquer conta institucional, inclusive outra diretoria). `perfil=diretoria` é o cargo acadêmico (Diretora-Geral, Vice-Diretora, registrado em `vinculos_funcionais.cargo`): gere cadetes, cursos, docentes e funcionários, vê o Dashboard Acadêmico, mas **não** cria nem promove contas `admin` ou `diretoria`.

| Como uma conta nasce | Perfil possível | Quem pode |
|---|---|---|
| `bin/criar_admin.php` (terminal do servidor) | `admin` | Operador local (tem acesso ao servidor e ao `config.local.php`) |
| Site → Campus Digital → Equipe | `admin`, `diretoria`, `professor`, `funcionario` (pelo admin); `professor`, `funcionario` (pela diretoria) | Admin / Diretoria ativos |
| Site → Pré-cadastro público | **somente** `cadete`, situação `pendente` | Qualquer visitante (ativação pela administração) |
| `bin/popular_demo.php` (desenvolvimento) | 41 contas fictícias, incluindo `direcao.geral` | Operador local, após backup |

Não existe formulário público para diretoria, docente, funcionário ou admin. Alterar `perfil` no HTML ou no POST do pré-cadastro não tem efeito (o servidor força `cadete`/`pendente`) — verificado em `tests/backend/test_backend.py`.

**Navegação gerada pela matriz.** Os itens de menu vêm de `App\Services\Navegacao`, que consulta `Permissoes::pode()` (a mesma regra usada pelos controllers). Esconder o link é conveniência; a proteção real é a verificação no controller (403 por URL direta, testado por perfil).

| Item de navegação | Ação exigida | admin | diretoria | professor | funcionário | cadete |
|---|---|:---:|:---:|:---:|:---:|:---:|
| Meu painel, Calendário, A FPIM, Meus dados | conta ativa | ✓ | ✓ | ✓ | ✓ | ✓ |
| Dashboard Acadêmico (topo, home e Campus) | `dashboard.notas` | ✓ | ✓ | — | — | — |
| Cadetes | `cadetes.gerir` | ✓ | ✓ | — | — | — |
| Equipe | `equipe.listar` | ✓ | ✓ | — | — | — |
| Cursos (gestão) | `cursos.gerir` | ✓ | ✓ | — | — | — |
| Diário acadêmico | `academico.ver` (docente: só suas turmas) | ✓ | ✓ | ✓ | — | — |
| Projetos | `projetos.gerir` ou `projetos.inscrever` | ✓ | ✓ | — | — | ✓ |
