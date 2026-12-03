<?php
/**
 * FPIM | Portal de acesso duplo.
 * Dois formulários visuais, uma autenticação segura no AuthController.
 * A categoria escolhida serve para direcionar o acesso; as permissões
 * verdadeiras continuam sendo verificadas no servidor pelo perfil da conta.
 */
use App\Core\Csrf;
$tipoAtual = ($tipoAcesso ?? 'cadete') === 'institucional' ? 'institucional' : 'cadete';
?>
<section class="login-portal" aria-labelledby="login-titulo">
  <!-- Elementos cenográficos reutilizam EXATAMENTE os arquivos da homepage.
       Não foram recriadas nem substituídas as imagens da Terra e da estação. -->
  <div class="login-cosmos" aria-hidden="true">
    <?php $ceu = ['colunas' => 4, 'linhas' => 2]; require FPIM_APP . '/Views/partials/ceu_animado.php'; ?>
    <div class="cena login-terra"><canvas class="cena-canvas" data-janela="terra"></canvas></div>
    <div class="cena login-estacao"><canvas class="cena-canvas" data-janela="cidade"></canvas></div>
    <div class="login-marte"></div>
  </div>

  <div class="login-portal-inner">
    <button class="mov-btn login-mov-btn" type="button" id="loginMovBtn" data-fpim-movimento aria-pressed="false">Pausar animações</button>
    <div class="login-identidade" aria-label="FPIM — Faculdade de Pilotos Intergalácticos do Multiverso">
      <?php $em = ['fonte' => 'brasao', 'classe' => 'login-identidade-brasao', 'largura' => 118, 'altura' => 105, 'caixa' => true]; require FPIM_APP . '/Views/partials/emblema.php'; ?>
      <div><strong>FPIM</strong><span>FACULDADE DE PILOTOS<br>INTERGALÁCTICOS DO<br>MULTIVERSO</span></div>
    </div>
    <header class="login-introducao">
      <p class="login-sobretitulo">Campus Digital</p>
      <h1 id="login-titulo">Portal de Acesso</h1>
      <p>Escolha o tipo de acesso e entre no seu ambiente da FPIM.</p>
    </header>

    <div class="login-escolhas">
      <!-- Card estático; somente as faixas internas de tecido são animadas. -->
      <article class="login-card login-card-cadete" aria-labelledby="login-cadete-titulo">
        <div class="login-tecido" aria-hidden="true"><?php $tipo = 'cadete'; require __DIR__ . '/_bandeira.php'; ?></div>
        <div class="login-card-interior">
          <div class="login-cab-icone" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="m3 17 21-10 21 10-21 10L3 17Zm8 8v9c7 5 19 5 26 0v-9m8-8v17"/></svg></div>
          <h2 id="login-cadete-titulo">Acesso do Cadete</h2>
          <p class="login-card-sub">Cadetes e alunos da FPIM.</p>
          <form method="post" action="<?= e(url('login')) ?>" class="login-card-form" novalidate>
            <?= Csrf::campo() ?>
            <input type="hidden" name="tipo_acesso" value="cadete">
            <?php if (!empty($erro) && $tipoAtual === 'cadete'): ?>
              <div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div>
            <?php endif; ?>
            <label class="login-entrada"><span class="sr">Usuário ou e-mail do cadete</span>
              <svg class="login-campo-icone" aria-hidden="true" viewBox="0 0 24 24"><rect x="2" y="4.5" width="20" height="15" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
              <input name="login" type="text" placeholder="Usuário ou e-mail" autocomplete="username" maxlength="160" required value="<?= $tipoAtual === 'cadete' ? e($login ?? '') : '' ?>">
            </label>
            <label class="login-entrada"><span class="sr">Senha do cadete</span>
              <svg class="login-campo-icone" aria-hidden="true" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input name="senha" type="password" placeholder="Senha" autocomplete="current-password" maxlength="128" required>
              <button class="login-ver-senha" type="button" aria-label="Mostrar senha" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12c2.8-4 6.2-6 10-6s7.2 2 10 6c-2.8 4-6.2 6-10 6s-7.2-2-10-6z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </label>
            <button class="login-entrar" type="submit">Entrar como Cadete <span aria-hidden="true">›</span></button>
          </form>
          <div class="login-card-links">
            <details class="login-ajuda"><summary><svg class="login-link-ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4.2"/><path d="m11 12 8.5-8.5M16 7l2.5 2.5M14 9l2 2"/></svg>Esqueceu sua senha?</summary><p>Solicite a redefinição da senha à Secretaria Acadêmica da FPIM. Nunca compartilhe sua senha.</p></details>
            <span class="login-link-separador" aria-hidden="true"></span>
            <div class="login-link-com-ic"><svg class="login-link-ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="10" cy="8" r="3.8"/><path d="M3 20c.8-3.6 3.6-5.4 7-5.4 1.4 0 2.7.3 3.8.9M18 14v6M15 17h6"/></svg><span>Primeiro acesso?<a href="<?= e(url('registro')) ?>">Fazer pré-cadastro de cadete</a></span></div>
          </div>
        </div>
      </article>

      <article class="login-card login-card-institucional" aria-labelledby="login-inst-titulo">
        <div class="login-tecido" aria-hidden="true"><?php $tipo = 'institucional'; require __DIR__ . '/_bandeira.php'; ?></div>
        <div class="login-card-interior">
          <div class="login-cab-icone" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="13" r="7"/><circle cx="8.5" cy="20" r="5"/><circle cx="39.5" cy="20" r="5"/><path d="M11 43v-5c0-16 26-16 26 0v5M1 41v-5c0-7 8-10 13-7M47 41v-5c0-7-8-10-13-7"/></svg></div>
          <h2 id="login-inst-titulo">Acesso Institucional</h2>
          <p class="login-card-sub">Diretoria, Docentes e Funcionários.</p>
          <form method="post" action="<?= e(url('login')) ?>" class="login-card-form" novalidate>
            <?= Csrf::campo() ?>
            <input type="hidden" name="tipo_acesso" value="institucional">
            <?php if (!empty($erro) && $tipoAtual === 'institucional'): ?>
              <div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div>
            <?php endif; ?>
            <label class="login-entrada"><span class="sr">Usuário ou e-mail institucional</span>
              <svg class="login-campo-icone" aria-hidden="true" viewBox="0 0 24 24"><rect x="2" y="4.5" width="20" height="15" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
              <input name="login" type="text" placeholder="Usuário ou e-mail" autocomplete="username" maxlength="160" required value="<?= $tipoAtual === 'institucional' ? e($login ?? '') : '' ?>">
            </label>
            <label class="login-entrada"><span class="sr">Senha institucional</span>
              <svg class="login-campo-icone" aria-hidden="true" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input name="senha" type="password" placeholder="Senha" autocomplete="current-password" maxlength="128" required>
              <button class="login-ver-senha" type="button" aria-label="Mostrar senha" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12c2.8-4 6.2-6 10-6s7.2 2 10 6c-2.8 4-6.2 6-10 6s-7.2-2-10-6z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </label>
            <button class="login-entrar" type="submit">Entrar na Área Institucional <span aria-hidden="true">›</span></button>
          </form>
          <div class="login-card-links">
            <details class="login-ajuda"><summary><svg class="login-link-ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4.2"/><path d="m11 12 8.5-8.5M16 7l2.5 2.5M14 9l2 2"/></svg>Esqueceu sua senha?</summary><p>Peça a redefinição ao administrador responsável pela gestão de contas institucionais.</p></details>
            <span class="login-link-separador" aria-hidden="true"></span>
            <details class="login-ajuda login-ajuda-inst"><summary class="login-link-com-ic"><svg class="login-link-ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="10" cy="8" r="3.8"/><path d="M3 20c.8-3.6 3.6-5.4 7-5.4 1.4 0 2.7.3 3.8.9M18 14v6M15 17h6"/></svg><span>Primeiro acesso?<u>Solicitar credenciais institucionais</u></span></summary><p>Credenciais de professores, diretoria e funcionários são criadas pela administração da FPIM. Solicite-as à Secretaria.</p></details>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>
