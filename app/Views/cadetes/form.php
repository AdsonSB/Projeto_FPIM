<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Administração</p><h1><?= e($titulo) ?></h1>
  <?php if (!$novo): ?><p class="lead">Matrícula <?= e($d['matricula'] ?? '—') ?> · #<?= (int)$d['id'] ?></p><?php endif; ?></header>
<form class="card" method="post" action="<?= e($novo ? url('cadetes.novo') : url('cadetes.editar', ['id' => $d['id']])) ?>" novalidate>
  <?= Csrf::campo() ?>
  <?php if ($erros): ?><div class="alerta alerta-erro" role="alert">Não foi possível salvar. Revise os campos destacados.</div><?php endif; ?>
  <?php $admin = true; $somenteCadete = true; require FPIM_APP . '/Views/auth/_campos_conta.php'; ?>
  <div class="botoes"><button class="cta cta-pri" type="submit"><?= $novo ? 'Cadastrar' : 'Salvar alterações' ?></button>
    <a class="cta cta-sec" href="<?= e($novo ? url('cadetes') : url('cadetes.ver', ['id' => $d['id']])) ?>">Cancelar</a></div>
</form>
