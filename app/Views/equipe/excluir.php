<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Ação irreversível</p><h1>Excluir integrante</h1>
  <p class="lead"><?= e($c['nome_completo']) ?> · <?= e($c['usuario']) ?> · <?= e($c['perfil']) ?> · situação: <?= e($c['situacao']) ?></p></header>
<form class="card form-auth" method="post" action="<?= e(url('equipe.excluir')) ?>">
  <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
  <?php if ($erro): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif ?>
  <p>Só contas <strong>pendentes ou inativas</strong> podem ser excluídas; contas com histórico acadêmico são protegidas pelo banco e devem permanecer desativadas.</p>
  <label class="campo"><span>Digite <strong><?= e($c['usuario']) ?></strong> para confirmar</span><input name="confirmacao" autocomplete="off" required></label>
  <div class="botoes"><button class="cta cta-perigo" type="submit">Excluir definitivamente</button><a class="cta cta-sec" href="<?= e(url('equipe')) ?>">Cancelar</a></div>
</form>
