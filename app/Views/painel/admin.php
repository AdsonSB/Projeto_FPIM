<header class="cab-pag"><p class="sobre">Meu painel · Administração geral · FPIM</p><h1>Centro de comando institucional</h1>
<p class="lead">Controle de acesso, secretaria, cursos, corpo docente e trilha de auditoria.</p></header>
<div class="stats"><div><strong><?= (int)($cadetes['ativo']??0) ?></strong><span>Cadetes ativos</span></div>
<div><strong><?= (int)($cadetes['pendente']??0) ?></strong><span>Inscrições pendentes</span></div>
<div><strong><?= (int)($professores['ativo']??0) ?></strong><span>Docentes ativos</span></div>
<div><strong><?= (int)($diretores['ativo']??0) ?></strong><span>Diretores ativos</span></div>
<div><strong><?= (int)($funcionarios['ativo']??0) ?></strong><span>Funcionários ativos</span></div></div>
<div class="grade g2 portal-catalogo">
<div class="card"><h2>Pré-cadastros dos cadetes</h2><p>Aprovação, consulta, edição e exclusão do CRUD independente de cadetes.</p><div class="botoes"><a class="cta cta-pri" href="<?=e(url('cadetes',['situacao'=>'pendente']))?>">Revisar pendentes</a><a class="cta cta-sec" href="<?=e(url('cadetes'))?>">Todos os cadetes</a></div></div>
<div class="card"><h2>Diretoria, docentes, funcionários e administração</h2><p>CRUD exclusivo do quadro funcional da equipe institucional, com controle de perfis no servidor.</p><a class="cta cta-sec" href="<?=e(url('equipe'))?>">Gerenciar equipe</a></div>
<div class="card"><h2>Cursos e disciplinas</h2><p>Catálogo dinâmico com busca, filtros, ordenação, paginação, edição e exclusão protegida.</p><a class="cta cta-sec" href="<?=e(url('cursos'))?>">Gerenciar cursos</a><a class="cta cta-sec" href="<?=e(url('academico'))?>">Notas e frequência</a></div>
<div class="card"><h2>Calendário e projetos</h2><p>Publique as datas acadêmicas e crie vagas para participação de cadetes em projetos.</p><a class="cta cta-sec" href="<?=e(url('agenda'))?>">Agenda</a><a class="cta cta-sec" href="<?=e(url('projetos'))?>">Projetos</a></div>
</div><p class="nota-txt">Módulos de custos, cantina e refeitório estão planejados, mas ainda não devem ser considerados implementados.</p>
<p><a class="cta cta-sec" href="<?=e(url('dashboard'))?>">Dashboard Acadêmico</a></p>
