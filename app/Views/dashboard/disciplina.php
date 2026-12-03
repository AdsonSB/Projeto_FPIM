<?php $rot = ['aprovado' => ['Aprovado', 'verde'], 'media' => ['Abaixo da média', 'ouro'], 'frequencia' => ['Frequência < 85%', 'roxo'], 'pendente' => ['Pendente', '']]; ?>
<header class="cab-pag linha-entre"><div><p class="sobre"><?= e($d['escola']) ?> · <?= e($d['curso']) ?></p><h1><?= e($d['codigo'] . ' · ' . $d['nome']) ?></h1>
  <p class="lead"><?= count($itens) ?> matrícula(s)<?= $f['periodo'] ? ' em ' . e($f['periodo']) : '' ?>. Somente leitura — lançamentos são feitos pelo docente no Diário.</p></div>
  <a class="cta cta-sec" href="<?= e(url('dashboard', array_filter(['periodo' => $f['periodo']]))) ?>">Voltar ao dashboard</a></header>
<?php if (!$itens): ?><div class="vazio">Sem matrículas nesta disciplina para o período.</div><?php else: ?>
<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Matrículas da disciplina">
<table class="tabela"><thead><tr><th scope="col">Cadete</th><th scope="col">Matrícula</th><th scope="col">Período</th><th scope="col">Nota</th><th scope="col">Faltas / aulas</th><th scope="col">Frequência</th><th scope="col">Situação</th></tr></thead>
<tbody><?php foreach ($itens as $m): [$r, $c] = $rot[$m['situacao']]; ?><tr>
  <td data-rot="Cadete"><?= e($m['cadete']) ?></td><td data-rot="Matrícula"><?= e($m['matricula'] ?? '—') ?></td><td data-rot="Período"><?= e($m['periodo_letivo']) ?></td>
  <td data-rot="Nota"><?= $m['nota'] === null ? 'sem nota' : num($m['nota'], 2) ?></td><td data-rot="Faltas/aulas"><?= (int)$m['faltas'] ?> / <?= (int)$m['aulas_dadas'] ?></td>
  <td data-rot="Frequência"><?= num($m['frequencia']) ?>%</td><td data-rot="Situação"><span class="tag <?= $c ?>"><?= e($r) ?></span></td>
</tr><?php endforeach ?></tbody></table></div>
<?php endif ?>
