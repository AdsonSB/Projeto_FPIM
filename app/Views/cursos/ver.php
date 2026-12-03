<header class="cab-pag linha-entre"><div><p class="sobre"><?= e($c['escola_nome']) ?> · <?= e($c['codigo']) ?></p><h1><?= e($c['nome']) ?></h1></div>
  <div class="botoes"><a class="cta cta-sec" href="<?= e(url('cursos')) ?>">Voltar ao catálogo</a>
  <?php if ($gestor): ?><a class="cta cta-pri" href="<?= e(url('cursos.form', ['id' => $c['id']])) ?>">Editar</a><?php elseif ($c['ativo']): ?><a class="cta cta-pri" href="<?= e(url('registro', ['curso_id' => $c['id']])) ?>">Escolher este curso</a><?php endif ?></div>
</header>
<div class="grade g2">
  <div class="card"><h3>Sobre o curso</h3><p><?= e($c['descricao']) ?></p></div>
  <div class="card"><h3>Ficha</h3><dl class="linhas">
    <div><dt>Código</dt><dd><?= e($c['codigo']) ?></dd></div>
    <div><dt>Escola Superior</dt><dd><?= e($c['escola_nome']) ?></dd></div>
    <div><dt>Duração</dt><dd><?= (int)$c['semestres'] ?> semestres</dd></div>
    <div><dt>Status</dt><dd><span class="tag <?= $c['ativo'] ? 'verde' : '' ?>"><?= $c['ativo'] ? 'Ativo' : 'Inativo' ?></span></dd></div>
    <?php if ($gestor): ?><div><dt>Disciplinas vinculadas</dt><dd><?= (int)$c['total_disciplinas'] ?></dd></div><div><dt>Candidatos interessados</dt><dd><?= (int)$c['total_interessados'] ?></dd></div><?php endif ?>
  </dl><p class="nota-txt">Ingresso por avaliação (aprovação com ≥ 80%). Aprovação nas disciplinas: média ≥ 8,0 e frequência ≥ 85%.</p></div>
</div>
