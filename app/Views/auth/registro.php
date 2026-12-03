<?php use App\Core\Csrf; ?>
<section class="auth auth-larga">
  <header class="cab-pag"><p class="sobre">Ingresso</p><h1>Pré-cadastro de cadete</h1>
    <p class="lead">O pré-cadastro fica <strong>pendente</strong> até a administração acadêmica confirmar o ingresso (aprovação na avaliação com no mínimo 80%). Depois da ativação, você entra com o usuário e a senha escolhidos.</p></header>
  <form class="card" method="post" action="<?= e(url('registro')) ?>" novalidate>
    <?= Csrf::campo() ?>
    <?php if (!empty($erros)): ?><div class="alerta alerta-erro" role="alert">Revise os campos destacados.</div><?php endif; ?>
    <div class="card portal-escolha-curso">
      <p class="sobre">Etapa 1 · descubra o que quer estudar</p>
      <h2>Escolha sua jornada acadêmica</h2>
      <p>Você pode selecionar diretamente um curso ou fazer nosso questionário de orientação com seis perguntas.</p>
      <a class="cta cta-sec" href="<?=e(url('orientacao'))?>">Fazer teste de afinidade — 6 questões</a>
      <label class="campo"><span>Curso que desejo cursar *</span>
        <select name="curso_id" id="cursoPreferido" required>
          <option value="">Selecione um curso do catálogo</option>
          <?php foreach($cursos as $c): ?>
            <option value="<?= (int)$c['id'] ?>" data-escola="<?= (int)$c['escola_id'] ?>" <?= (int)($cursoEscolhido??0)===(int)$c['id']?'selected':'' ?>><?=e($c['nome'])?> — <?=e($c['escola_nome'])?></option>
          <?php endforeach ?>
        </select>
        <?php if (isset($erros['curso_id'])): ?><span class="erro-campo" role="alert"><?=e($erros['curso_id'])?></span><?php endif ?>
      </label>
    </div>
    <div class="sobre">Etapa 2 · seus dados para pré-cadastro</div>
    <?php $admin = false; $novo = true; $ocultarEscola=true; require __DIR__ . '/_campos_conta.php'; ?>
    <div class="botoes"><button class="cta cta-pri" type="submit">Enviar pré-cadastro</button><a class="cta cta-sec" href="<?= e(url('login')) ?>">Já tenho conta</a></div>
  </form>
</section>
