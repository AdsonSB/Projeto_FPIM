<?php use App\Core\Csrf; ?>
<section class="portal-quiz">
<header class="cab-pag"><p class="sobre">Orientação acadêmica · FPIM</p><h1>Qual é a sua rota pelo multiverso?</h1>
<p class="lead">Responda seis perguntas e descubra até três cursos relacionados aos seus interesses. É uma orientação exploratória, não uma avaliação psicológica ou prova de ingresso.</p></header>
<form method="post" action="<?=e(url('orientacao.resultado'))?>" class="quiz-form">
<?=Csrf::campo()?>
<?php foreach($erros as $erro):?><p class="alerta alerta-erro" role="alert"><?=e($erro)?></p><?php endforeach ?>
<?php foreach($questoes as $i=>$questao): ?>
<fieldset class="card quiz-etapa portal-reveal"><legend><span class="quiz-numeral"><?= $i+1 ?>/6</span> <?=e($questao['titulo'])?></legend>
<div class="quiz-opcoes"><?php foreach($questao['opcoes'] as $letra=>$opcao): ?>
<label class="quiz-opcao"><input type="radio" name="q<?= $i+1 ?>" value="<?=e($letra)?>" required><span><?=e($opcao[0])?></span></label>
<?php endforeach ?></div></fieldset>
<?php endforeach ?>
<div class="botoes"><button class="cta cta-pri" type="submit">Revelar meus cursos sugeridos</button><a class="cta cta-sec" href="<?=e(url('registro'))?>">Prefiro escolher diretamente</a></div>
</form></section>
