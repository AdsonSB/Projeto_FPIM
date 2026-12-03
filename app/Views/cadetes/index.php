<?php
$admin = \App\Policies\Permissoes::administra($u['perfil']);
$filtrosUrl = array_diff_key($f, ['perfis' => 1]);
$qs = fn(array $mais) => url('cadetes', array_filter(array_merge($filtrosUrl, ['por' => $pg->porPagina], $mais), fn($v) => $v !== '' && $v !== null && $v !== 0));
$por = $pg->porPagina;
$col = function (string $k, string $rot) use ($f, $qs) {
    $ativa = $f['ordem'] === $k; $dir = $ativa && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $aria = $ativa ? ' aria-sort="' . ($f['dir'] === 'asc' ? 'ascending' : 'descending') . '"' : '';
    return '<th scope="col"' . $aria . '><a href="' . e($qs(['ordem' => $k, 'dir' => $dir, 'pagina' => 1])) . '">' . e($rot) . ($ativa ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
};
$rotSit = ['pendente' => 'ouro', 'ativo' => 'verde', 'suspenso' => 'roxo', 'inativo' => ''];
?>
<header class="cab-pag linha-entre"><div><p class="sobre">Campus Digital</p><h1>Cadetes</h1>
  <p class="lead"><?= (int)$pg->total ?> resultado(s)</p></div>
  <?php if ($admin): ?><a class="cta cta-pri" href="<?= e(url('cadetes.novo')) ?>"><svg class="ic"><use href="#i-plus"/></svg>Cadastrar</a><?php endif; ?>
</header>
<form class="card filtros" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="cadetes">
  <label class="campo f-q"><span>Pesquisar</span><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="80" placeholder="Nome, e-mail, usuário ou matrícula"></label>
  <label class="campo"><span>Pesquisar em</span><select name="campo">
    <?php foreach (['todos' => 'Todos os campos', 'nome' => 'Nome', 'email' => 'E-mail', 'usuario' => 'Usuário', 'matricula' => 'Matrícula'] as $k => $r): ?><option value="<?= $k ?>"<?= $f['campo'] === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></label>
  <label class="campo"><span>Situação</span><select name="situacao"><option value="">Todas</option>
    <?php foreach (['pendente', 'ativo', 'suspenso', 'inativo'] as $s): ?><option value="<?= $s ?>"<?= $f['situacao'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
  <label class="campo"><span>Escola Superior</span><select name="escola"><option value="">Todas</option>
    <?php foreach ($escolas as $es): ?><option value="<?= (int)$es['id'] ?>"<?= (int)$f['escola'] === (int)$es['id'] ? ' selected' : '' ?>><?= e($es['nome']) ?></option><?php endforeach; ?></select></label>

  <label class="campo"><span>Por página</span><select name="por"><?php foreach ([5, 10, 20, 50] as $n): ?><option<?= $por === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
  <input type="hidden" name="ordem" value="<?= e($f['ordem']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
  <div class="botoes f-bt"><button class="cta cta-pri" type="submit">Filtrar</button><a class="cta cta-sec" href="<?= e(url('cadetes')) ?>">Limpar</a></div>
</form>
<?php if (!$itens): ?>
  <div class="vazio">Nenhum cadastro encontrado com esses critérios.</div>
<?php else: ?>
<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Lista de cadastros">
<table class="tabela">
  <thead><tr><?= $col('matricula', 'Matrícula') ?><?= $col('nome', 'Nome') ?><?= $col('usuario', 'Usuário') ?><?= $col('email', 'E-mail') ?><?= $col('escola', 'Escola Superior') ?><?= $col('situacao', 'Situação') ?><?= $col('cadastro', 'Cadastro') ?><th scope="col"><span class="sr">Ações</span></th></tr></thead>
  <tbody>
  <?php foreach ($itens as $c): ?>
    <tr>
      <td data-rot="Matrícula"><?= e($c['matricula'] ?? '—') ?></td>
      <td data-rot="Nome"><a href="<?= e(url('cadetes.ver', ['id' => $c['id']])) ?>"><?= e($c['nome_completo']) ?></a></td>
      <td data-rot="Usuário"><?= e($c['usuario']) ?></td>
      <td data-rot="E-mail"><?= e($c['email']) ?></td>
      <td data-rot="Escola"><?= e($c['escola_nome'] ?? '—') ?></td>
      <td data-rot="Situação"><span class="tag <?= $rotSit[$c['situacao']] ?>"><?= e($c['situacao']) ?></span></td>
      <td data-rot="Cadastro"><?= e(date('d/m/Y', strtotime($c['criado_em']))) ?></td>
      <td class="acoes"><a class="link-sutil" href="<?= e(url('cadetes.ver', ['id' => $c['id']])) ?>">Detalhes</a><?php if ($admin): ?> · <a class="link-sutil" href="<?= e(url('cadetes.editar', ['id' => $c['id']])) ?>">Editar</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php $base = $qs([]); require FPIM_APP . '/Views/layout/_paginacao.php'; ?>
<?php endif; ?>
