<header class="cab-pag"><p class="sobre">Meu painel · Conselho de Direção · FPIM</p><h1>Diretoria acadêmica</h1>
<p class="lead">Supervisão das Escolas Superiores, cursos, docentes, cadetes e calendário institucional.</p></header>
<div class="stats"><div><strong><?= (int)($cadetes['ativo']??0) ?></strong><span>Cadetes ativos</span></div>
<div><strong><?= (int)($cadetes['pendente']??0) ?></strong><span>Pré-cadastros pendentes</span></div>
<div><strong><?= (int)($professores['ativo']??0) ?></strong><span>Docentes ativos</span></div></div>
<div class="card dash-chamada"><div><h2>Dashboard Acadêmico</h2><p>Média, frequência, taxa de aprovação, distribuição das notas e cadetes que precisam de acompanhamento, com filtros por período, Escola e curso.</p></div><a class="cta cta-pri" href="<?=e(url('dashboard'))?>">Abrir Dashboard Acadêmico</a></div>
<div class="grade g2 portal-catalogo">
<div class="card"><h2>Gestão de cursos</h2><p>Catálogo real, edição de cursos e distribuição pelas oito Escolas Superiores.</p><a class="cta cta-sec" href="<?=e(url('cursos'))?>">Gerenciar cursos</a></div>
<div class="card"><h2>Secretaria acadêmica</h2><p>Cadastro e acompanhamento de cadetes, avaliação e frequência.</p><a class="cta cta-sec" href="<?=e(url('academico'))?>">Diário acadêmico</a></div>
<div class="card"><h2>Equipe docente</h2><p>Gestão de professores; contas de administradores e diretoria são restritas.</p><a class="cta cta-sec" href="<?=e(url('equipe'))?>">Gerenciar docentes</a></div>
<div class="card"><h2>Planejamento institucional</h2><p>Calendário de aulas e provas, eventos e projetos de extensão.</p><a class="cta cta-sec" href="<?=e(url('agenda'))?>">Calendário</a><a class="cta cta-sec" href="<?=e(url('projetos'))?>">Projetos</a></div>
</div>
<p class="nota-txt">Refeitório, cantina, orçamento e custos exigem módulos financeiros próprios, ainda não implementados. Evitaremos exibir valores sem fonte.</p>
