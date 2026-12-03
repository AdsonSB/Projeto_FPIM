<?php use App\Core\Csrf; $admin = \App\Policies\Permissoes::administra($u['perfil']); ?>
<header class="cab-pag linha-entre"><div><p class="sobre"><?= e(ucfirst($c['perfil'])) ?></p><h1><?= e($c['nome_completo']) ?></h1></div>
  <div class="botoes"><a class="cta cta-sec" href="<?= e(url('cadetes')) ?>">Voltar à lista</a><?php if ($admin): ?><a class="cta cta-pri" href="<?= e(url('cadetes.editar', ['id' => $c['id']])) ?>">Editar</a><?php endif; ?></div>
</header>
<div class="grade g2">
  <div class="card"><h3>Dados do cadastro</h3>
    <dl class="linhas">
      <div><dt>Identificador</dt><dd>#<?= (int)$c['id'] ?></dd></div>
      <div><dt>Matrícula</dt><dd><?= e($c['matricula'] ?? '—') ?></dd></div>
      <div><dt>Usuário</dt><dd><?= e($c['usuario']) ?></dd></div>
      <div><dt>E-mail</dt><dd><?= e($c['email']) ?></dd></div>
      <div><dt>Escola Superior</dt><dd><?= e($c['escola_nome'] ?? '—') ?></dd></div>
      <div><dt>Perfil</dt><dd><?= e($c['perfil']) ?></dd></div>
      <div><dt>Situação</dt><dd><?= e($c['situacao']) ?><?= $c['desativado_em'] ? ' desde ' . e(date('d/m/Y', strtotime($c['desativado_em']))) : '' ?></dd></div>
      <div><dt>Cadastro</dt><dd><?= e(date('d/m/Y H:i', strtotime($c['criado_em']))) ?></dd></div>
      <div><dt>Último acesso</dt><dd><?= $c['ultimo_login'] ? e(date('d/m/Y H:i', strtotime($c['ultimo_login']))) : 'Nunca' ?></dd></div>
    </dl>
  </div>
  <?php if ($admin): ?>
  <div class="card"><h3>Situação do cadastro</h3>
    <p>Desativar mantém os registros e bloqueia o acesso imediatamente. É a forma recomendada de “excluir”.</p>
    <div class="botoes">
      <?php foreach (['ativo' => ['Ativar', 'cta-pri'], 'suspenso' => ['Suspender', 'cta-sec'], 'inativo' => ['Desativar', 'cta-sec']] as $s => [$rot, $cls]): if ($s === $c['situacao']) continue; ?>
        <form method="post" action="<?= e(url('cadetes.situacao', ['id' => $c['id']])) ?>"<?= $s !== 'ativo' ? ' data-confirmar="' . e($rot . ' o cadastro de ' . $c['nome_completo'] . '?') . '"' : '' ?>>
          <?= Csrf::campo() ?><input type="hidden" name="situacao" value="<?= $s ?>"><button class="cta <?= $cls ?>" type="submit"><?= $rot ?></button>
        </form>
      <?php endforeach; ?>
    </div>
    <?php if (in_array($c['situacao'], ['pendente', 'inativo'], true) && (int)$c['id'] !== (int)$u['id']): ?>
      <p class="nota-txt"><a class="link-perigo" href="<?= e(url('cadetes.excluir', ['id' => $c['id']])) ?>">Excluir definitivamente…</a></p>
    <?php endif; ?>
    <?php if ($historico): ?>
      <h3>Histórico</h3>
      <ul class="historico"><?php foreach ($historico as $h): ?><li><time><?= e(date('d/m/Y H:i', strtotime($h['criado_em']))) ?></time> · <?= e($h['acao']) ?><?= $h['ator'] ? ' por ' . e($h['ator']) : '' ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
