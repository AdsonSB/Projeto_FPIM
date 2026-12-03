<header class="cab-pag">
  <p class="sobre">Instituição pública · Sede orbital entre a Terra e Marte</p>
  <h1>Conheça a Faculdade de Pilotos Intergalácticos do Multiverso</h1>
  <p class="lead">Uma universidade fictícia que reúne ciência, engenharia, exploração e cooperação entre civilizações.</p>
</header>
<div class="grade g2 portal-catalogo">
  <article class="card portal-reveal"><h2>Nossa história</h2>
    <p>A FPIM nasceu da necessidade de criar uma formação compartilhada para tripulações vindas de diferentes realidades e civilizações. Sua sede orbital conecta pesquisa, treinamento e vida universitária em um único campus.</p></article>
  <article class="card portal-reveal"><h2>Missão</h2>
    <p>Formar profissionais capazes de navegar, pesquisar e cooperar no multiverso com responsabilidade, excelência acadêmica e segurança operacional.</p></article>
  <article class="card portal-reveal"><h2>Visão</h2>
    <p>Ser referência em formação interdisciplinar de pilotos e especialistas em exploração multiversal, aliando ciência à diversidade cultural.</p></article>
  <article class="card portal-reveal"><h2>Valores</h2>
    <p>Ética, segurança de voo, cooperação entre espécies, compromisso científico, sustentabilidade, respeito às diferenças e aprendizagem contínua.</p></article>
  <article class="card portal-reveal"><h2>Estrutura universitária</h2>
    <p>Megaestação com hangares, centros de simulação e pesquisa, laboratórios e uma cidade residencial multiespécies; unidades externas para missões especializadas.</p></article>
  <article class="card portal-reveal"><h2>Ingresso e formação</h2>
    <p>Ingresso por avaliação: aproveitamento mínimo de 80%. A formação combina disciplinas fundamentais e especializações, com nota mínima 8,0 e presença mínima 85%.</p></article>
</div>
<section class="card">
  <h2>As oito Escolas Superiores</h2>
  <div class="grade g2 portal-catalogo">
    <?php foreach ($escolas as $e): ?>
      <div class="card portal-reveal"><h3><?=e($e['nome'])?></h3><p class="sobre"><?=e($e['grupo'])?></p>
        <?php if (!empty($cursosPorEscola[(int)$e['id']])): ?><ul class="inst-cursos"><?php foreach ($cursosPorEscola[(int)$e['id']] as $c): ?><li><a href="<?=e(url('cursos.ver',['id'=>$c['id']]))?>"><?=e($c['nome'])?></a> <small><?=e($c['codigo'])?> · <?= (int)$c['semestres'] ?> sem.</small></li><?php endforeach ?></ul>
        <?php else: ?><p class="nota-txt">Cursos em planejamento.</p><?php endif ?></div>
    <?php endforeach ?>
  </div>
  <div class="botoes"><a class="cta cta-pri" href="<?=e(url('cursos'))?>">Explorar o catálogo de cursos</a>
    <a class="cta cta-sec" href="<?=e(url('orientacao'))?>">Qual formação combina comigo?</a></div>
</section>
<?php if ($docentes): ?><section class="card secao">
  <h2>Corpo docente <span class="tag ouro">personagens fictícios</span></h2>
  <p class="nota-txt">Docentes da base de demonstração do Campus Digital. Nomes e cargos são inventados para o universo FPIM.</p>
  <ul class="grade g4 lista-cards"><?php foreach ($docentes as $d): $v = $vinculos[(int)$d['id']] ?? null; ?>
    <li class="card"><h3><?=e($d['nome_completo'])?></h3><p><?=e($v['cargo'] ?? 'Docente')?></p><p class="nota-txt"><?=e($v['setor'] ?? '')?></p></li>
  <?php endforeach ?></ul>
</section><?php endif ?>
<section class="card secao"><h2>Curiosidades da sede orbital</h2>
  <ul class="inst-curiosidades">
    <li>A megaestação fica na região entre as órbitas da Terra e de Marte; seus módulos podem ser reorganizados conforme as missões.</li>
    <li>O ciclo fundamental reúne cadetes de todas as oito Escolas antes das especializações.</li>
    <li>O Programa de Excelência e Comando de Frotas é voluntário: o título de Capitão de Frota é acadêmico e não se confunde com o “Capitão da Simulação”, título esportivo da Arena.</li>
    <li>A energia híbrida multiversal da estação é ambientação ficcional, não uma teoria científica.</li>
  </ul>
</section>
<p class="nota-txt">O universo da FPIM é fictício e foi desenvolvido para o projeto acadêmico My Crazy University.</p>
