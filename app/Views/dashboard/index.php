<?php
/**
 * Dashboard de Monitoramento de Notas (diretoria/administração). Somente leitura.
 * Gráficos em HTML/CSS (sem bibliotecas externas): barras de magnitude em tom único,
 * situação acadêmica sempre com ícone + rótulo + número (nunca só pela cor), e tabelas como "visão de dados".
 */
$qs = fn(array $x = []) => url('dashboard', array_filter(array_merge(['periodo' => $f['periodo'], 'escola' => $f['escola'] ?: '', 'curso' => $f['curso'] ?: '',
    'q' => $f['q'], 'ordem' => $f['ordem'], 'por' => $pg->porPagina], $x), fn($v) => $v !== '' && $v !== null));
$pct = fn($a, $b) => $b > 0 ? round(100 * $a / $b, 1) : null;
$maxDist = max(1, ...array_column($distribuicao, 'n'));
$filtrado = $f['periodo'] || $f['escola'] || $f['curso'];
$situacoes = [
    ['aprovado', 'Aprovadas', (int)($kpi['aprovadas'] ?? 0), 'i-check', 'média ≥ 8,0 e frequência ≥ 85%'],
    ['media', 'Abaixo da média', (int)($kpi['abaixo_media'] ?? 0), 'i-help', 'nota < 8,0 com frequência suficiente'],
    ['frequencia', 'Frequência insuficiente', (int)($kpi['abaixo_frequencia'] ?? 0), 'i-clip', 'frequência < 85%'],
    ['pendente', 'Pendentes de lançamento', (int)($kpi['pendentes'] ?? 0), 'i-plus', 'sem nota ou sem aulas registradas'],
];
?>
<header class="cab-pag linha-entre"><div><p class="sobre">Diretoria · monitoramento acadêmico</p><h1>Dashboard Acadêmico</h1>
  <p class="lead">Desempenho calculado diretamente no PostgreSQL. Regra: aprovação com <strong>média ≥ 8,0</strong> e <strong>frequência ≥ 85%</strong>.</p></div>
  <span class="tag ouro">Somente leitura</span>
</header>

