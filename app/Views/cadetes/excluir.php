<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Ação irreversível</p><h1>Excluir definitivamente</h1>
  <p class="lead"><?= e($c['nome_completo']) ?> · <?= e($c['usuario']) ?> · <?= e($c['matricula'] ?? 'sem matrícula') ?></p></header>
<form class="card form-auth" method="post" action="<?= e(url('cadetes.excluir', ['id' => $c['id']])) ?>">
  <?= Csrf::campo() ?>
  <?php if ($erro): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <p>A exclusão só é permitida para cadastros <strong>pendentes ou inativos</strong> sem registros acadêmicos vinculados. Prefira <strong>desativar</strong>, que preserva o histórico.</p>
  <label class="campo"><span>Digite <strong><?= e($c['usuario']) ?></strong> para confirmar</span><input name="confirmacao" autocomplete="off" required></label>
  <div class="botoes"><button class="cta cta-perigo" type="submit">Excluir definitivamente</button><a class="cta cta-sec" href="<?= e(url('cadetes.ver', ['id' => $c['id']])) ?>">Cancelar</a></div>
</form>
