<?php
/**
 * Botão de sessão do topo (homepage e Campus Digital).
 *  Visitante ......... "Portal do Cadete" (leva ao login) — idêntico ao layout aprovado.
 *  Conectado ......... nome (leva a "Meu painel") + Sair.
 *  Conectado na home . atalho "Dashboard" (se permitido) + botão compacto da conta: a barra da
 *                      homepage não tem espaço para mais um item de menu nem para o Sair, que
 *                      continua a um clique, em "Meu painel".
 * Variáveis: $__u (usuário da sessão ou null), $__rota, $__navHome (bool).
 */
use App\Core\Csrf;
if (empty($__u)): ?>
      <a class="btn-portal" href="<?= e(url('login')) ?>" aria-label="Portal do Cadete"><svg class="ic"><use href="#i-user"/></svg><span>Portal do Cadete</span></a>
<?php elseif (!empty($__navHome)): ?>
<?php foreach (\App\Services\Navegacao::topo($__u, $__rota ?? '') as $__i): ?>
      <a class="fpim-atalho-dash" href="<?= e($__i['url']) ?>" aria-label="<?= e($__i['rotulo']) ?>"><svg class="ic" aria-hidden="true"><use href="#<?= e($__i['icone']) ?>"/></svg><span><?= e($__i['curto'] ?? $__i['rotulo']) ?></span></a>
<?php endforeach; ?>
      <a class="btn-portal fpim-btn-conta" href="<?= e(url('painel')) ?>" aria-label="Meu painel — <?= e($__u['nome_completo']) ?>" title="Meu painel — <?= e(explode(' ', $__u['nome_completo'])[0]) ?>"><svg class="ic"><use href="#i-user"/></svg><span><?= e(explode(' ', $__u['nome_completo'])[0]) ?></span></a>
<?php else: ?>
      <a class="btn-portal" href="<?= e(url('painel')) ?>" aria-label="Meu painel — <?= e($__u['nome_completo']) ?>"><svg class="ic"><use href="#i-user"/></svg><span><?= e(explode(' ', $__u['nome_completo'])[0]) ?></span></a>
      <form method="post" action="<?= e(url('logout')) ?>" class="form-sair"><?= Csrf::campo() ?><button class="btn-sair" type="submit">Sair</button></form>
<?php endif;
