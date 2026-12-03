<?php
/**
 * Tecido/bandeira do fundo de um card de login ($tipo = 'cadete' | 'institucional').
 * Somente esta camada se move: as dobras ondulam via SMIL (<animate>) DENTRO do SVG,
 * que fica atrás do formulário com pointer-events:none e overflow:hidden do card.
 * O card, campos, textos e botões não têm nenhuma animação.
 * Pausado por login-portal.js quando há "reduzir movimento" ou pausa do usuário.
 */
$cad = $tipo === 'cadete';
$id = $cad ? 'bc' : 'bi';
// Variações das dobras (valores A;B;A ⇒ loop sem salto). Coordenadas do viewBox 600×460.
$borda = $cad
    ? ['M-30,58 C90,20 190,92 300,48 S470,26 560,70 L560,520 L-30,520 Z', 'M-30,70 C95,40 185,70 300,62 S470,44 560,58 L560,520 L-30,520 Z']
    : ['M40,70 C130,30 250,96 360,52 S520,30 640,74 L640,520 L40,520 Z', 'M40,58 C140,44 250,72 360,64 S520,46 640,60 L640,520 L40,520 Z'];
$dobras = $cad ? [
    ['M-30,150 C80,110 160,210 260,170 S420,120 560,190', 'M-30,170 C90,140 170,190 260,190 S420,150 560,170', 11],
    ['M-30,300 C70,250 170,350 280,300 S440,250 560,320', 'M-30,320 C80,290 170,330 280,320 S440,280 560,300', 13],
    ['M-30,420 C90,380 190,460 300,410 S460,380 560,440', 'M-30,400 C100,410 190,430 300,430 S460,400 560,420', 9],
] : [
    ['M40,160 C140,120 260,210 370,165 S540,120 640,180', 'M40,175 C150,150 260,190 370,185 S540,150 640,165', 12],
    ['M40,300 C150,260 260,350 380,300 S540,260 640,320', 'M40,318 C160,290 260,330 380,320 S540,285 640,300', 10],
    ['M40,420 C150,385 270,455 380,415 S540,385 640,440', 'M40,405 C160,410 270,440 380,432 S540,405 640,420', 14],
];
$fitas = $cad ? [] : [
    ['M300,20 C380,60 470,10 560,40 S640,90 680,60', 'M300,34 C390,48 470,30 560,52 S640,70 680,74'],
    ['M260,380 C360,330 470,400 560,350 S650,360 690,330', 'M260,392 C370,350 470,380 560,366 S650,346 690,344'],
];
?>
<svg class="bandeira" data-fpim-smil viewBox="0 0 600 460" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="<?= $id ?>-pano" x1="0" y1="0" x2="1" y2="1">
      <?php if ($cad): ?><stop offset="0" stop-color="#2a8bff" stop-opacity=".92"/><stop offset=".5" stop-color="#3a4ae0" stop-opacity=".72"/><stop offset="1" stop-color="#7a2be6" stop-opacity=".5"/>
      <?php else: ?><stop offset="0" stop-color="#6c2fd8" stop-opacity=".4"/><stop offset=".55" stop-color="#5a2ac8" stop-opacity=".72"/><stop offset="1" stop-color="#2a1572" stop-opacity=".85"/><?php endif ?>
    </linearGradient>
    <linearGradient id="<?= $id ?>-luz" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="<?= $cad ? '#9fe6ff' : '#d9b8ff' ?>" stop-opacity="0"/><stop offset=".5" stop-color="<?= $cad ? '#9fe6ff' : '#d9b8ff' ?>" stop-opacity=".62"/><stop offset="1" stop-color="<?= $cad ? '#9fe6ff' : '#d9b8ff' ?>" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="<?= $id ?>-ouro" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#f7d27a" stop-opacity="0"/><stop offset=".4" stop-color="#f3c45e"/><stop offset="1" stop-color="#b5832c"/></linearGradient>
    <filter id="<?= $id ?>-suave" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="6"/></filter>
  </defs>
  <path fill="url(#<?= $id ?>-pano)" d="<?= $borda[0] ?>"><animate attributeName="d" dur="12s" repeatCount="indefinite" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1" values="<?= $borda[0] ?>;<?= $borda[1] ?>;<?= $borda[0] ?>"/></path>
  <?php foreach ($dobras as [$a, $b, $dur]): ?>
  <path fill="none" stroke="url(#<?= $id ?>-luz)" stroke-width="46" stroke-linecap="round" filter="url(#<?= $id ?>-suave)" d="<?= $a ?>"><animate attributeName="d" dur="<?= $dur ?>s" repeatCount="indefinite" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1" values="<?= $a ?>;<?= $b ?>;<?= $a ?>"/></path>
  <?php endforeach ?>
  <?php foreach ($dobras as [$a, $b, $dur]): ?>
  <path fill="none" stroke="#0a0f3a" stroke-opacity=".45" stroke-width="30" filter="url(#<?= $id ?>-suave)" transform="translate(0 58)" d="<?= $a ?>"><animate attributeName="d" dur="<?= $dur ?>s" repeatCount="indefinite" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1" values="<?= $a ?>;<?= $b ?>;<?= $a ?>"/></path>
  <?php endforeach ?>
  <?php foreach ($fitas as $i => [$a, $b]): ?>
  <path fill="none" stroke="url(#<?= $id ?>-ouro)" stroke-width="<?= $i ? 16 : 22 ?>" stroke-linecap="round" opacity=".8" d="<?= $a ?>"><animate attributeName="d" dur="<?= 10 + 3 * $i ?>s" repeatCount="indefinite" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1" values="<?= $a ?>;<?= $b ?>;<?= $a ?>"/></path>
  <?php endforeach ?>
  <g class="bandeira-brasao">
    <image href="assets/img/brasao.png" x="<?= $cad ? 18 : 430 ?>" y="120" width="160" height="142" preserveAspectRatio="xMidYMid meet"/>
  </g>
</svg>
