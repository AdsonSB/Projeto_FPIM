<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Controle acadêmico FPIM</p><h1>Notas, frequência e disciplinas</h1>
<p class="lead">Dados reais, atribuídos por disciplina e período. Média mínima 8,0 e frequência mínima 85%.</p></header>
<?php if($gestor): ?>
<section class="card"><h2>Vincular cadete a uma disciplina</h2>
<p class="nota-txt">As notas somente poderão ser lançadas depois que a secretaria atribuir um docente à matrícula.</p>
<form method="post" action="<?=e(url('academico.matricular'))?>" class="form-grade">
<?=Csrf::campo()?>
<label class="campo"><span>Cadete</span><select name="cadete_id" required><option value="">Selecione</option><?php foreach($cadetes as $c):?><option value="<?= (int)$c['id'] ?>"><?=e($c['nome_completo'])?></option><?php endforeach ?></select></label>
<label class="campo"><span>Docente responsável</span><select name="docente_id" required><option value="">Selecione</option><?php foreach($docentes as $d):?><option value="<?= (int)$d['id'] ?>"><?=e($d['nome_completo'])?></option><?php endforeach ?></select></label>
<label class="campo"><span>Disciplina</span><select name="disciplina_id" required><option value="">Selecione</option><?php foreach($disciplinas as $d):?><option value="<?= (int)$d['id'] ?>"><?=e($d['curso'].' — '.$d['nome'])?></option><?php endforeach ?></select></label>
<label class="campo"><span>Período letivo (AAAA/1 ou AAAA/2)</span><input name="periodo_letivo" maxlength="6" pattern="20[0-9]{2}/[12]" value="<?= date('Y').'/1' ?>" required></label>
<div class="botoes"><button class="cta cta-pri" type="submit">Vincular matrícula</button></div></form></section>
<?php endif ?>
<?php $qs = fn() => url('academico', array_filter(['periodo' => $f['periodo'], 'disciplina' => $f['disciplina'], 'q' => $f['q'], 'por' => $pg->porPagina])); ?>
<section class="card"><h2>Diário acadêmico · <?= (int)$pg->total ?> matrícula(s)<?= $u['perfil'] === 'professor' ? ' atribuídas a você' : '' ?></h2>
<form class="filtros diario-filtros" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="academico">
  <label class="campo"><span>Período</span><select name="periodo"><option value="">Todos</option><?php foreach ($periodos as $p): ?><option<?= $f['periodo'] === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Disciplina</span><select name="disciplina"><option value="">Todas</option><?php foreach ($filtroDisciplinas as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $f['disciplina'] === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['nome']) ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Cadete</span><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="80" placeholder="Parte do nome"></label>
  <div class="botoes"><button class="cta cta-sec" type="submit">Filtrar</button></div>
</form>
<?php if (!$itens): ?><p class="vazio">Nenhuma matrícula para estes filtros.</p><?php endif ?>
<?php foreach ($itens as $item): ?><form method="post" action="<?= e(url('academico.lancar')) ?>" class="diario-linha">
<?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
<div><strong><?= e($item['cadete']) ?></strong><small><?= e($item['codigo'] . ' · ' . $item['disciplina']) ?> · <?= e($item['periodo_letivo']) ?><br>Docente: <?= e($item['professor'] ?? '—') ?></small></div>
<label class="campo"><span>Nota (0–10)</span><input name="nota" inputmode="decimal" type="number" step="0.01" min="0" max="10" value="<?= e($item['nota'] ?? '') ?>" placeholder="Pendente"></label>
<label class="campo"><span>Faltas</span><input name="faltas" type="number" min="0" value="<?= (int)$item['faltas'] ?>" required></label>
<label class="campo"><span>Aulas dadas</span><input name="aulas_dadas" type="number" min="0" value="<?= (int)$item['aulas_dadas'] ?>" required></label>
<button type="submit" class="cta cta-sec">Salvar</button></form><?php endforeach ?>
<?php $base = $qs(); require FPIM_APP . '/Views/layout/_paginacao.php'; ?></section>
