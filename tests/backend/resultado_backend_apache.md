# Resultado — testes de backend

Total: **207** · PASS: **207** · FAIL: **0**

| Resultado | Grupo | Verificação |
|---|---|---|
| PASS | público | GET ?r=(início) → 200 |
| PASS | público | GET ?r=institucional → 200 |
| PASS | público | GET ?r=cursos → 200 |
| PASS | público | GET ?r=orientacao → 200 |
| PASS | público | GET ?r=login → 200 |
| PASS | público | GET ?r=registro → 200 |
| PASS | público | CSP com script-src 'self' e sem unsafe-inline em script |
| PASS | público | X-Content-Type-Options nosniff |
| PASS | público | Cookie de sessão HttpOnly + SameSite |
| PASS | público | Homepage mostra cursos do banco (um por Escola, 8 cartões) |
| PASS | público | Catálogo público lista apenas cursos ativos |
| PASS | público | Quiz tem exatamente 6 perguntas |
| PASS | público | Quiz completo → 200 com até 3 cursos |
| PASS | público | Quiz incompleto → 422 |
| PASS | público | Quiz com letra inexistente → 422 |
| PASS | HTTP | Rota desconhecida → 404 |
| PASS | HTTP | GET em rota só-POST → 405 com Allow |
| PASS | HTTP | POST sem CSRF → 403 |
| PASS | HTTP | POST com CSRF forjado → 403 |
| PASS | HTTP | Registro inexistente → 404 |
| PASS | HTTP | Página além do total é ajustada (200) |
| PASS | HTTP | Arquivo interno não exposto: ../app/config/config.php |
| PASS | HTTP | Arquivo interno não exposto: ../app/config/config.local.php |
| PASS | HTTP | Arquivo interno não exposto: .env |
| PASS | HTTP | Arquivo interno não exposto: ../.env |
| PASS | HTTP | Arquivo interno não exposto: ../bin/instalar.php |
| PASS | HTTP | Arquivo interno não exposto: ../database/fpim_completo.sql |
| PASS | HTTP | Arquivo interno não exposto: ../composer.json |
| PASS | HTTP | Arquivo interno não exposto: ../.git/config |
| PASS | HTTP | Arquivo interno não exposto: assets/../../app/Core/Database.php |
| PASS | HTTP | Rota com caracteres hostis → 404 sem refletir HTML |
| PASS | login | Senha errada → mensagem genérica (não revela se o usuário existe) |
| PASS | login | Mesma mensagem para usuário inexistente e senha errada |
| PASS | login | Login DEMO de cadete funciona |
| PASS | login | ID de sessão é regenerado no login (anti-fixação) |
| PASS | login | Cadete pelo card institucional → 403 (card não concede perfil) |
| PASS | login | Docente pelo card do cadete → 403 |
| PASS | login | Cadete logado não acessa dashboard (403) |
| PASS | login | Após logout, painel redireciona ao login |
| PASS | login | Login da direção (segredo fornecido pelo operador) funciona |
| PASS | login | Senha da direção armazenada como hash (password_hash) |
| PASS | login | Rate limiting: tentativas repetidas → 429 |
| PASS | login | Durante o bloqueio, nem a senha correta entra (429) |
| PASS | login | Após a janela (tentativas limpas), login volta a funcionar |
| PASS | login | Nenhuma senha em texto puro no banco |
| PASS | RBAC | Login DEMO cadete |
| PASS | RBAC | Login DEMO professor |
| PASS | RBAC | Login DEMO funcionario |
| PASS | RBAC | Login DEMO diretoria |
| PASS | RBAC | Login DEMO admin |
| PASS | RBAC | cadete      ?r=dashboard      → 403 |
| PASS | RBAC | professor   ?r=dashboard      → 403 |
| PASS | RBAC | funcionario ?r=dashboard      → 403 |
| PASS | RBAC | diretoria   ?r=dashboard      → 200 |
| PASS | RBAC | admin       ?r=dashboard      → 200 |
| PASS | RBAC | cadete      ?r=cadetes        → 403 |
| PASS | RBAC | professor   ?r=cadetes        → 403 |
| PASS | RBAC | funcionario ?r=cadetes        → 403 |
| PASS | RBAC | diretoria   ?r=cadetes        → 200 |
| PASS | RBAC | admin       ?r=cadetes        → 200 |
| PASS | RBAC | cadete      ?r=equipe         → 403 |
| PASS | RBAC | professor   ?r=equipe         → 403 |
| PASS | RBAC | funcionario ?r=equipe         → 403 |
| PASS | RBAC | diretoria   ?r=equipe         → 200 |
| PASS | RBAC | admin       ?r=equipe         → 200 |
| PASS | RBAC | cadete      ?r=cursos.form    → 403 |
| PASS | RBAC | professor   ?r=cursos.form    → 403 |
| PASS | RBAC | funcionario ?r=cursos.form    → 403 |
| PASS | RBAC | diretoria   ?r=cursos.form    → 200 |
| PASS | RBAC | admin       ?r=cursos.form    → 200 |
| PASS | RBAC | cadete      ?r=academico      → 403 |
| PASS | RBAC | professor   ?r=academico      → 200 |
| PASS | RBAC | funcionario ?r=academico      → 403 |
| PASS | RBAC | diretoria   ?r=academico      → 200 |
| PASS | RBAC | admin       ?r=academico      → 200 |
| PASS | RBAC | cadete      ?r=agenda.form    → 403 |
| PASS | RBAC | professor   ?r=agenda.form    → 403 |
| PASS | RBAC | funcionario ?r=agenda.form    → 403 |
| PASS | RBAC | diretoria   ?r=agenda.form    → 200 |
| PASS | RBAC | admin       ?r=agenda.form    → 200 |
| PASS | RBAC | cadete      ?r=projetos.form  → 403 |
| PASS | RBAC | professor   ?r=projetos.form  → 403 |
| PASS | RBAC | funcionario ?r=projetos.form  → 403 |
| PASS | RBAC | diretoria   ?r=projetos.form  → 200 |
| PASS | RBAC | admin       ?r=projetos.form  → 200 |
| PASS | RBAC | cadete      ?r=painel         → 200 |
| PASS | RBAC | professor   ?r=painel         → 200 |
| PASS | RBAC | funcionario ?r=painel         → 200 |
| PASS | RBAC | diretoria   ?r=painel         → 200 |
| PASS | RBAC | admin       ?r=painel         → 200 |
| PASS | RBAC | visitante   ?r=dashboard      → redireciona ao login |
| PASS | RBAC | visitante   ?r=cadetes        → redireciona ao login |
| PASS | RBAC | visitante   ?r=equipe         → redireciona ao login |
| PASS | RBAC | visitante   ?r=cursos.form    → redireciona ao login |
| PASS | RBAC | visitante   ?r=academico      → redireciona ao login |
| PASS | RBAC | visitante   ?r=agenda.form    → redireciona ao login |
| PASS | RBAC | visitante   ?r=projetos.form  → redireciona ao login |
| PASS | RBAC | visitante   ?r=painel         → redireciona ao login |
| PASS | RBAC | Aba "Dashboard" na navbar só para diretoria/admin (cadete) |
| PASS | RBAC | Aba "Dashboard" na navbar só para diretoria/admin (professor) |
| PASS | RBAC | Aba "Dashboard" na navbar só para diretoria/admin (funcionario) |
| PASS | RBAC | Aba "Dashboard" na navbar só para diretoria/admin (diretoria) |
| PASS | RBAC | Aba "Dashboard" na navbar só para diretoria/admin (admin) |
| PASS | RBAC | Conta suspensa não consegue entrar |
| PASS | CRUD cadetes | SELECT: total = COUNT no banco |
| PASS | CRUD cadetes | LIMIT: 10 linhas na página 1 |
| PASS | CRUD cadetes | OFFSET: última página tem o resto |
| PASS | CRUD cadetes | Links de paginação preservam filtros e ordenação |
| PASS | CRUD cadetes | ?por= fora da lista volta ao padrão (10) |
| PASS | CRUD cadetes | ORDER BY nome DESC confere com o banco |
| PASS | CRUD cadetes | LIKE em nome/usuário/e-mail confere com o banco |
| PASS | CRUD cadetes | LIKE escapa "%" (não vira curinga) |
| PASS | CRUD cadetes | LIKE escapa "_" |
| PASS | CRUD cadetes | Filtro por escola |
| PASS | CRUD cadetes | Filtro por situação |
| PASS | CRUD cadetes | SQLi em q tratado como texto (' OR '1'='1…) |
| PASS | CRUD cadetes | SQLi em q tratado como texto (1' UNION SELEC…) |
| PASS | CRUD cadetes | SQLi em q tratado como texto ("; DROP TABLE …) |
| PASS | CRUD cadetes | ORDER BY fora da lista branca é ignorado |
| PASS | CRUD cadetes | ID não numérico → 404 |
| PASS | CRUD cadetes | Tabela usuarios intacta após tentativas |
| PASS | CRUD cadetes | Validação recusa HTML no nome (422) e não grava |
| PASS | CRUD cadetes | XSS refletido: busca devolvida escapada no campo |
| PASS | CRUD cadetes | INSERT grava o cadete |
| PASS | CRUD cadetes | Perfil forçado para "cadete" (ignora perfil=admin enviado) |
| PASS | CRUD cadetes | Senha gravada com hash |
| PASS | CRUD cadetes | Matrícula gerada automaticamente |
| PASS | CRUD cadetes | SELECT por ID mostra nome com acento/apóstrofo escapado |
| PASS | CRUD cadetes | Validação: e-mail duplicado → 422 |
| PASS | CRUD cadetes | Validação: e-mail inválido e senhas diferentes → 422 com mensagens |
| PASS | CRUD cadetes | Validação: nome obrigatório → 422 |
| PASS | CRUD cadetes | UPDATE altera o nome |
| PASS | CRUD cadetes | UPDATE sem senha mantém o hash |
| PASS | CRUD cadetes | Auditoria registrou criação e edição |
| PASS | CRUD cadetes | Auditoria não guarda senha |
| PASS | CRUD cadetes | DELETE recusado para cadete ativo |
| PASS | CRUD cadetes | Desativar (situacao=inativo) |
| PASS | CRUD cadetes | DELETE exige digitar o usuário exato |
| PASS | CRUD cadetes | DELETE sem token CSRF → 403 |
| PASS | CRUD cadetes | DELETE confirmado remove o registro |
| PASS | CRUD cadetes | FK RESTRICT preserva histórico acadêmico (mensagem amigável) |
| PASS | CRUD cadetes | IDOR: cadetes.editar com ID de admin → 404 |
| PASS | CRUD cursos | INSERT de curso |
| PASS | CRUD cursos | Código duplicado → 422 |
| PASS | CRUD cursos | Código fora do padrão → 422 |
| PASS | CRUD cursos | Semestres fora de 1–12 → 422 |
| PASS | CRUD cursos | Escola inexistente → 422 |
| PASS | CRUD cursos | LIKE encontra o curso novo |
| PASS | CRUD cursos | Descrição escapada na página pública |
| PASS | CRUD cursos | UPDATE de curso (nome + inativação) |
| PASS | CRUD cursos | Curso inativo some do catálogo público |
| PASS | CRUD cursos | Gestor ainda vê o curso inativo |
| PASS | CRUD cursos | Ordenação "nome" → 200 |
| PASS | CRUD cursos | Ordenação "nome_desc" → 200 |
| PASS | CRUD cursos | Ordenação "recentes" → 200 |
| PASS | CRUD cursos | Ordenação "antigos" → 200 |
| PASS | CRUD cursos | Ordenação "escola" → 200 |
| PASS | CRUD cursos | Ordenação "codigo" → 200 |
| PASS | CRUD cursos | Ordenação "xpto" → 200 |
| PASS | CRUD cursos | Professor não altera curso (403) |
| PASS | CRUD cursos | DELETE exige digitar o código |
| PASS | CRUD cursos | DELETE confirmado remove o curso |
| PASS | CRUD cursos | Curso com disciplinas não é apagado (FK) e sugere inativar |
| PASS | CRUD equipe | Diretoria cadastra professor (INSERT) |
| PASS | CRUD equipe | Diretoria não cria conta admin (escalonamento bloqueado) |
| PASS | CRUD equipe | Perfil "cadete" não é aceito no CRUD de equipe |
| PASS | CRUD equipe | IDOR: diretoria não abre edição do admin |
| PASS | CRUD equipe | Diretoria não rebaixa/edita outra conta da direção |
| PASS | CRUD equipe | UPDATE do vínculo funcional (cargo) |
| PASS | CRUD equipe | LIKE na equipe |
| PASS | CRUD equipe | Ordenação equipe "nome" |
| PASS | CRUD equipe | Ordenação equipe "perfil" |
| PASS | CRUD equipe | Ordenação equipe "cadastro" |
| PASS | CRUD equipe | Ordenação equipe "situacao" |
| PASS | CRUD equipe | Funcionário não acessa formulário da equipe |
| PASS | CRUD equipe | DELETE de conta inativa da equipe |
| PASS | acadêmico | Professor vê somente as próprias matrículas |
| PASS | acadêmico | IDOR: professor não lança nota em matrícula de outro docente |
| PASS | acadêmico | Lançamento aceita vírgula decimal (8,5) |
| PASS | acadêmico | Nota fora de 0–10 rejeitada |
| PASS | acadêmico | Faltas > aulas dadas rejeitado |
| PASS | acadêmico | CHECK do banco recusa período fora do formato AAAA/S |
| PASS | dashboard | Diretoria abre o dashboard |
| PASS | dashboard | Média geral = AVG(nota) do MySQL (7,99) |
| PASS | dashboard | Frequência ponderada = SQL (86,4%) |
| PASS | dashboard | Situação "Aprovadas" = 41 |
| PASS | dashboard | Situação "Abaixo da média" = 38 |
| PASS | dashboard | Situação "Frequência insuficiente" = 74 |
| PASS | dashboard | Situação "Pendentes de lançamento" = 7 |
| PASS | dashboard | Taxa de aprovação = aprovadas/avaliadas (26,8%) |
| PASS | dashboard | Histograma com alternativa textual (role=img + aria-label) e barras com rótulo em texto |
| PASS | dashboard | Filtro por escola → 200 |
| PASS | dashboard | Período inválido ignorado com segurança (2026.2) |
| PASS | dashboard | Período inválido ignorado com segurança (2026/2' OR 1) |
| PASS | dashboard | Período inválido ignorado com segurança (9999/9) |
| PASS | dashboard | Lista de risco ordem=media + busca com aspas |
| PASS | dashboard | Lista de risco ordem=frequenc + busca com aspas |
| PASS | dashboard | Lista de risco ordem=nome + busca com aspas |
| PASS | dashboard | Lista de risco ordem=pendenci + busca com aspas |
| PASS | dashboard | Lista de risco ordem=x;DROP + busca com aspas |
| PASS | dashboard | Detalhe por disciplina → 200 |
| PASS | dashboard | Detalhe lista todas as matrículas da disciplina |
| PASS | dashboard | Disciplina inexistente → 404 |
| PASS | dashboard | cadete não acessa detalhe (403) |
| PASS | dashboard | professor não acessa detalhe (403) |
| PASS | dashboard | funcionario não acessa detalhe (403) |
| PASS | dashboard | Admin abre o dashboard |
