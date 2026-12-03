# Relatório técnico de homologação — FPIM (29/11/2026)

**Situação:** correções implementadas e **877/877** verificações automatizadas aprovadas em ambiente de teste (Linux, PHP 8.3, MariaDB 10.11, servidor embutido do PHP e Apache em layout idêntico ao `htdocs/fpim` do XAMPP, Chrome).
**Ainda não homologado:** execução no PC do usuário (Windows, XAMPP, serviço **MySQL80**), leitura oculta da senha no **PowerShell**, Firefox/Edge e publicação no GitHub. Este relatório não é uma certificação de aprovação.

Detalhe cenário a cenário: [`docs/TESTE_DE_HOMOLOGACAO_ATUAL.md`](docs/TESTE_DE_HOMOLOGACAO_ATUAL.md). Diagnóstico: [`docs/AUDITORIA_INICIAL.md`](docs/AUDITORIA_INICIAL.md).

## 1. Análise inicial e baseline

Cópia isolada do ZIP de 26/11 (mantido somente leitura) e backup do banco de teste. Baseline refeito antes de editar: 212 arquivos, 39 rotas, lint sem erros, 25 + 11 + 207 + 152 + 58 testes aprovados. SHA-256 dos 6 arquivos-mestre registrados — **iguais ao final**.

## 2. Diagnóstico reproduzido

| Sintoma | Causa real |
|---|---|
| Quatro senhas recusadas no terminal | Sete causas reproduzidas: senha < 10, sem número/letra, confirmação diferente (senha visível no Windows), **acentos** em codificação do console, **e-mail já usado pela carga DEMO** (`direcao.geral`), usuário com espaço, variável `FPIM_ADMIN_SENHA` usada em silêncio; e o script parava na 1ª falha. Não era hash. |
| Senha visível no Windows | Ocultação só existia via `stty` (Unix). |
| Login da diretoria recusado (captura) | O e-mail digitado (`diretor@gmail.com`) não existe; a conta da direção (`direcao.geral` / e-mail da proprietária) entra normalmente no banco de teste. |
| "Não existe cadastro de diretor" | Comportamento de segurança correto (mantido); faltava o caminho oficial documentado e testado. |
| Dashboard não aparece | Captura de visitante (correto); **e** a homepage não mostrava link algum depois do login. |

## 3. Visual (sem alterar a identidade aprovada)

- **Cometa** no login e no pré-cadastro: direita → esquerda, 10 s, infinito, linear, entra e sai fora da tela, atrás do conteúdo, menor no celular.
- **Estrelas** cintilam só em opacidade, exatamente sobre estrelas reais de `estrelas.png`.
- **Brasão animado** em todas as ocorrências (topo, login, hero desktop, lockup celular): anel com luz percorrendo a órbita original, estrela pulsando, ramos ondulando ≤ 1,4°. Camadas **derivadas dos pixels originais** (script reproduzível); parado = PNG original.
- Bandeiras: tecido mantido; o brasão das bandeiras deixou de ser deformado.
- Controle único de movimento: botão de pausa (login, pré-cadastro, páginas internas), memória na sessão, aba oculta, `prefers-reduced-motion`.

## 4. MVC

- Navegação **declarativa** (`Services/Navegacao` + `Policies/Permissoes`) e parciais; removidos o `preg_replace` no menu e os `str_replace` do `HomeController` (homepage agora é template com 4 *slots*; HTML de visitante byte a byte idêntico).
- `Services/PoliticaSenha` (regra única), `Services/ContaAdministrativa`, `Core/Terminal`.
- CSS em camadas (`fpim-componentes.css` com prefixo `fpim-` e `:where()`), `login-portal.css` consolidado (pixel a pixel idêntico em 1672/1180 px), JS de movimento único.
- PHPDoc explicando o porquê nas classes que não tinham.

## 5. Criação institucional e segurança

