<?php
/** Campos comuns de conta. Espera: $d, $erros, $escolas; opcionais: $admin (bool), $novo (bool) */
$err = fn($k) => isset($erros[$k]) ? '<span class="erro-campo" id="err-' . e($k) . '">' . e($erros[$k]) . '</span>' : '';
$inv = fn($k) => isset($erros[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : '';
$admin = $admin ?? false; $novo = $novo ?? true;
?>
<div class="form-grade">
  <label class="campo span2"><span>Nome completo *</span><input name="nome_completo" value="<?= e($d['nome_completo'] ?? '') ?>" maxlength="120" required autocomplete="name"<?= $inv('nome_completo') ?>><?= $err('nome_completo') ?></label>
  <label class="campo"><span>Nome de usuário *</span><input name="usuario" value="<?= e($d['usuario'] ?? '') ?>" maxlength="30" required autocomplete="username" pattern="[a-z0-9][a-z0-9._\-]{2,29}"<?= $inv('usuario') ?>><?= $err('usuario') ?></label>
  <label class="campo"><span>E-mail *</span><input name="email" type="email" value="<?= e($d['email'] ?? '') ?>" maxlength="160" required autocomplete="email"<?= $inv('email') ?>><?= $err('email') ?></label>
  <label class="campo"><span>Senha<?= $novo ? ' *' : ' (deixe em branco para manter)' ?></span><input name="senha" type="password" maxlength="128" autocomplete="new-password"<?= $novo ? ' required' : '' ?><?= $inv('senha') ?>><?= $err('senha') ?><small class="dica"><?= e($admin && !($somenteCadete ?? false) ? 'Admin e Diretoria: 8 caracteres, 1 maiúscula e 1 número. Outros perfis: ' . \App\Services\PoliticaSenha::resumo() : \App\Services\PoliticaSenha::resumo($d['perfil'] ?? 'cadete')) ?></small></label>
  <label class="campo"><span>Confirmação da senha<?= $novo ? ' *' : '' ?></span><input name="senha_confirmacao" type="password" maxlength="128" autocomplete="new-password"<?= $novo ? ' required' : '' ?><?= $inv('senha_confirmacao') ?>><?= $err('senha_confirmacao') ?></label>
  <?php if (!($ocultarEscola ?? false)): ?>
  <label class="campo span2"><span>Escola Superior / vínculo acadêmico<?= $admin ? ' (obrigatório para cadetes)' : ' *' ?></span>
    <select name="escola_id"<?= $inv('escola_id') ?>>
      <option value="">Selecione…</option>
      <?php foreach ($escolas as $es): ?><option value="<?= (int)$es['id'] ?>"<?= (int)($d['escola_id'] ?? 0) === (int)$es['id'] ? ' selected' : '' ?>><?= e($es['nome']) ?></option><?php endforeach; ?>
    </select><?= $err('escola_id') ?></label>
  <?php endif; ?>
  <?php if ($admin): ?>
  <?php if (!($somenteCadete ?? false)): ?>
  <label class="campo"><span>Perfil de acesso *</span><select name="perfil"<?= $inv('perfil') ?>>
    <?php foreach (['cadete' => 'Cadete', 'professor' => 'Professor', 'diretoria' => 'Diretoria', 'admin' => 'Administrador'] as $k => $r): ?><option value="<?= $k ?>"<?= ($d['perfil'] ?? 'cadete') === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
  </select><?= $err('perfil') ?></label>
  <?php endif; ?>
  <label class="campo"><span>Situação do cadastro *</span><select name="situacao"<?= $inv('situacao') ?>>
    <?php foreach (['pendente' => 'Pendente', 'ativo' => 'Ativo', 'suspenso' => 'Suspenso', 'inativo' => 'Inativo'] as $k => $r): ?><option value="<?= $k ?>"<?= ($d['situacao'] ?? 'ativo') === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
  </select><?= $err('situacao') ?></label>
  <?php endif; ?>
</div>
