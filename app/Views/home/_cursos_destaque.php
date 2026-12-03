<?php /* Inserido pelo HomeController abaixo dos painéis aprovados. Dados reais do PostgreSQL (cursos ativos). */ ?>
  <section class="cursos-destaque" aria-labelledby="cdTit">
    <div class="cd-cab">
      <h2 class="painel-tit" id="cdTit"><svg class="ic"><use href="#i-cap"/></svg>Cursos em destaque</h2>
      <p>Um curso de cada Escola Superior · <?= (int)$totalCursos ?> cursos ativos no catálogo</p>
      <a class="link-sutil" href="index.php?r=cursos">Ver catálogo completo<svg class="ic"><use href="#i-next"/></svg></a>
    </div>
    <div class="cd-grade">
      <?php foreach ($cursos as $c): ?>
      <a class="cd-card" href="index.php?r=cursos.ver&amp;id=<?= (int)$c['id'] ?>">
        <span class="cd-escola"><?= e($c['escola_nome']) ?></span>
        <strong><?= e($c['nome']) ?></strong>
        <small><?= e($c['codigo']) ?> · <?= (int)$c['semestres'] ?> semestres</small>
      </a>
      <?php endforeach ?>
    </div>
    <div class="cd-acoes"><a class="cta cta-pri" href="index.php?r=orientacao">Descubra sua jornada (6 perguntas)<svg class="ic"><use href="#i-next"/></svg></a><a class="cta cta-sec" href="index.php?r=institucional">Página institucional<svg class="ic"><use href="#i-next"/></svg></a></div>
  </section>
