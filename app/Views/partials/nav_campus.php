<?php
/**
 * Menu "Campus Digital" das páginas internas, montado por App\Services\Navegacao a partir da
 * matriz de permissões. Variáveis: $__u, $__rota.
 */
if (!empty($__u)): ?>
  <nav class="painel-nav" aria-label="Campus Digital">
<?php foreach (\App\Services\Navegacao::campus($__u, $__rota ?? '') as $__i): ?>
    <a<?= $__i['classe'] ? ' class="' . e($__i['classe']) . '"' : '' ?> href="<?= e($__i['url']) ?>"<?= $__i['atual'] ? ' aria-current="page"' : '' ?>><?php if ($__i['icone']): ?><svg class="ic" aria-hidden="true"><use href="#<?= e($__i['icone']) ?>"/></svg><?php endif; ?><?= e($__i['rotulo']) ?></a>
<?php endforeach; ?>
    <span class="painel-quem"><span class="tag <?= $__u['perfil'] === 'admin' ? 'ouro' : ($__u['perfil'] === 'professor' ? 'roxo' : '') ?>"><?= e(ucfirst($__u['perfil'])) ?></span> <?= e($__u['usuario']) ?></span>
  </nav>
<?php endif;
