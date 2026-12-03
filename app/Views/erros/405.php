<section class="auth"><header class="cab-pag"><p class="sobre">Erro 405</p><h1>Método não permitido</h1><p class="lead">Esta ação não aceita este tipo de requisição.</p></header>
<?php if (!empty($detalhe)): ?><p class="nota-txt"><?= e($detalhe) ?></p><?php endif; ?>
<div class="botoes"><a class="cta cta-pri" href="index.php">Página inicial</a><a class="cta cta-sec" href="<?= e(url('painel')) ?>">Meu painel</a></div></section>
