<?php
$qs = fn(array $x = []) => url('cursos', array_filter(array_merge(['q' => $f['q'], 'escola' => $f['escola'], 'status' => $f['status'], 'ordem' => $f['ordem'], 'por' => $pg->porPagina], $x), fn($v) => $v !== '' && $v !== 0 && $v !== null));
$ordens = ['nome' => 'Nome A–Z', 'nome_desc' => 'Nome Z–A', 'recentes' => 'Mais recentes', 'antigos' => 'Mais antigos', 'escola' => 'Escola Superior', 'codigo' => 'Código'];
?>
<header class="cab-pag linha-entre"><div><p class="sobre">Oito Escolas Superiores · catálogo <?= $gestor ? 'completo (gestão)' : 'de cursos ativos' ?></p><h1>Cursos Superiores</h1>
  <p class="lead"><?= (int)$pg->total ?> curso(s) encontrado(s).</p></div>
  <?php if ($gestor): ?><a class="cta cta-pri" href="<?= e(url('cursos.form')) ?>"><svg class="ic"><use href="#i-plus"/></svg>Novo curso</a>
  <?php else: ?><a class="cta cta-pri" href="<?= e(url('orientacao')) ?>">Descobrir meu curso</a><?php endif ?>
</header>
<form class="card filtros" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="cursos">
  <label class="campo f-q"><span>Pesquisar (nome ou código)</span><input name="q" type="search" value="<?= e($f['q']) ?>" maxlength="80" placeholder="Ex.: propulsão"></label>
  <label class="campo"><span>Escola Superior</span><select name="escola"><option value="">Todas</option>
    <?php foreach ($escolas as $es): ?><option value="<?= (int)$es['id'] ?>"<?= $f['escola'] === (int)$es['id'] ? ' selected' : '' ?>><?= e($es['nome']) ?></option><?php endforeach ?></select></label>
  <?php if ($gestor): ?><label class="campo"><span>Status</span><select name="status"><option value="">Todos</option>
    <option value="ativo"<?= $f['status'] === 'ativo' ? ' selected' : '' ?>>Ativos</option><option value="inativo"<?= $f['status'] === 'inativo' ? ' selected' : '' ?>>Inativos</option></select></label><?php endif ?>
  <label class="campo"><span>Ordenar por</span><select name="ordem"><?php foreach ($ordens as $k => $r): ?><option value="<?= $k ?>"<?= $f['ordem'] === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Por página</span><select name="por"><?php foreach ([10, 20, 50] as $n): ?><option<?= $pg->porPagina === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></label>
  <div class="botoes f-bt"><button class="cta cta-pri" type="submit">Filtrar</button><a class="cta cta-sec" href="<?= e(url('cursos')) ?>">Limpar</a></div>
</form>
<?php if (!$cursos): ?><div class="vazio">Nenhum curso para os filtros selecionados.</div><?php else: ?>
<div class="grade g2 portal-catalogo">
<?php foreach ($cursos as $c): ?><article class="card curso-card">
  <div class="curso-top"><span class="tag <?= $c['ativo'] ? 'verde' : '' ?>"><?= $c['ativo'] ? 'Ativo' : 'Inativo' ?></span><span class="sobre"><?= e($c['codigo']) ?></span></div>
  <h2><a href="<?= e(url('cursos.ver', ['id' => $c['id']])) ?>"><?= e($c['nome']) ?></a></h2><p><?= e($c['descricao']) ?></p>
  <p class="nota-txt"><?= e($c['escola_nome']) ?> · <?= (int)$c['semestres'] ?> semestres</p>
  <div class="botoes">
  <?php if ($gestor): ?><a class="cta cta-sec" href="<?= e(url('cursos.form', ['id' => $c['id']])) ?>">Editar</a><a class="cta cta-sec" href="<?= e(url('cursos.excluir', ['id' => $c['id']])) ?>">Excluir…</a>
  <?php else: ?><a class="cta cta-sec" href="<?= e(url('cursos.ver', ['id' => $c['id']])) ?>">Detalhes</a><a class="cta cta-sec" href="<?= e(url('registro', ['curso_id' => $c['id']])) ?>">Escolher este curso</a><?php endif ?>
  </div>
</article><?php endforeach ?></div>
<?php $base = $qs(); require FPIM_APP . '/Views/layout/_paginacao.php'; ?>
<?php endif ?>
