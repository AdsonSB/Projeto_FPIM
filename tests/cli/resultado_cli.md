# Resultado — assistentes de terminal (pseudo-terminal Linux)

Total: **50** · PASS: **50** · FAIL: **0**

| Resultado | Verificação |
|---|---|
| PASS | Banco inexistente: diagnóstico "o banco não existe" e saída 4 |
| PASS | PHP sem pdo_mysql (php -n): aponta a extensão e sai com 4 |
| PASS | Nome inválido é recusado e só o nome é perguntado de novo |
| PASS | Sugere usuário a partir do nome ("ana.souza") |
| PASS | Usuário com espaço e e-mail inválido são recusados com o motivo |
| PASS | Senha recusada com motivo específico: "pelo menos 10" |
| PASS | Senha recusada com motivo específico: "falta pelo menos um número" |
| PASS | Senha recusada com motivo específico: "falta pelo menos uma letra" |
| PASS | Confirmação diferente volta para a senha (sem encerrar) |
| PASS | Senha NUNCA aparece no terminal (eco desligado) |
| PASS | Resumo mostra usuário e e-mail normalizados |
| PASS | Responder "n" no resumo cancela (saída 130) e não grava |
| PASS | :sair cancela com saída 130 |
| PASS | Ctrl+C no meio da senha: encerra sem gravar |
| PASS | FPIM_ADMIN_SENHA definida não é usada em silêncio no modo interativo |
| PASS | Senha recusada com motivo específico: "no máximo 128" |
| PASS | Senha recusada com motivo específico: "não pode conter o nome de usuário" |
| PASS | 5 senhas inválidas: encerra com saída 2, nada gravado |
| PASS | Criação válida: perfil admin, ativo, hash bcrypt, e-mail em minúsculas |
| PASS | Saída de sucesso não mostra senha nem hash |
| PASS | Auditoria registrou criou_admin_cli sem a senha |
| PASS | Hash confere com a senha exata, incluindo acento e espaços (UTF-8) |
| PASS | Reexecução com admin existente: informa, não pergunta nada e sai com 3 |
| PASS | Usuário e e-mail duplicados recusados com explicação (modo --adicional) |
| PASS | Não interativo com senha fraca: exit 1 e motivo por campo |
| PASS | Login real pelo card Institucional com o admin criado no terminal |
| PASS | Login pelo e-mail (maiúsculas normalizadas) |
| PASS | Mesmo admin é recusado no card do Cadete (403) |
| PASS | Senha com espaço extra NÃO entra (nada é aparado em silêncio) |
| PASS | Diagnóstico: e-mail inexistente (o do print) → explica a mensagem genérica, saída 5 |
| PASS | Diagnóstico avisa quando não há conta de diretoria |
| PASS | DEMO: senha comum fraca é recusada antes de gravar |
| PASS | DEMO: senha da Direção sem número é recusada |
| PASS | DEMO: senha legada de 9 caracteres da Direção aceita SÓ com aviso de troca |
| PASS | DEMO: 111 contas criadas no banco de teste (+1 admin do assistente) |
| PASS | DEMO: reexecução idempotente (nenhuma conta nova) |
| PASS | Diagnóstico: diretoria ativa, card Institucional, hash válido |
| PASS | Diagnóstico: senha digitada confere e não aparece na tela |
| PASS | Diagnóstico mostra BLOQUEADA após tentativas erradas |
| PASS | Durante o bloqueio, nem a senha certa entra (429) |
| PASS | --liberar-bloqueio: login da Direção volta a funcionar e mostra a aba Dashboard |
| PASS | Redefinir senha: política aplicada, gravação confirmada, nada ecoado |
| PASS | Redefinir senha: auditoria sem a senha |
| PASS | Login da Direção com a nova senha |
| PASS | Senha antiga deixa de funcionar |
| PASS | Fluxo inicial: admin cria a diretoria pelo CRUD de Equipe (perfil, situação e cargo gravados) |
| PASS | Fluxo inicial: a nova diretoria entra pelo card Institucional e vê o Dashboard |
| PASS | Fluxo inicial: Dashboard Acadêmico abre (200) para a nova diretoria |
| PASS | Fluxo inicial: diretoria NÃO consegue criar conta admin |
| PASS | Pré-cadastro público com perfil=diretoria forjado vira cadete pendente |
