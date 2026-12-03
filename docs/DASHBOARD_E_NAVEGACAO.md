# Dashboard Acadêmico e navegação


> Revisão de 29/11/2026. O dashboard **já existia** (rota, controller, model, views e testes). A queixa "o
> dashboard não aparece" tinha duas causas, ambas corrigidas sem criar um dashboard paralelo:
> 1. a captura enviada era de uma sessão **não autenticada** — o link nunca aparece para visitantes (correto);
> 2. **causa real de descoberta**: depois do login, quem voltava à **homepage** via só "Portal do Cadete" e nenhum
>    link para o dashboard, porque o topo da homepage era HTML estático (sem conhecer a sessão).

## "Meu painel" × "Dashboard Acadêmico"

| | Meu painel | Dashboard Acadêmico |
|---|---|---|
| Rota | `?r=painel` | `?r=dashboard` (detalhe: `?r=dashboard.disciplina&id=…`) |
| O que é | Página inicial personalizada do perfil logado | Relatório gerencial de notas e frequência, calculado no MySQL |
| Quem vê | Toda conta ativa (cada perfil a sua versão) | **admin** e **diretoria** ativos (`dashboard.notas`) |
| Docente | Contagem das próprias turmas + atalho do Diário | — (403 por URL direta) |
| Cadete | Suas matrículas, preferências, projetos | — (403 por URL direta) |
| Funcionário | Portal funcional | — (403 por URL direta) |

As páginas de painel ganharam o sobretítulo "Meu painel · …" e o dashboard passou a se chamar **Dashboard Acadêmico** em todos os pontos (título, menu, cartão da diretoria, atalho do admin).

## Onde o link aparece (somente para admin/diretoria)

| Lugar | Desktop | Celular/tablet (< 1280 px) |
|---|---|---|
| Homepage | Botão **Dashboard** nas ferramentas do topo, ao lado do botão da conta | Item **Dashboard Acadêmico** dentro do menu ☰ |
| Páginas do Campus Digital | Item **Dashboard Acadêmico** na barra superior (rótulo curto "Dashboard" entre 1280 e 1599 px) | Item no menu ☰ |
| Menu "Campus Digital" (abaixo do topo) | 2º item, com ícone e `aria-current` quando ativo | Idem |
| Painel da diretoria / admin | Cartão "Dashboard Acadêmico" com botão | Idem |

Por que na homepage o atalho fica nas ferramentas e não no menu: a barra aprovada da homepage tem só 8–25 px livres em todas as larguras (medido); um item a mais espremeria "Início/A FPIM" e sobreporia a busca. Os itens aprovados do menu **não mudaram**; para visitantes o HTML da homepage é **byte a byte idêntico** ao anterior (verificado com `diff`).

Visitante, cadete, docente e funcionário não veem nenhum link de dashboard; por URL direta recebem 403 (logados) ou vão ao login (visitantes) — testado perfil a perfil.

## Como a navegação é montada agora

- `App\Services\Navegacao`: lista **declarativa** dos itens (rótulo, rota, ação RBAC exigida). Visibilidade decidida por `Policies\Permissoes::pode()`, a mesma regra dos controllers.
- Parciais: `Views/partials/nav_topo_extra.php` (itens extras da barra superior), `Views/partials/nav_campus.php` (menu do Campus), `Views/partials/sessao_topo.php` (Portal do Cadete / conta / Sair / atalho Dashboard).
- Removidos: o `preg_replace` que injetava `<li>` no HTML do menu (`layout/painel.php`) e os `str_replace` do `HomeController` (a homepage virou `Views/home/home.php` com 4 *slots* comentados).

## Conteúdo e regras do dashboard

**Rota:** `index.php?r=dashboard` · detalhe: `index.php?r=dashboard.disciplina&id=…`
**Acesso:** perfis `diretoria` e `admin` (ativos). Qualquer outro perfil recebe **403**; visitante é levado ao login.

## Regra acadêmica aplicada

| Situação da matrícula | Condição (avaliada no MySQL) |
|---|---|
| Pendente de lançamento | `nota IS NULL` ou `aulas_dadas = 0` — **nunca** conta como reprovação |
| Frequência insuficiente | frequência = (aulas_dadas − faltas) / aulas_dadas < 85% |
| Abaixo da média | frequência ≥ 85% e nota < 8,0 |
| Aprovada | nota ≥ 8,0 **e** frequência ≥ 85% |

A frequência geral é **ponderada pelas aulas dadas** (`SUM(aulas_dadas − faltas) / SUM(aulas_dadas)`), não uma média de percentuais.

## Conteúdo da tela

1. **Filtros** (GET, validados): período letivo (somente períodos existentes no formato `AAAA/S`), escola, curso.
2. **Indicadores:** média geral, frequência média, taxa de aprovação (entre matrículas avaliadas) e cadetes em acompanhamento.
3. **Situação das matrículas:** quatro contadores com ícone + rótulo + número (a cor nunca é o único código).
4. **Distribuição das notas:** histograma em tom único com linha tracejada em 8,0 e barra hachurada "sem nota". Tem `role="img"` com descrição e os valores também aparecem em texto.
5. **Média por Escola Superior:** barras horizontais com marcador de 8,0; as oito escolas aparecem mesmo sem matrículas. Cada nome filtra o painel.
6. **Cadetes em acompanhamento:** busca `LIKE` (nome ou matrícula), ordenação por lista branca (`media`, `frequencia`, `nome`, `pendencias`) e paginação `LIMIT/OFFSET` (10/20/50).
7. **Tabelas por disciplina e por curso:** piores médias primeiro; cada disciplina abre o detalhe com todas as matrículas.

## Implementação

| Camada | Arquivo |
|---|---|
| Controller | `app/Controllers/DashboardController.php` (`filtros()`, `index()`, `disciplina()`) |
| Model | `app/Models/Desempenho.php` — todo cálculo em SQL (`COUNT`, `AVG`, `SUM`, `CASE`, `GROUP BY`), parâmetros vinculados |
| Views | `app/Views/dashboard/index.php`, `app/Views/dashboard/disciplina.php`, paginação em `app/Views/layout/_paginacao.php` |
| Estilos | `public/assets/css/painel.css` (classes `.dash-*`, `.kpi`, `.sit-*`, `.histo*`, `.barras*`) |

## Verificação

`tests/backend/test_backend.py` (grupo **dashboard**) recalcula média, frequência, as quatro situações e a taxa de aprovação **direto no MySQL** e confere com o HTML; também tenta períodos inválidos, injeção na busca, ordenação fora da lista e acesso por cadete, docente e funcionário. Resultado da última execução: ver `tests/backend/resultado_backend.md`.

Valores com a base DEMO (período 2026/2, 160 matrículas): média 7,99 · frequência 86,4% · aprovação 26,8% · 41 aprovadas, 38 abaixo da média, 74 com frequência insuficiente, 7 pendentes. São dados **simulados**.

## Testes de navegação (29/11/2026)

`tests/frontend/testes_animacoes_navegacao.py`: link presente para admin/diretoria (home, barra, Campus), ausente para os demais; clique e **teclado** (Tab + Enter) abrem o dashboard real com `aria-current`; menu ☰ no celular; 403 por URL direta; visitante redirecionado ao login; sem rolagem horizontal em 360, 390, 768, 1024, 1366, 1672 e 1920 px (esse teste encontrou e corrigiu uma rolagem de 42 px no dashboard em 768 px). `tests/TesteAssistentesSemBanco.php` cobre o modelo `Navegacao` por perfil.
