<?php use App\Core\Csrf; ?>
<header class="cab-pag linha-entre"><div><p class="sobre">Experiências e pesquisa multiversal</p><h1>Projetos e inscrições</h1>
<p class="lead">Participe de missões de pesquisa, engenharia e colaboração entre as oito Escolas Superiores.</p></div>
<?php if($gestor):?><a class="cta cta-pri" href="<?=e(url('projetos.form'))?>">+ Novo projeto</a><?php endif ?></header>
<div class="grade g2 portal-catalogo"><?php foreach($itens as $p):?><article class="card portal-reveal">
<span class="tag <?= !empty($p['ativo'])?'verde':'' ?>"><?=!empty($p['ativo'])?'Inscrições':'Inativo'?></span>
<h2><?=e($p['titulo'])?></h2><p><?=e($p['descricao'])?></p>
<p class="nota-txt">Até <?=e(date('d/m/Y',strtotime($p['inscricoes_ate'])))?> · <?= (int)$p['inscritos'] ?> / <?= (int)$p['vagas'] ?> inscritos</p>
<div class="botoes"><?php if($cadete):?>
<?php if(in_array((int)$p['id'],$inscritos,true)):?><span class="tag verde">Você está inscrito</span>
<?php elseif((int)$p['inscritos']<(int)$p['vagas']):?><form method="post" action="<?=e(url('projetos.inscrever'))?>"><?=Csrf::campo()?><input name="id" type="hidden" value="<?= (int)$p['id'] ?>"><button class="cta cta-pri" type="submit">Inscrever-me</button></form>
<?php else: ?><span class="tag">Vagas encerradas</span><?php endif ?>
<?php elseif($gestor):?><a class="cta cta-sec" href="<?=e(url('projetos.form',['id'=>$p['id']]))?>">Editar</a>
<form method="post" action="<?=e(url('projetos.excluir'))?>" class="confirmar-exclusao" data-confirmacao="EXCLUIR"><?=Csrf::campo()?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input name="confirmacao" type="hidden"><button type="submit" class="cta cta-sec">Excluir</button></form><?php endif ?></div></article><?php endforeach ?></div>
<?php if(!$itens):?><div class="vazio">Nenhum projeto disponível no momento.</div><?php endif ?>
