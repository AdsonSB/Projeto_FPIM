<?php
/**
 * Componente único da marca (BrandEmblem): o brasão ORIGINAL com animação interna.
 *
 * Parâmetro $em: ['fonte' => 'brasao'|'lockup'|'hero', 'classe' => classes de tamanho já existentes,
 *                 'largura' => int, 'altura' => int, 'alt' => texto alternativo,
 *                 'caixa' => true quando o CSS fixa largura E altura (navbar, login)]
 *
 * Parado (pausa, "reduzir movimento" do sistema ou CSS indisponível) mostra-se o PNG original,
 * pixel a pixel. Fonte 'hero': o original é a própria placa do hero (canvas WebGL), então o
 * componente é só a sobreposição alinhada, que some quando o movimento para. Em movimento, aparecem as camadas derivadas dos mesmos pixels
 * (ferramentas/emblema/derivar_camadas.py): ramos com leve ondulação, brilho que percorre a
 * órbita do anel azul e pulso de luz na estrela. O desenho nunca é refeito.
 */
$__f = in_array($em['fonte'] ?? '', ['lockup', 'hero'], true) ? $em['fonte'] : 'brasao';
$__w = (int)($em['largura'] ?? ($__f === 'lockup' ? 450 : 223));
$__h = (int)($em['altura'] ?? 198);
?><span class="fpim-emblema fpim-emblema--<?= $__f ?><?= !empty($em['caixa']) ? ' fpim-emblema--caixa' : '' ?><?= !empty($em['classe']) ? ' ' . e($em['classe']) : '' ?>"<?= $__f === 'hero' ? ' aria-hidden="true"' : '' ?>><?php if ($__f !== 'hero'): ?><img class="fpim-em-original" src="assets/img/<?= $__f ?>.png" alt="<?= e($em['alt'] ?? '') ?>" width="<?= $__w ?>" height="<?= $__h ?>"><?php endif; ?><span class="fpim-em-anim" aria-hidden="true"><img class="fpim-em-camada" src="assets/anim/<?= $__f ?>-base.png" alt=""><img class="fpim-em-camada fpim-em-folhas fpim-em-folhas-esq" src="assets/anim/<?= $__f ?>-folhas-esq.png" alt=""><img class="fpim-em-camada fpim-em-folhas fpim-em-folhas-dir" src="assets/anim/<?= $__f ?>-folhas-dir.png" alt=""><span class="fpim-em-luz fpim-em-anel"><span class="fpim-em-orbita"><span class="fpim-em-giro"></span></span></span><span class="fpim-em-luz fpim-em-estrela"></span><span class="fpim-em-halo"></span></span></span><?php
