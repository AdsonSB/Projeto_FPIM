<section class="auth"><header class="cab-pag"><p class="sobre">Erro 419</p><h1>Sessão expirada</h1><p class="lead">O formulário expirou por segurança. Volte, recarregue a página e tente novamente.</p></header>
<?php if (!empty($detalhe)): ?><p class="nota-txt"><?= e($detalhe) ?></p><?php endif; ?>
<div class="botoes"><a class="cta cta-pri" href="index.php">Página inicial</a><a class="cta cta-sec" href="<?= e(url('painel')) ?>">Meu painel</a></div></section>
