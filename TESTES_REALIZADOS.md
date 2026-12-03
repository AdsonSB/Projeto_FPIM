# Testes realizados

## 29/11/2026 — versão atual
| Suíte | Resultado |
|---|---|
| Regras sem banco (módulos / portais / assistentes) | 25/25 · 11/11 · 33/33 |
| Backend HTTP + MySQL (PHP embutido / Apache) | 207/207 · 207/207 |
| Homepage | 152/152 |
| Páginas internas | 58/58 |
| Animações e navegação | 134/134 |
| Assistentes de terminal + primeira instalação | 50/50 |
| SHA-256 dos 6 arquivos-mestre | iguais ao baseline |
| Banco após as suítes × backup | idêntico |

Detalhes: `docs/TESTE_DE_HOMOLOGACAO_ATUAL.md`. Pendentes: Windows/MySQL80, PowerShell, Firefox/Edge, FPS.

---

## Histórico anterior (não comprova a versão atual)

## 26/11/2026 — versão atual
| Suíte | Resultado |
|---|---|
| `tests/backend/test_backend.py` (servidor PHP) | 207/207 |
| `tests/backend/test_backend.py` (Apache, layout XAMPP) | 207/207 |
| `tests/frontend/testes_fpim.py` (FPIM_PHP=1) | 152/152 |
| `tests/frontend/testes_paginas_internas.py` | 58/58 |
| `tests/TesteNovosModulosSemBanco.php` / `TestePortalDuploSemBanco.php` | 25/25 · 11/11 |
| Instalação limpa (instalar → migrar --status → popular_demo) | OK |
| SHA-256 das 5 imagens oficiais | idênticos ao pacote |

Comandos no README, seção "Testes".

---

## Histórico anterior (não comprova a versão atual)
# Testes realizados — Etapa 01 (22/11/2026)

Ambiente: Ubuntu 24.04, **PHP 8.3.6**, **MariaDB 10.11** (compatível com o MySQL do XAMPP), Google Chrome headless.

| Bateria | Servidor | Resultado | Relatório |
|---|---|---|---|
| Backend PHP/MySQL (HTTP real + conferência no banco) | PHP embutido (`php -S`) | **73/73** | `tests/backend/resultado_backend.md` |
| Backend PHP/MySQL | **Apache 2.4 + mod_php** (`.htaccess` ativos, como no XAMPP) | **73/73** | `tests/backend/resultado_backend_apache.md` |
| Regressão da homepage v3 (12 resoluções, animação, navegação, a11y axe-core) com CSP ativa | PHP embutido | **152/152** | `tests/frontend/resultado_frontend_php.md` |
| Proteção de pastas no Apache | Apache | config, banco, bin, logs, testes, referências → **403**; sem listagem de diretórios | manual (curl) |
| Importação de `database/fpim_completo.sql` | MariaDB | 4 tabelas + 8 escolas | manual |
| Telas do painel (login, lista, detalhe, formulário com erros) | PHP embutido | sem rolagem horizontal em 1440 e 390 px, sem erros JS; menu mobile abre | `tests/backend/capturas/` |

## O que a bateria do backend cobre
Sintaxe de todos os PHP; tabelas e 8 escolas; nenhuma senha em texto puro; cabeçalhos de segurança; bloqueio de rotas para anônimos; CSRF ausente/falso → 403; logout só por POST; 404; 9 validações de cadastro; pré-cadastro gravado como pendente com matrícula automática; duplicidade de usuário e de e-mail (sem diferenciar maiúsculas); autocadastro não escolhe perfil/situação; pendente não entra; mensagem idêntica para senha errada e usuário inexistente; bloqueio após 5 tentativas; login do admin; regeneração do ID de sessão; cookie HttpOnly/SameSite; criação de 23 cadetes; busca por nome e e-mail; filtros por situação e Escola; ordenação; paginação com OFFSET; injeção SQL na busca, na ordenação e no ID; curinga `%` literal; XSS escapado; detalhes; edição; validação na edição; aprovação do pré-cadastro; painel do cadete com dados reais; cadete barrado (403) em listagem, cadastro e edição alheia; “Meus dados” exige senha atual e troca a senha; desativação derruba sessão aberta; conta inativa não entra; professor só leitura (403 em cadastro e situação); admin não desativa a si mesmo; exclusão bloqueada para conta ativa e sem confirmação; exclusão confirmada remove do banco; auditoria registra criar/editar/situação/excluir; logout; **nenhum erro PHP no log**.

## Como repetir
```
php -S 127.0.0.1:8080 -t public &
FPIM_ADMIN_USUARIO=<admin> FPIM_ADMIN_SENHA='<senha>' FPIM_DB="mysql -uroot fpim" python3 tests/backend/test_backend.py
FPIM_PHP=1 AXE_JS=<caminho>/axe.min.js python3 tests/frontend/testes_fpim.py http://127.0.0.1:8080/index.php tests/frontend/saida
```
(requer `pip install playwright numpy pillow opencv-python`; a bateria do backend cria e apaga contas com prefixo `tst`.)

## NÃO testado nesta etapa
- XAMPP no Windows em si (testado Apache + PHP + MariaDB equivalentes no Linux).
- HTTPS real (o cookie `Secure` é ativado automaticamente sob HTTPS, mas não foi exercitado).
- Firefox, Safari, celulares físicos.
- Arena multiplayer: **não implementada** nesta etapa.
