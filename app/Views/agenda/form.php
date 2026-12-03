<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Secretaria acadêmica</p><h1><?=e($titulo)?></h1></header>
<form class="card" method="post" action="<?=e(url('agenda.salvar'))?>" novalidate>
<?=Csrf::campo()?><input type="hidden" name="id" value="<?= (int)($d['id']??0) ?>">
<div class="form-grade"><label class="campo span2"><span>Título</span><input name="titulo" required maxlength="150" value="<?=e($d['titulo']??'')?>"><?php if(isset($erros['titulo'])):?><span class="erro-campo"><?=e($erros['titulo'])?></span><?php endif ?></label>
<label class="campo"><span>Tipo</span><select name="tipo"><?php foreach(['aula','prova','evento','prazo'] as $t):?><option value="<?=e($t)?>" <?=($d['tipo']??'')===$t?'selected':''?>><?=e(ucfirst($t))?></option><?php endforeach ?></select></label>
<label class="campo span2"><span>Descrição</span><textarea name="descricao" rows="3"><?=e($d['descricao']??'')?></textarea></label>
<label class="campo"><span>Data e hora início *</span><input name="inicio" type="datetime-local" required value="<?=e(isset($d['inicio'])?str_replace(' ','T',substr($d['inicio'],0,16)):'')?>"><?php if(isset($erros['inicio'])):?><span class="erro-campo"><?=e($erros['inicio'])?></span><?php endif ?></label>
<label class="campo"><span>Término (opcional)</span><input name="fim" type="datetime-local" value="<?=e(!empty($d['fim'])?str_replace(' ','T',substr($d['fim'],0,16)):'')?>"><?php if(isset($erros['fim'])):?><span class="erro-campo"><?=e($erros['fim'])?></span><?php endif ?></label></div>
<div class="botoes"><button type="submit" class="cta cta-pri">Publicar</button><a class="cta cta-sec" href="<?=e(url('agenda'))?>">Cancelar</a></div></form>
