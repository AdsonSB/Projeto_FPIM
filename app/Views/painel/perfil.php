<?php use App\Core\Csrf;
$err = fn($k) => isset($erros[$k]) ? '<span class="erro-campo" id="err-' . e($k) . '">' . e($erros[$k]) . '</span>' : '';
$inv = fn($k) => isset($erros[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : ''; ?>
<header class="cab-pag"><p class="sobre">Conta</p><h1>Meus dados</h1>
  <p class="lead">Você pode alterar nome, e-mail e senha. Usuário, perfil, situação e Escola são alterados pela administração.</p></header>
<form class="card" method="post" action="<?= e(url('perfil')) ?>" novalidate>
  <?= Csrf::campo() ?>
  <?php if ($erros): ?><div class="alerta alerta-erro" role="alert">Revise os campos destacados.</div><?php endif; ?>
  <div class="form-grade">
    <label class="campo span2"><span>Nome completo</span><input name="nome_completo" value="<?= e($d['nome_completo']) ?>" maxlength="120" required<?= $inv('nome_completo') ?>><?= $err('nome_completo') ?></label>
    <label class="campo"><span>Nome de usuário</span><input value="<?= e($u['usuario']) ?>" disabled></label>
    <label class="campo"><span>E-mail</span><input name="email" type="email" value="<?= e($d['email']) ?>" maxlength="160" required<?= $inv('email') ?>><?= $err('email') ?></label>
    <label class="campo"><span>Nova senha (opcional)</span><input name="senha" type="password" maxlength="128" autocomplete="new-password"<?= $inv('senha') ?>><?= $err('senha') ?></label>
    <label class="campo"><span>Confirmação da nova senha</span><input name="senha_confirmacao" type="password" maxlength="128" autocomplete="new-password"<?= $inv('senha_confirmacao') ?>><?= $err('senha_confirmacao') ?></label>
    <label class="campo span2"><span>Senha atual (obrigatória para salvar) *</span><input name="senha_atual" type="password" maxlength="128" required autocomplete="current-password"<?= $inv('senha_atual') ?>><?= $err('senha_atual') ?></label>
  </div>
  <button class="cta cta-pri" type="submit">Salvar alterações</button>
</form>
