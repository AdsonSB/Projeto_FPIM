<?php use App\Core\Csrf; ?>
<header class="cab-pag linha-entre"><div><p class="sobre">Agenda acadêmica multiversal</p><h1>Calendário da FPIM</h1><p class="lead">Aulas, provas, eventos e prazos publicados pela secretaria.</p></div>
<?php if($gestor):?><a class="cta cta-pri" href="<?=e(url('agenda.form'))?>">+ Publicar evento</a><?php endif ?></header>
<div class="grade g2 portal-catalogo"><?php foreach($eventos as $ev):?><article class="card portal-reveal">
<span class="tag"><?=e(ucfirst($ev['tipo']))?></span><h2><?=e($ev['titulo'])?></h2>
<p><?=e($ev['descricao']??'')?></p><p class="sobre"><?=e(date('d/m/Y, H:i',strtotime($ev['inicio'])))?></p>
<?php if($gestor):?><div class="botoes"><a class="cta cta-sec" href="<?=e(url('agenda.form',['id'=>$ev['id']]))?>">Editar</a>
<form method="post" action="<?=e(url('agenda.excluir'))?>" class="confirmar-exclusao" data-confirmacao="EXCLUIR"><?=Csrf::campo()?><input type="hidden" name="id" value="<?= (int)$ev['id'] ?>"><input name="confirmacao" type="hidden"><button class="cta cta-sec" type="submit">Excluir</button></form></div><?php endif ?></article><?php endforeach ?></div>
<?php if(!$eventos):?><div class="vazio">Nenhum evento futuro foi registrado.</div><?php endif ?>
