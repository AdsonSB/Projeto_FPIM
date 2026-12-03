<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Ação irreversível</p><h1>Excluir curso</h1>
  <p class="lead"><?= e($c['codigo']) ?> · <?= e($c['nome']) ?> · <?= e($c['escola_nome']) ?></p></header>
<form class="card form-auth" method="post" action="<?= e(url('cursos.excluir')) ?>">
  <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
  <?php if ($erro): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif ?>
  <p>O registro será apagado do banco (<code>DELETE</code>). Cursos com disciplinas (<?= (int)$c['total_disciplinas'] ?>) ou candidatos interessados (<?= (int)$c['total_interessados'] ?>) são protegidos pelo banco: nesse caso, marque-o como <strong>inativo</strong>.</p>
  <label class="campo"><span>Digite o código <strong><?= e($c['codigo']) ?></strong> para confirmar</span><input name="confirmacao" autocomplete="off" required></label>
  <div class="botoes"><button class="cta cta-perigo" type="submit">Excluir definitivamente</button><a class="cta cta-sec" href="<?= e(url('cursos.ver', ['id' => $c['id']])) ?>">Cancelar</a></div>
</form>
