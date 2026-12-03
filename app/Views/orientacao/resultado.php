<header class="cab-pag"><p class="sobre">Orientação personalizada</p><h1>Sua jornada começa aqui</h1>
<p class="lead">Selecionamos cursos do catálogo FPIM com base na afinidade entre suas respostas e as oito Escolas Superiores. Você pode escolher qualquer curso, mesmo que não apareça aqui.</p></header>
<div class="grade g2 portal-catalogo">
<?php foreach($lista as $i=>$item): ?><article class="card curso-card portal-reveal">
<p class="sobre">Sugestão <?= $i+1 ?> · <?= (int)$item['pontos'] ?> pontos de afinidade</p><h2><?=e($item['curso']['nome'])?></h2>
<p><?=e($item['curso']['descricao'])?></p><p class="nota-txt">Escola Superior: <?=e($item['escola'])?></p>
<div class="botoes"><a class="cta cta-pri" href="<?=e(url('registro',['curso_id'=>$item['curso']['id']]))?>">Quero este curso</a></div></article><?php endforeach ?>
</div>
<p class="nota-txt">Esta sugestão é ilustrativa: não prediz desempenho, não limita sua escolha e não substitui a avaliação oficial de ingresso.</p>
<div class="botoes"><a class="cta cta-sec" href="<?=e(url('orientacao'))?>">Refazer questionário</a><a class="cta cta-sec" href="<?=e(url('cursos'))?>">Ver todos os cursos</a></div>
