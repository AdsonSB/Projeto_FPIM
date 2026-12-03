<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Coordenação de projetos</p><h1><?=e($titulo)?></h1></header>
<form class="card" method="post" action="<?=e(url('projetos.salvar'))?>" novalidate>
<?=Csrf::campo()?><input type="hidden" name="id" value="<?= (int)($d['id']??0) ?>">
<div class="form-grade"><label class="campo span2"><span>Título *</span><input required maxlength="150" name="titulo" value="<?=e($d['titulo']??'')?>"><?php if(isset($erros['titulo'])):?><span class="erro-campo"><?=e($erros['titulo'])?></span><?php endif ?></label>
<label class="campo span2"><span>Descrição *</span><textarea name="descricao" rows="4" required maxlength="3000"><?=e($d['descricao']??'')?></textarea><?php if(isset($erros['descricao'])):?><span class="erro-campo"><?=e($erros['descricao'])?></span><?php endif ?></label>
<label class="campo"><span>Vagas</span><input name="vagas" type="number" min="1" max="500" required value="<?= (int)($d['vagas']??10) ?>"><?php if(isset($erros['vagas'])):?><span class="erro-campo"><?=e($erros['vagas'])?></span><?php endif ?></label>
<label class="campo"><span>Inscrições até</span><input name="inscricoes_ate" type="date" required value="<?=e($d['inscricoes_ate']??'')?>"><?php if(isset($erros['inscricoes_ate'])):?><span class="erro-campo"><?=e($erros['inscricoes_ate'])?></span><?php endif ?></label>
<label class="campo"><span>Situação</span><select name="ativo"><option value="1" <?=!empty($d['ativo'])?'selected':''?>>Ativo</option><option value="0" <?=empty($d['ativo'])?'selected':''?>>Inativo</option></select></label></div>
<div class="botoes"><button class="cta cta-pri" type="submit">Salvar projeto</button><a class="cta cta-sec" href="<?=e(url('projetos'))?>">Cancelar</a></div></form>
