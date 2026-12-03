<header class="cab-pag"><p class="sobre">Meu painel · Meu universo acadêmico · acesso individual</p><h1>Boas-vindas, <?=e(explode(' ',$u['nome_completo'])[0])?>.</h1>
<p class="lead">Seu histórico real, calendário acadêmico e oportunidades de participação na FPIM.</p></header>
<div class="stats">
<div><strong><?= $resumo['media']===null?'—':e(number_format((float)$resumo['media'],2,',','.')) ?></strong><span>Média registrada</span></div>
<div><strong><?= (int)($resumo['faltas']??0) ?></strong><span>Total de faltas</span></div>
<div><strong><?= ($resumo['aulas']??0)>0 ? e(number_format(max(0,100*(1-(int)$resumo['faltas']/(int)$resumo['aulas'])),1,',','.')).'%' : '—' ?></strong><span>Frequência</span></div>
<div><strong><?= $ranking['posicao']!==null ? '#'.(int)$ranking['posicao'] : '—' ?></strong><span>Minha posição por média</span></div>
</div>
<div class="grade g2">
<section class="card"><h2>Meu cadastro e curso</h2><dl class="linhas">
<div><dt>Matrícula</dt><dd><?=e($u['matricula']??'—')?></dd></div>
<div><dt>Escola Superior</dt><dd><?=e($u['escola_nome']??'Não definida')?></dd></div>
<div><dt>Curso de interesse</dt><dd><?=e($preferencia['nome']??'Não informado')?></dd></div>
<div><dt>Situação</dt><dd><?=e($u['situacao'])?></dd></div>
</dl><a class="cta cta-sec" href="<?=e(url('perfil'))?>">Meus dados</a></section>
<section class="card"><h2>Minhas disciplinas, notas e presença</h2>
<?php if(!$disciplinas):?><p class="nota-txt">Nenhuma matrícula em disciplina registrada pela secretaria até o momento.</p><?php endif ?>
<?php foreach($disciplinas as $item):?><div class="linha-academica"><strong><?=e($item['disciplina'])?></strong><small><?=e($item['periodo_letivo'])?> · Docente: <?=e($item['docente']??'A definir')?></small>
<span>Nota: <?= $item['nota']===null?'Aguardando':e(number_format((float)$item['nota'],2,',','.')) ?> · Faltas: <?= (int)$item['faltas'] ?> / <?= (int)$item['aulas_dadas'] ?> aulas</span></div><?php endforeach ?>
<p class="nota-txt">Critérios institucionais: média mínima 8,0 e frequência mínima 85%. O ranking considera apenas cadetes com notas registradas e não divulga notas de outros participantes.</p></section>
<section class="card"><h2>Próximas aulas, provas e eventos</h2>
<?php if(!$agenda):?><p class="nota-txt">Nenhuma atividade futura publicada pela secretaria.</p><?php endif ?>
<?php foreach($agenda as $ev):?><div class="linha-academica"><span class="tag"><?=e($ev['tipo'])?></span><strong><?=e($ev['titulo'])?></strong><small><?=e(date('d/m/Y H:i',strtotime($ev['inicio'])))?></small></div><?php endforeach ?>
<a class="cta cta-sec" href="<?=e(url('agenda'))?>">Calendário completo</a></section>
<section class="card"><h2>Projetos abertos para inscrição</h2>
<?php if(!$projetos):?><p class="nota-txt">Não há inscrições abertas neste momento.</p><?php endif ?>
<?php foreach($projetos as $p):?><div class="linha-academica"><strong><?=e($p['titulo'])?></strong><small>Inscrições até <?=e(date('d/m/Y',strtotime($p['inscricoes_ate'])))?></small></div><?php endforeach ?>
<a class="cta cta-sec" href="<?=e(url('projetos'))?>">Ver projetos e participar</a></section>
</div>
