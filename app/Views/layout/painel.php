<?php
use App\Core\Auth;
$__u = Auth::usuario();
$__rota = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
$__login = $__rota === 'login';
$__registro = $__rota === 'registro';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#060b22">
<meta name="robots" content="noindex">
<title><?= e($titulo ?? 'Campus Digital') ?> — FPIM</title>
<link rel="icon" type="image/png" href="assets/img/brasao.png">
<link rel="stylesheet" href="assets/css/fpim.css">
<link rel="stylesheet" href="assets/css/fpim-componentes.css">
<link rel="stylesheet" href="assets/css/fpim-emblema-geometria.css">
<link rel="stylesheet" href="assets/css/painel.css">
<link rel="stylesheet" href="assets/css/multiverso.css">
<?php if ($__login): ?><link rel="stylesheet" href="assets/css/login-portal.css"><?php endif; ?>
</head>
<body class="rota-campus pag-painel<?= $__login ? ' rota-login' : '' ?><?= $__registro ? ' rota-registro fpim-com-ceu' : '' ?>">
<?php if ($__registro) { $ceu = ['colunas' => 4, 'linhas' => 3]; require FPIM_APP . '/Views/partials/ceu_animado.php'; } ?>
<?php require __DIR__ . '/icones.php'; ?>
<a class="pular" href="#principal">Ir para o conteúdo</a>
<header class="topo" id="topo">
  <div class="topo-in">
    <a class="marca" href="index.php" aria-label="FPIM — Faculdade de Pilotos Intergalácticos do Multiverso, página inicial">
      <?php $em = ['fonte' => 'brasao', 'classe' => 'marca-brasao', 'largura' => 44, 'altura' => 44, 'caixa' => true]; require FPIM_APP . '/Views/partials/emblema.php'; ?>
      <span class="marca-txt" aria-hidden="true"><img class="marca-wordmark" src="assets/img/fpim-wordmark.png" alt=""><small>FACULDADE DE PILOTOS<br>INTERGALÁCTICOS DO MULTIVERSO</small></span>
    </a>
    <?php require __DIR__ . '/menu.php'; ?>
    <div class="ferramentas">
<?php require FPIM_APP . '/Views/partials/sessao_topo.php'; ?>
      <button class="menu-btn" type="button" id="menuBtn" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu"><svg class="ic"><use href="#i-menu"/></svg></button>
    </div>
  </div>
</header>
<main id="principal" tabindex="-1" class="interna painel-main">
<?php require FPIM_APP . '/Views/partials/nav_campus.php'; ?>
  <?php foreach (flashes() as $f): ?>
    <div class="alerta alerta-<?= e($f['tipo']) ?>" role="<?= $f['tipo'] === 'erro' ? 'alert' : 'status' ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $conteudo ?>
</main>
<footer class="rodape">
  <p><strong>FPIM</strong> · Campus Digital · projeto acadêmico fictício<?php if (!$__login): ?><button class="fpim-mov-rodape" type="button" data-fpim-movimento aria-pressed="false">Pausar animações</button><?php endif; ?></p>
</footer>
<script src="assets/js/painel.js"></script>
<?php if ($__login): ?>
<script src="assets/js/login-portal.js" defer></script>
<!-- Reutiliza o renderer e as texturas ORIGINAIS da homepage FPIM. -->
<script src="assets/js/cena-texturas.js"></script>
<script src="assets/js/cena-config.js"></script>
<script src="assets/js/login-cena-config.js"></script>
<script src="assets/js/cena.js"></script>
<?php endif; ?>
<script src="assets/js/multiverso.js" defer></script>
<script src="assets/js/fpim-movimento.js" defer></script>
</body>
</html>
