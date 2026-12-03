<?php
/**
 * Céu do login e do pré-cadastro: estrelas que CINTILAM nas posições das estrelas reais de
 * estrelas.png e o cometa (interpretação artística do Halley) que cruza da direita para a esquerda.
 *
 * As coordenadas abaixo são as das estrelas mais brilhantes do ladrilho de 600×600 px de
 * estrelas.png (medidas nos pixels do arquivo). Como o fundo repete esse ladrilho a partir do
 * canto do contêiner, cada brilho cai exatamente sobre uma estrela existente: nada se desloca,
 * só a luminosidade varia. Camada decorativa: aria-hidden, sem eventos de ponteiro.
 *
 * Parâmetro $ceu: ['colunas' => int, 'linhas' => int] ladrilhos cobertos (padrão 4 × 3).
 */
$__estrelas = [[468, 326], [250, 501], [515, 278], [418, 120], [561, 434], [162, 59],
               [309, 543], [227, 157], [94, 576], [352, 476], [500, 64], [5, 288]];
$__dur = [3.6, 4.4, 5.2, 6.1, 6.8, 4.9];
$__cols = (int)($ceu['colunas'] ?? 4); $__lins = (int)($ceu['linhas'] ?? 3);
?><div class="fpim-ceu" aria-hidden="true">
<?php for ($__ty = 0; $__ty < $__lins; $__ty++): for ($__tx = 0; $__tx < $__cols; $__tx++): foreach ($__estrelas as $__k => [$__x, $__y]):
    if (($__k + $__tx + $__ty) % 2) continue;   // metade por ladrilho, alternando: o padrão não se repete igual
    $__i = intdiv($__k, 2) + 5 * $__tx + 3 * $__ty;   // intdiv: o filtro de paridade acima não pode amarrar a duração ?>
  <span class="fpim-cintila" style="left:<?= $__tx * 600 + $__x ?>px;top:<?= $__ty * 600 + $__y ?>px;animation-duration:<?= $__dur[$__i % 6] ?>s;animation-delay:-<?= round(($__i * 1.37) % 6.5, 2) ?>s"></span>
<?php endforeach; endfor; endfor; ?>
  <div class="fpim-cometa-trilho"><div class="fpim-cometa"><span class="fpim-cometa-cauda"></span><span class="fpim-cometa-nucleo"></span></div></div>
</div>