<form class="card filtros dash-filtros" method="get" action="index.php" aria-label="Filtros do dashboard">
  <input type="hidden" name="r" value="dashboard">
  <label class="campo"><span>Período letivo</span><select name="periodo"><option value="">Todos</option>
    <?php foreach ($periodos as $p): ?><option<?= $f['periodo'] === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Escola Superior</span><select name="escola"><option value="">Todas</option>
    <?php foreach ($escolas as $es): ?><option value="<?= (int)$es['id'] ?>"<?= $f['escola'] === (int)$es['id'] ? ' selected' : '' ?>><?= e($es['nome']) ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Curso</span><select name="curso"><option value="">Todos</option>
    <?php foreach ($listaCursos as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $f['curso'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['codigo'] . ' · ' . $c['nome']) ?></option><?php endforeach ?></select></label>
  <div class="botoes f-bt"><button class="cta cta-pri" type="submit">Aplicar filtros</button><?php if ($filtrado): ?><a class="cta cta-sec" href="<?= e(url('dashboard')) ?>">Limpar</a><?php endif ?></div>
</form>

<?php if (!(int)($kpi['matriculas'] ?? 0)): ?>
  <div class="vazio">Nenhuma matrícula encontrada para estes filtros. Cadastre matrículas no Diário acadêmico ou ajuste os filtros.</div>
<?php else: ?>

<section class="dash-kpis" aria-label="Indicadores principais">
  <div class="kpi"><span>Média geral</span><strong><?= num($kpi['media'], 2) ?></strong><small>de <?= (int)$kpi['avaliadas'] ?> matrículas avaliadas</small></div>
  <div class="kpi"><span>Frequência média</span><strong><?= num($kpi['frequencia']) ?>%</strong><small>ponderada por aulas dadas</small></div>
  <div class="kpi"><span>Taxa de aprovação</span><strong><?= num($kpi['taxa_aprovacao']) ?>%</strong><small>entre matrículas já avaliadas</small></div>
  <div class="kpi kpi-alerta"><span>Cadetes em acompanhamento</span><strong><?= (int)$kpi['cadetes_risco'] ?></strong><small>de <?= (int)$kpi['cadetes'] ?> cadetes matriculados</small></div>
</section>

<section class="card dash-bloco" aria-labelledby="t-sit">
  <h2 id="t-sit">Situação das <?= (int)$kpi['matriculas'] ?> matrículas</h2>
  <ul class="dash-situacoes">
    <?php foreach ($situacoes as [$cls, $rot, $n, $ic, $regra]): ?>
      <li class="sit sit-<?= $cls ?>"><svg class="ic" aria-hidden="true"><use href="#<?= $ic ?>"/></svg>
        <span><strong><?= $n ?></strong> <?= e($rot) ?> <small><?= num($pct($n, (int)$kpi['matriculas'])) ?>% · <?= e($regra) ?></small></span></li>
    <?php endforeach ?>
  </ul>
</section>

<div class="grade g2 dash-duo">
  <section class="card dash-bloco" aria-labelledby="t-dist">
    <h2 id="t-dist">Distribuição das notas</h2>
    <p class="nota-txt">Quantidade de matrículas por faixa. A linha tracejada marca a média mínima (8,0).</p>
    <div class="histo" role="img" aria-label="Histograma de notas por faixa; os valores estão na tabela abaixo">
      <?php foreach ($distribuicao as $i => $b): ?>
        <?php if ($i === 4): ?><span class="histo-limite" aria-hidden="true"><i>8,0</i></span><?php endif ?>
        <div class="histo-col<?= $b['aprova'] === null ? ' sem' : ($b['aprova'] ? ' ok' : '') ?>" title="<?= e($b['faixa'] . ': ' . $b['n'] . ' matrícula(s)') ?>">
          <span class="histo-val"><?= $b['n'] ?></span>
          <span class="histo-barra" style="height:<?= max(2, round(100 * $b['n'] / $maxDist)) ?>%"></span>
          <span class="histo-rot"><?= e($b['faixa']) ?></span>
        </div>
      <?php endforeach ?>
    </div>
  </section>

  <section class="card dash-bloco" aria-labelledby="t-esc">
    <h2 id="t-esc">Média por Escola Superior</h2>
    <p class="nota-txt">Escala 0–10; a marca vertical indica 8,0. Frequência e aprovação ao lado.</p>
    <ul class="barras">
      <?php foreach ($escolasAgg as $es): $m = $es['media']; ?>
        <li title="<?= e($es['nome'] . ': média ' . num($m, 2) . ', frequência ' . num($es['frequencia']) . '%') ?>">
          <a class="barras-rot" href="<?= e($qs(['escola' => $es['id'], 'curso' => '', 'pagina' => 1])) ?>"><?= e($es['nome']) ?></a>
          <span class="barras-trilho"><span class="barras-val<?= $m !== null && $m < 8 ? ' baixo' : '' ?>" style="width:<?= $m === null ? 0 : round($m * 10, 1) ?>%"></span><i class="barras-meta" aria-hidden="true"></i></span>
          <span class="barras-num"><?= num($m, 2) ?></span>
          <span class="barras-extra"><?= $es['matriculas'] ? num($es['frequencia']) . '% · ' . num($pct((int)$es['aprovadas'], (int)$es['avaliadas'])) . '% aprov.' : 'sem matrículas' ?></span>
        </li>
      <?php endforeach ?>
    </ul>
  </section>
</div>

<section class="card dash-bloco" aria-labelledby="t-risco">
  <div class="linha-entre"><h2 id="t-risco">Cadetes em acompanhamento</h2><span class="nota-txt"><?= (int)$pg->total ?> cadete(s)</span></div>
  <p class="nota-txt">Ao menos uma disciplina avaliada abaixo da média ou da frequência mínima. Recuperação assistida conforme o regimento (até duas oportunidades).</p>
  <form class="dash-busca" method="get" action="index.php" role="search">
    <?php foreach (['r' => 'dashboard', 'periodo' => $f['periodo'], 'escola' => $f['escola'] ?: '', 'curso' => $f['curso'] ?: ''] as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <label class="campo"><span>Buscar cadete (nome ou matrícula)</span><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="80"></label>
    <label class="campo"><span>Ordenar por</span><select name="ordem">
      <?php foreach (['media' => 'Menor média', 'frequencia' => 'Menor frequência', 'pendencias' => 'Mais disciplinas em risco', 'nome' => 'Nome A–Z'] as $k => $r): ?><option value="<?= $k ?>"<?= $f['ordem'] === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></label>
    <button class="cta cta-sec" type="submit">Buscar</button>
  </form>
  <?php if (!$risco): ?><div class="vazio">Nenhum cadete em acompanhamento com estes critérios.</div><?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Cadetes em acompanhamento">
  <table class="tabela">
    <thead><tr><th scope="col">Cadete</th><th scope="col">Matrícula</th><th scope="col">Escola</th><th scope="col">Média</th><th scope="col">Frequência</th><th scope="col">Disciplinas em risco</th><th scope="col"><span class="sr">Ações</span></th></tr></thead>
    <tbody><?php foreach ($risco as $r): ?><tr>
      <td data-rot="Cadete"><?= e($r['nome_completo']) ?></td>
      <td data-rot="Matrícula"><?= e($r['matricula'] ?? '—') ?></td>
      <td data-rot="Escola"><?= e($r['escola']) ?></td>
      <td data-rot="Média"><span class="valor<?= $r['media'] !== null && $r['media'] < 8 ? ' valor-baixo' : '' ?>"><?= num($r['media'], 2) ?></span></td>
      <td data-rot="Frequência"><span class="valor<?= $r['frequencia'] !== null && $r['frequencia'] < 85 ? ' valor-baixo' : '' ?>"><?= num($r['frequencia']) ?>%</span></td>
      <td data-rot="Em risco"><?= (int)$r['reprovacoes'] ?> de <?= (int)$r['matriculas'] ?></td>
      <td class="acoes"><a class="link-sutil" href="<?= e(url('cadetes.ver', ['id' => $r['id']])) ?>">Cadastro</a></td>
    </tr><?php endforeach ?></tbody>
  </table></div>
  <?php $base = $qs(); require FPIM_APP . '/Views/layout/_paginacao.php'; ?>
  <?php endif ?>
</section>

<section class="card dash-bloco" aria-labelledby="t-disc">
  <h2 id="t-disc">Disciplinas — da menor para a maior média</h2>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Desempenho por disciplina">
  <table class="tabela">
    <thead><tr><th scope="col">Disciplina</th><th scope="col">Curso</th><th scope="col">Docente</th><th scope="col">Matr.</th><th scope="col">Média</th><th scope="col">Mín – máx</th><th scope="col">Frequência</th><th scope="col">Aprovadas</th><th scope="col"><span class="sr">Ações</span></th></tr></thead>
    <tbody><?php foreach ($disciplinas as $d): ?><tr>
      <td data-rot="Disciplina"><?= e($d['codigo'] . ' · ' . $d['nome']) ?></td>
      <td data-rot="Curso"><?= e($d['curso']) ?></td>
      <td data-rot="Docente"><?= e($d['docentes'] ?? '—') ?></td>
      <td data-rot="Matrículas"><?= (int)$d['matriculas'] ?></td>
      <td data-rot="Média"><span class="valor<?= $d['media'] !== null && $d['media'] < 8 ? ' valor-baixo' : '' ?>"><?= num($d['media'], 2) ?></span></td>
      <td data-rot="Mín–máx"><?= num($d['minima'], 1) ?> – <?= num($d['maxima'], 1) ?></td>
      <td data-rot="Frequência"><?= num($d['frequencia']) ?>%</td>
      <td data-rot="Aprovadas"><?= (int)$d['aprovadas'] ?><?= (int)$d['pendentes'] ? ' <small>(' . (int)$d['pendentes'] . ' pend.)</small>' : '' ?></td>
      <td class="acoes"><a class="link-sutil" href="<?= e(url('dashboard.disciplina', ['id' => $d['id'], 'periodo' => $f['periodo']])) ?>">Detalhar</a></td>
    </tr><?php endforeach ?></tbody>
  </table></div>
</section>

<section class="card dash-bloco" aria-labelledby="t-curso">
  <h2 id="t-curso">Resumo por curso</h2>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Desempenho por curso">
  <table class="tabela">
    <thead><tr><th scope="col">Curso</th><th scope="col">Escola</th><th scope="col">Cadetes</th><th scope="col">Média</th><th scope="col">Frequência</th><th scope="col">Aprovação</th></tr></thead>
    <tbody><?php foreach ($cursos as $c): ?><tr>
      <td data-rot="Curso"><a href="<?= e($qs(['curso' => $c['id'], 'pagina' => 1])) ?>"><?= e($c['codigo'] . ' · ' . $c['nome']) ?></a></td>
      <td data-rot="Escola"><?= e($c['escola']) ?></td>
      <td data-rot="Cadetes"><?= (int)$c['cadetes'] ?></td>
      <td data-rot="Média"><span class="valor<?= $c['media'] !== null && $c['media'] < 8 ? ' valor-baixo' : '' ?>"><?= num($c['media'], 2) ?></span></td>
      <td data-rot="Frequência"><?= num($c['frequencia']) ?>%</td>
      <td data-rot="Aprovação"><?= num($pct((int)$c['aprovadas'], (int)$c['avaliadas'])) ?>%</td>
    </tr><?php endforeach ?></tbody>
  </table></div>
</section>
<?php endif ?>
