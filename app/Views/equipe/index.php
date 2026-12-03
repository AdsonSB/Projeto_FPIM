<?php
$qs = fn(array $x = []) => url('equipe', array_filter(array_merge(['q' => $f['q'], 'perfil' => $f['perfil'], 'situacao' => $f['situacao'], 'ordem' => $f['ordem'], 'dir' => $f['dir'], 'por' => $pg->porPagina], $x), fn($v) => $v !== '' && $v !== null));
$rotPerfil = ['professor' => 'Docente', 'diretoria' => 'Diretoria', 'admin' => 'Administração', 'funcionario' => 'Funcionário'];
$col = function (string $k, string $rot) use ($f, $qs) {
    $ativa = $f['ordem'] === $k; $dir = $ativa && $f['dir'] === 'asc' ? 'desc' : 'asc';
    return '<th scope="col"' . ($ativa ? ' aria-sort="' . ($f['dir'] === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a href="' . e($qs(['ordem' => $k, 'dir' => $dir])) . '">' . e($rot) . ($ativa ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
};
?>
<header class="cab-pag linha-entre"><div><p class="sobre">Diretoria e administração</p><h1>Equipe institucional</h1>
  <p class="lead"><?= (int)$pg->total ?> integrante(s). Cargo e setor são informativos: as permissões vêm do perfil.</p></div>
  <a class="cta cta-pri" href="<?= e(url('equipe.form')) ?>"><svg class="ic"><use href="#i-plus"/></svg>Cadastrar integrante</a></header>
<form class="card filtros" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="equipe">
  <label class="campo f-q"><span>Pesquisar</span><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="80" placeholder="Nome, e-mail ou usuário"></label>
  <label class="campo"><span>Perfil</span><select name="perfil"><option value="">Todos</option><?php foreach ($rotPerfil as $k => $r): ?><option value="<?= $k ?>"<?= $f['perfil'] === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Situação</span><select name="situacao"><option value="">Todas</option><?php foreach (['pendente', 'ativo', 'suspenso', 'inativo'] as $s): ?><option value="<?= $s ?>"<?= $f['situacao'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select></label>
  <label class="campo"><span>Por página</span><select name="por"><?php foreach ([10, 20, 50] as $n): ?><option<?= $pg->porPagina === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></label>
  <div class="botoes f-bt"><button class="cta cta-pri" type="submit">Filtrar</button><a class="cta cta-sec" href="<?= e(url('equipe')) ?>">Limpar</a></div>
</form>
<?php if (!$itens): ?><div class="vazio">Nenhum integrante encontrado.</div><?php else: ?>
<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Equipe">
<table class="tabela"><thead><tr><?= $col('nome', 'Nome') ?><?= $col('perfil', 'Perfil') ?><th scope="col">Cargo · setor</th><?= $col('situacao', 'Situação') ?><?= $col('cadastro', 'Cadastro') ?><th scope="col"><span class="sr">Ações</span></th></tr></thead>
<tbody><?php foreach ($itens as $p): $v = $vinculos[(int)$p['id']] ?? null; $pode = \App\Policies\Permissoes::editaEquipe($u['perfil'], $p['perfil']); ?><tr>
  <td data-rot="Nome"><strong><?= e($p['nome_completo']) ?></strong><br><small><?= e($p['usuario']) ?> · <?= e($p['email']) ?></small></td>
  <td data-rot="Perfil"><span class="tag <?= $p['perfil'] === 'admin' ? 'ouro' : ($p['perfil'] === 'diretoria' ? 'roxo' : '') ?>"><?= e($rotPerfil[$p['perfil']] ?? $p['perfil']) ?></span></td>
  <td data-rot="Cargo"><?= $v ? e($v['cargo'] . ' · ' . $v['setor']) : '—' ?></td>
  <td data-rot="Situação"><?= e($p['situacao']) ?></td>
  <td data-rot="Cadastro"><?= e(date('d/m/Y', strtotime($p['criado_em']))) ?></td>
  <td class="acoes"><?php if ($pode): ?><a class="link-sutil" href="<?= e(url('equipe.form', ['id' => $p['id']])) ?>">Editar</a><?php if ((int)$p['id'] !== (int)$u['id']): ?> · <a class="link-sutil" href="<?= e(url('equipe.excluir', ['id' => $p['id']])) ?>">Excluir…</a><?php endif ?><?php else: ?><small>somente leitura</small><?php endif ?></td>
</tr><?php endforeach ?></tbody></table></div>
<?php $base = $qs(); require FPIM_APP . '/Views/layout/_paginacao.php'; ?>
<?php endif ?>
