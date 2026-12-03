<?php
/**
 * Paginação reutilizável. Espera: $pg (App\Core\Paginacao) e $base (URL com todos os filtros atuais).
 * Os links preservam pesquisa, filtros e ordenação; só o parâmetro "pagina" muda.
 */
$__link = fn(int $p) => $base . (str_contains($base, '?') ? '&' : '?') . 'pagina=' . $p;
?>
<nav class="paginacao" aria-label="Paginação">
  <span>Página <?= $pg->pagina ?> de <?= $pg->paginas() ?> · <?= $pg->total ?> registro(s)</span>
  <?php if ($pg->pagina > 1): ?><a class="pilula" href="<?= e($__link(1)) ?>">« Primeira</a><a class="pilula" rel="prev" href="<?= e($__link($pg->pagina - 1)) ?>">‹ Anterior</a><?php endif ?>
  <?php for ($__p = max(1, $pg->pagina - 2); $__p <= min($pg->paginas(), $pg->pagina + 2); $__p++): ?>
    <a class="pilula<?= $__p === $pg->pagina ? ' ativa' : '' ?>" href="<?= e($__link($__p)) ?>"<?= $__p === $pg->pagina ? ' aria-current="page"' : '' ?>><?= $__p ?></a>
  <?php endfor ?>
  <?php if ($pg->pagina < $pg->paginas()): ?><a class="pilula" rel="next" href="<?= e($__link($pg->pagina + 1)) ?>">Próxima ›</a><a class="pilula" href="<?= e($__link($pg->paginas())) ?>">Última »</a><?php endif ?>
</nav>
