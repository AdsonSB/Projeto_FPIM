<?php use App\Core\Csrf; ?>
<header class="cab-pag"><p class="sobre">Secretaria / Diretoria</p><h1><?=e($titulo)?></h1><p class="lead">Gerenciamento independente dos cursos, preservando seus vínculos acadêmicos.</p></header>
<form class="card" method="post" action="<?=e(url('cursos.salvar'))?>" novalidate>
<?=Csrf::campo()?><input type="hidden" name="id" value="<?= (int)($d['id']??0) ?>">
<?php if($erros):?><div class="alerta alerta-erro" role="alert">Confira os campos abaixo.</div><?php endif ?>
<div class="form-grade">
<label class="campo"><span>Código *</span><input name="codigo" maxlength="24" required value="<?=e($d['codigo']??'')?>"><?php if(isset($erros['codigo'])):?><span class="erro-campo"><?=e($erros['codigo'])?></span><?php endif ?></label>
<label class="campo"><span>Escola Superior *</span><select name="escola_id" required><option value="">Selecione</option><?php foreach($escolas as $es):?><option value="<?= (int)$es['id'] ?>" <?= (int)($d['escola_id']??0)===(int)$es['id']?'selected':'' ?>><?=e($es['nome'])?></option><?php endforeach ?></select><?php if(isset($erros['escola_id'])):?><span class="erro-campo"><?=e($erros['escola_id'])?></span><?php endif ?></label>
<label class="campo span2"><span>Nome do curso *</span><input name="nome" required maxlength="120" value="<?=e($d['nome']??'')?>"><?php if(isset($erros['nome'])):?><span class="erro-campo"><?=e($erros['nome'])?></span><?php endif ?></label>
<label class="campo span2"><span>Descrição *</span><textarea name="descricao" rows="4" required maxlength="3000"><?=e($d['descricao']??'')?></textarea><?php if(isset($erros['descricao'])):?><span class="erro-campo"><?=e($erros['descricao'])?></span><?php endif ?></label>
<label class="campo"><span>Semestres *</span><input name="semestres" type="number" min="1" max="12" required value="<?= (int)($d['semestres']??6) ?>"><?php if(isset($erros['semestres'])):?><span class="erro-campo"><?=e($erros['semestres'])?></span><?php endif ?></label>
<label class="campo"><span>Disponibilidade</span><select name="ativo"><option value="1" <?= !empty($d['ativo'])?'selected':'' ?>>Ativo</option><option value="0" <?= empty($d['ativo'])?'selected':'' ?>>Inativo</option></select></label>
</div><div class="botoes"><button class="cta cta-pri" type="submit">Salvar</button><a class="cta cta-sec" href="<?=e(url('cursos'))?>">Cancelar</a></div></form>