- `bin/criar_admin.php`: assistente campo a campo, motivo exato, repetição, cancelamento, senha oculta (stty / PowerShell `Read-Host -AsSecureString` com retorno UTF-8), nada aparado, transação, auditoria, não duplica admin.
- `bin/diagnostico_acesso.php` e `bin/redefinir_senha.php` (operador local, sem segredos na saída).
- Carga DEMO com a mesma política (exceção legada de 9 caracteres só para a senha local da Direção, somente em desenvolvimento, com aviso). Mínimo global continua 10.
- Mantidos: pré-cadastro só cria cadete pendente; card não concede perfil; diretoria não cria admin; mensagens genéricas para visitantes.

## 6. Dashboard navegável

Botão **Dashboard** na homepage (ao lado da conta; item no menu ☰ no celular), item **Dashboard Acadêmico** na barra e no menu do Campus, cartões nos painéis. "Meu painel" × "Dashboard Acadêmico" diferenciados. Testado por perfil, por URL direta, por teclado e em 7 larguras.

## 7. Suítes automatizadas (execução de 29/11/2026)

| Suíte | Resultado |
|---|---|
| Regras sem banco | 25/25 · 11/11 · **33/33 (nova)** |
| Backend HTTP + MySQL (PHP / Apache) | 207/207 · 207/207 |
| Homepage | 152/152 |
| Páginas internas | 58/58 |
| Animações e navegação **(nova)** | 134/134 |
| Assistentes de terminal **(nova)** | 50/50 |

Os testes novos encontraram e corrigiram: lockup do celular aparecendo no desktop, rolagem horizontal do dashboard em 768 px (anterior a esta revisão), cintilação sincronizada, pulso da estrela estourado e Ctrl+C ignorado durante a senha.

## 8. Matriz do enunciado (R01–R13)

| # | Requisito | Status | Evidência |
|---|---|---|---|
| R01 | Homepage `index.php` | PASS | HTML de visitante idêntico; 152/152 |
| R02 | Página institucional | PASS | backend (`?r=institucional` 200) |
| R03 | ≥ 2 CRUDs completos | PASS | Cadetes, Cursos, Equipe conferidos no banco |
| R04 | PDO `prepare/bindValue/execute` | PASS | `Core/Model`; SQLi tratada como texto |
| R05 | Validação | PASS | 422 por campo; política de senha única |
| R06 | LIKE, filtro, ordenação | PASS | contagens = SQL; lista branca |
| R07 | LIMIT/OFFSET preservando filtros | PASS | 80 cadetes; links de página |
| R08 | Edição por ID e exclusão confirmada | PASS | confirmação digitada + CSRF |
| R09 | `htmlspecialchars` e consultas preparadas | PASS | XSS/CSRF/IDOR/escalonamento |
| R10 | Organização | PASS | `docs/ARQUITETURA_MVC.md` |
| R11 | Site atraente e temático | PASS (visual) | arquivos-mestre intactos; capturas antes/depois |
| R12 | Documentação + README reprodutível | PASS (Linux) · **PENDENTE (Windows/MySQL80)** | instalação limpa refeita |
| R13 | GitHub | **BLOQUEADO** | sem repositório remoto |

## 9. Pendências e limitações (honestas)

1. **Windows/XAMPP/MySQL80 não testados.** Roteiro de 15 minutos em `docs/TESTE_DE_HOMOLOGACAO_ATUAL.md`.
2. **Senha oculta no PowerShell**: verificada estaticamente, não executada em Windows.
3. **Firefox e Edge** não disponíveis; **FPS** não medido (sem GPU neste ambiente).
4. **Anel do brasão**: a rotação é representada por luz percorrendo a órbita original — girar a imagem plana mudaria a inclinação do anel e mostraria pixels inexistentes.
5. Durante a animação, as bordas semitransparentes do brasão recomposto podem diferir levemente do PNG; parado, o original é exibido.
6. Sem convite por e-mail, recuperação de senha pelo site ou troca obrigatória no primeiro acesso (a senha inicial é trocada em **Meus dados**).
7. Integrantes do grupo e URL do GitHub ainda precisam ser preenchidos.
8. Arena multiplayer, cantina, estoque e finanças continuam fora do escopo.
