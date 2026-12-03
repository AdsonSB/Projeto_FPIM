# Teste de homologação atual — 29/11/2026

**Ambiente (todos os PASS abaixo):** Linux · PHP 8.3.6 · MariaDB 10.11.14 · servidor embutido do PHP (`php -S -t public`) **e** Apache 2.4 com os `.htaccess` do projeto em `/var/www/html/fpim` (layout de `C:\xampp\htdocs\fpim`) · Google Chrome (Playwright) · axe-core · pseudo-terminal Linux (pexpect).
**Não testado:** Windows, XAMPP real, serviço MySQL80 (MySQL 8), PowerShell, Firefox e Edge → marcados **PENDENTE**.
Os números são desta execução (resultados antigos não foram reaproveitados). Logs: `tests/**/resultado_*.md`.

## Resumo das suítes

| Suíte | Arquivo | Resultado |
|---|---|---|
| Regras sem banco (módulos) | `tests/TesteNovosModulosSemBanco.php` | 25/25 |
| Perfis dos portais sem banco | `tests/TestePortalDuploSemBanco.php` | 11/11 |
| Política de senha, script do PowerShell, navegação por perfil (sem banco) | `tests/TesteAssistentesSemBanco.php` **(novo)** | 33/33 |
| Backend HTTP + MySQL — servidor PHP | `tests/backend/test_backend.py` | 207/207 |
| Backend HTTP + MySQL — Apache (layout XAMPP) | idem | 207/207 |
| Homepage aprovada (12 tamanhos, animação, axe) | `tests/frontend/testes_fpim.py` | 152/152 |
| Login, dashboard e CRUDs no navegador (axe) | `tests/frontend/testes_paginas_internas.py` | 58/58 |
| Cometa, estrelas, brasão, pausa, navegação, 7 larguras | `tests/frontend/testes_animacoes_navegacao.py` **(novo)** | 134/134 |
| Assistentes de terminal + fluxo da primeira instalação | `tests/cli/test_assistentes_cli.py` **(novo)** | 50/50 |
| **Total** | | **877/877** |

Banco após as suítes comparado ao backup anterior: matrículas, usuários (inclusive hashes) e cursos **idênticos**.

## Cenários

