<?php
/**
 * Itens extras da barra superior conforme a permissão da sessão (ex.: Dashboard Acadêmico).
 * Usado na homepage e no layout do Campus Digital. Visitante: não imprime nada.
 * Variáveis: $__u (usuário da sessão ou null), $__rota (rota atual),
 *            $__navHome (true na homepage: o item só aparece no menu compacto/hambúrguer,
 *            porque na barra larga da homepage não há espaço — lá o atalho fica nas ferramentas).
 */
foreach (\App\Services\Navegacao::topo($__u ?? null, $__rota ?? '') as $__i): ?>
        <li<?= !empty($__navHome) ? ' class="fpim-so-compacto"' : '' ?>><a class="menu-link <?= e($__i['classe']) ?><?= $__i['atual'] ? ' ativo' : '' ?>" href="<?= e($__i['url']) ?>"<?= $__i['atual'] ? ' aria-current="page"' : '' ?>><?php if ($__i['icone']): ?><svg class="ic" aria-hidden="true"><use href="#<?= e($__i['icone']) ?>"/></svg><?php endif; ?><span class="menu-rotulo-longo"><?= e($__i['rotulo']) ?></span><span class="menu-rotulo-curto" aria-hidden="true"><?= e($__i['curto'] ?? $__i['rotulo']) ?></span></a></li>
<?php endforeach;
