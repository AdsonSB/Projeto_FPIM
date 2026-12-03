<header class="cab-pag"><p class="sobre">Meu painel · Quadro funcional · FPIM</p><h1>Portal do funcionário</h1>
<p class="lead">Informações do seu vínculo e calendário institucional. Funções administrativas e acadêmicas dependem de autorização específica.</p></header>
<div class="grade g2 portal-catalogo"><section class="card"><h2>Meu vínculo</h2>
<p><strong>Nome:</strong> <?=e($u['nome_completo'])?></p>
<p><strong>Cargo:</strong> <?=e($vinculo['cargo']??'Não informado')?></p>
<p><strong>Setor:</strong> <?=e($vinculo['setor']??'Não informado')?></p>
<p><strong>Categoria:</strong> <?=e($vinculo['categoria']??'Não informada')?></p>
<a class="cta cta-sec" href="<?=e(url('perfil'))?>">Meus dados pessoais</a></section>
<section class="card"><h2>Próximas atividades</h2>
<?php if (!$agenda): ?><p>Sem eventos institucionais cadastrados.</p><?php endif; ?>
<?php foreach ($agenda as $evento): ?><p><strong><?=e($evento['titulo'])?></strong> · <?=e($evento['inicio'])?></p><?php endforeach ?>
<a class="cta cta-sec" href="<?=e(url('agenda'))?>">Ver calendário</a></section></div>
<p class="nota-txt">Acesso restrito: esta conta não pode cadastrar alunos, lançar notas, aprovar pré-cadastros ou administrar usuários.</p>