| ID | Requisito | Cenário | Pré-condições | Passos | Esperado | Obtido | Evidência | Ambiente | Status |
|---|---|---|---|---|---|---|---|---|---|
| H01 | R11 / §3 | Arquivos-mestre intactos | — | SHA-256 antes/depois | 6 hashes iguais | Iguais | `AUDITORIA_INICIAL.md`; fim de `resultado_animacoes_navegacao.md` | Linux | PASS |
| H02 | R01 / §3 | Homepage aprovada sem mudança para visitantes | Sem sessão | `diff` do HTML antes × depois da refatoração da navegação | Idêntico | Byte a byte idêntico (antes do CSS novo); 152/152 na suíte da home | `resultado_frontend_php.md` | Linux/Chrome | PASS |
| H03 | §4 | Cometa no login e no pré-cadastro | — | Congelar em 0/2,5/5/7,5/10/12 s em 1672 e 390 px | Entra à direita, anda à esquerda com velocidade constante, sai inteiro, ciclo de 10 s sem salto | Conforme; 12 s = 2 s | `capturas/depois/cometa_*`, suíte de animações | Chrome | PASS |
| H04 | §4.2 | Cometa atrás do conteúdo | — | Inspecionar camada e empilhamento | `aria-hidden`, sem ponteiro, atrás de campos | Conforme | suíte de animações | Chrome | PASS |
| H05 | §5 | Estrelas só cintilam | — | Posições em 2 instantes; luminância do pixel original | Mesmas posições, só opacidade, sobre estrelas reais, 3,5–7 s | Conforme (o teste corrigiu um defeito: só 3 durações) | suíte de animações | Chrome | PASS |
| H06 | §6 | Brasão: anel, estrela, ramos | — | Quadros congelados (4×), duração/curvas das animações | Anel gira (18 s), estrela pulsa (5,6 s, sem estourar), ramos ≤1,5°, conjunto parado | Conforme | `capturas/depois/brasao_*` | Chrome | PASS |
| H07 | §6.2 | Brasão sem redesenho | — | Camadas derivadas dos pixels; parado = PNG original | Original exibido quando parado; hero alinhado à placa | Conforme (recomposição do hero = placa, diferença 0) | `ANIMACOES_E_ACESSIBILIDADE.md` | Chrome | PASS |
| H08 | §3.3/7.3 | Cards do login parados; só tecido se move | — | Caixas dos cards em 2 instantes; pausa SMIL | Sem deslocamento | Conforme | suítes internas e de animações | Chrome | PASS |
| H09 | §4.4/5.3 | Pausa, memória da pausa, aba oculta, reduzir movimento | — | Botão no login, ir ao pré-cadastro, retomar; `visibilitychange`; `reduced_motion` | Estado único e coerente | Conforme | suíte de animações | Chrome | PASS |
| H10 | §7 | Terra gira; estação 2,5D; nada global se move | — | Quadros 0–48 s (suíte da home) | Terra muda, interface estática | Conforme | `resultado_frontend_php.md` | Chrome (WebGL por software) | PASS |
| H11 | §8 / 14.4 | Assistente de administrador | Banco vazio descartável | Senha curta, sem letra, sem número, >128, com o usuário, confirmação diferente, nome/usuário/e-mail inválidos, duplicados, :sair, Ctrl+C, 5 tentativas, reexecução, banco inexistente, PHP sem pdo_mysql, variável esquecida, criação válida | Motivo por campo, repetição, nada gravado em falhas, senha não ecoada, hash bcrypt, auditoria sem senha | Conforme | `tests/cli/resultado_cli.md` | Pseudo-terminal Linux | PASS |
| H12 | §8.4 | Senha oculta no **Windows** | Windows + PowerShell | Rodar `criar_admin.php` no PowerShell e no CMD | Nada aparece ao digitar; acentos aceitos; login web com a mesma senha | Script verificado estaticamente (decodificado e conferido); não executado | `TesteAssistentesSemBanco.php` | — | **PENDENTE** |
| H13 | §9 | Fluxo da primeira instalação | Banco vazio | admin no terminal → login → Equipe → diretoria → login da diretoria → Dashboard | Funciona; diretoria não cria admin; pré-cadastro com perfil forjado vira cadete pendente | Conforme | `resultado_cli.md` | Linux | PASS |
| H14 | §9.2 | Login da diretoria (carga DEMO) | Banco de teste com DEMO | usuário, e-mail, maiúsculas, espaços; card errado; e-mail da captura | Entra no card certo; 403 no outro; genérico para inexistente | Conforme; `diretor@gmail.com` não existe | `AUDITORIA_INICIAL.md` | Linux | PASS |
| H15 | §9.2 | Diagnóstico e redefinição pelo terminal | Banco de teste | `diagnostico_acesso.php` (inexistente, existente, bloqueio, teste de senha), `redefinir_senha.php` | Motivo real sem segredos; bloqueio liberável; senha nova funciona, antiga não | Conforme | `resultado_cli.md` | Linux | PASS |
| H16 | §10 | Dashboard visível para admin/diretoria | Contas DEMO | Home, barra, Campus; clique; Tab+Enter; menu ☰ celular | Link presente e funcional, `aria-current` | Conforme | suíte de animações | Chrome | PASS |
| H17 | §10.6 | Dashboard negado aos demais | Contas DEMO | Cadete, docente, funcionário (links e URL direta); visitante | Sem links; 403; login | Conforme | suítes de animações e backend | Chrome/HTTP | PASS |
| H18 | §10.5 | KPIs do dashboard = MySQL | Período 2026/2 | Recalcular média, frequência ponderada, 4 situações, aprovação no SQL | Iguais à página | Iguais | `resultado_backend.md` | Linux | PASS |
| H19 | R03/R08 | 3 CRUDs completos | Admin/diretoria | INSERT/SELECT/UPDATE/DELETE em cadetes, cursos, equipe, conferidos no banco; confirmação digitada; FK | Conforme | Conforme | `resultado_backend.md` | PHP e Apache | PASS |
| H20 | R04/R06/R07 | PDO, LIKE, filtros, ordenação, paginação | 80 cadetes | Contagens × SQL; `%`/`_` escapados; lista branca; LIMIT/OFFSET; links mantêm filtros | Conforme | Conforme | `resultado_backend.md` | PHP e Apache | PASS |
| H21 | R05 | Validação 422 por campo | — | Dados inválidos em cada CRUD, quiz, notas | 422 com mensagens | Conforme | `resultado_backend.md` | PHP e Apache | PASS |
| H22 | R09 / 14.8 | Segurança | — | SQLi, XSS refletido/armazenado, CSRF ausente/forjado, IDOR, escalonamento, força bruta (429), cookie, CSP, diretórios internos | Bloqueados | Bloqueados | `resultado_backend*.md` | PHP e Apache | PASS |
| H23 | 14.6/14.9 | Responsividade | — | 360/390/768/1024/1366/1672/1920 px em home, login, pré-cadastro, painel, dashboard | Sem rolagem horizontal | Conforme (corrigida rolagem de 42 px no dashboard em 768 px) | suíte de animações | Chrome | PASS |
| H24 | 14.9 | Acessibilidade (axe WCAG A/AA graves) | — | axe em home, login, painel, dashboard, CRUDs | 0 violações graves | 0 | suítes da home e internas | Chrome | PASS |
| H25 | 14.9 | Firefox e Edge | — | Mesmas suítes | — | Não disponíveis neste ambiente | — | — | **PENDENTE** |
| H26 | 14.9 | FPS / tarefas longas | — | — | — | Não medido (sem GPU; números seriam enganosos) | — | — | **PENDENTE** |
| H27 | 14.10 | Instalação limpa pelo README | Banco vazio | `instalar.php` → `migrar.php --status` → `criar_admin.php` | Estrutura completa; reexecução sem efeito | Conforme (executado no início da suíte de terminal) | `resultado_cli.md` | Linux | PASS |
| H28 | 14.10 | Windows + XAMPP + **MySQL80** | PC do usuário | Seguir `README.md` e `docs/CRIACAO_ADMINISTRADOR.md` | — | Não acessível | — | — | **PENDENTE** |
| H29 | R13 | Publicação no GitHub | Repositório do grupo | `git push` | — | Repositório remoto inexistente | — | — | **BLOQUEADO** |

## Bugs corrigidos nesta revisão

Ver `docs/AUDITORIA_INICIAL.md` (causas do terminal e da navegação) e a seção "Problemas encontrados pelos testes novos". Todos com teste automatizado que falhava antes da correção.

## Roteiro de validação no PC do usuário (≈15 min)

1. Serviço **MySQL80** ativo; `mysqldump -u root -p fpim > backup_fpim_AAAA-MM-DD.sql`.
2. Copiar a pasta para `C:\xampp\htdocs\fpim` (manter o seu `app\config\config.local.php`).
3. `C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\migrar.php --status` (só leitura).
4. `C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\diagnostico_acesso.php --login=direcao.geral`.
5. `C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\criar_admin.php` — **conferir que a senha não aparece** (H12) e que um acento é aceito.
6. Navegador: `http://localhost/fpim/` → login institucional → aba **Dashboard** → voltar à homepage → botão **Dashboard** ao lado da conta.
7. Login e pré-cadastro: cometa da direita para a esquerda a cada ~10 s; **Pausar animações** congela tudo; brasão do topo com anel, estrela e ramos animados.
8. Repetir 6–7 no Firefox/Edge (H25).
