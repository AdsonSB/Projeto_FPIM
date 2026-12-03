<?php
/**
 * Homepage APROVADA (v3). O HTML é o mesmo do arquivo estático original; só os pontos dinâmicos
 * viraram includes explícitos (antes eram str_replace no HomeController):
 *   [slot 1] itens extras do menu conforme a permissão (ex.: Dashboard Acadêmico)
 *   [slot 2] botão de sessão do topo (Portal do Cadete / nome + Sair)
 *   [slot 3] links do Acesso Rápido para o login real ou para "Meu painel"
 *   [slot 4] cursos em destaque vindos do PostgreSQL (somente se houver dados)
 * Variáveis do HomeController: $__u, $__rota, $destinoPortal, $cursos, $totalCursos.
 */
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#060b22">
<meta name="description" content="FPIM — Faculdade de Pilotos Intergalácticos do Multiverso: universidade orbital entre as órbitas da Terra e de Marte, oito Escolas Superiores, Campus Digital e Arena FPIM.">
<title>FPIM — Faculdade de Pilotos Intergalácticos do Multiverso</title>
<link rel="preload" href="assets/img/hero-cena.jpg" as="image">
<link rel="icon" type="image/png" href="assets/img/brasao.png">
<link rel="stylesheet" href="assets/css/fpim.css">
<link rel="stylesheet" href="assets/css/multiverso.css">
<link rel="stylesheet" href="assets/css/fpim-componentes.css">
<link rel="stylesheet" href="assets/css/fpim-emblema-geometria.css">
</head>
<body class="rota-inicio">
<!-- Ícones (SVG sprite) -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
  <defs>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11.2 12 4l9 7.2"/><path d="M5.5 9.8V20h4.8v-5.6h3.4V20h4.8V9.8"/></symbol>
    <symbol id="i-chev" viewBox="0 0 24 24"><path d="m6.5 9.5 5.5 5.5 5.5-5.5"/></symbol>
    <symbol id="i-next" viewBox="0 0 24 24"><path d="m9.5 6 6 6-6 6"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.6"/><path d="m20 20-4.4-4.4"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6.2 16.5v-5.2a5.8 5.8 0 0 1 11.6 0v5.2l1.8 1.9H4.4z"/><path d="M10 20.6a2 2 0 0 0 4 0"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.9"/><path d="M4.5 20.5c1-3.8 4.2-5.6 7.5-5.6s6.5 1.8 7.5 5.6"/></symbol>
    <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21.5s6.6-6.8 6.6-12.1a6.6 6.6 0 0 0-13.2 0C5.4 14.7 12 21.5 12 21.5z"/><circle cx="12" cy="9.4" r="2.5"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m5.5 12.6 4.2 4.2 8.8-9.3"/></symbol>
    <symbol id="i-cap" viewBox="0 0 24 24"><path d="M2 9.2 12 4.4l10 4.8-10 4.8z"/><path d="M6.2 11.3v4.8c3.3 2.6 8.3 2.6 11.6 0v-4.8"/><path d="M21.6 9.4v4.8"/></symbol>
    <symbol id="i-layers" viewBox="0 0 24 24"><path d="M12 3.2 21 8l-9 4.8L3 8z"/><path d="m3 12 9 4.8 9-4.8"/><path d="m3 16 9 4.8 9-4.8"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8.2" r="3.4"/><circle cx="17" cy="9" r="2.7"/><path d="M2.6 20c.8-3.6 3.4-5.4 6.4-5.4s5.6 1.8 6.4 5.4"/><path d="M15.6 14.7c2.7-.3 5 1.2 5.8 4.3"/></symbol>
    <symbol id="i-rocket" viewBox="0 0 24 24"><path d="M14.2 4.6C17.3 3 20.6 3.4 20.6 3.4s.4 3.3-1.2 6.4l-6.8 6.8-5.2-5.2z"/><path d="M7.4 11.4 4.2 12 2.4 15h4.2"/><path d="m12.6 16.6-.6 3.2-3 1.8v-4.2"/><circle cx="15.6" cy="8.4" r="1.5"/><path d="M5.6 18.4c-1.2.8-1.8 2.2-1.8 2.2s1.4-.6 2.2-1.8"/></symbol>
    <symbol id="i-health" viewBox="0 0 24 24"><rect x="3.6" y="3.6" width="16.8" height="16.8" rx="3.2"/><path d="M12 8v8M8 12h8"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 19.6 6v5.7c0 4.8-3.3 7.9-7.6 9.1-4.3-1.2-7.6-4.3-7.6-9.1V6z"/><path d="m8.6 12.1 2.4 2.4 4.4-4.8"/></symbol>
    <symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13.4 2.6 4.8 13.8h6.6l-1 7.6 8.8-11.4h-6.7z"/></symbol>
    <symbol id="i-fleet" viewBox="0 0 24 24"><path d="M1.8 13.2 7 12l3-3.6h2.6l-.6 3.4 9.8 1-3.6 2.6H6.4z"/><path d="M6.6 15.4 5 18.2h3.4l1.6-2.8M14 15.4l1.4 2.8h3.2l-1.4-2.8"/><path d="M9.6 11.8h5"/></symbol>
    <symbol id="i-clip" viewBox="0 0 24 24"><rect x="4.8" y="4.2" width="14.4" height="17" rx="2"/><rect x="8.8" y="2.6" width="6.4" height="3.2" rx="1"/><path d="M11 10h5M11 14h5M11 18h3.4"/><circle cx="8.3" cy="10" r=".6"/><circle cx="8.3" cy="14" r=".6"/><circle cx="8.3" cy="18" r=".6"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24"><path d="m12 2.8 2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3-4.6-4.4 6.3-.9z"/></symbol>
    <symbol id="i-link" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3.1-3.1a4 4 0 0 0-5.7-5.7l-1.1 1.1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3.1 3.1a4 4 0 0 0 5.7 5.7l1.1-1.1"/></symbol>
    <symbol id="i-bank" viewBox="0 0 24 24"><path d="M2.8 9 12 4l9.2 5z"/><path d="M5 10.4v7.4M9.6 10.4v7.4M14.4 10.4v7.4M19 10.4v7.4"/><path d="M2.8 20.2h18.4"/></symbol>
    <symbol id="i-radio" viewBox="0 0 24 24"><circle cx="12" cy="12" r="2"/><path d="M8.3 8.3a5.3 5.3 0 0 0 0 7.4M15.7 8.3a5.3 5.3 0 0 1 0 7.4M5.3 5.3a9.5 9.5 0 0 0 0 13.4M18.7 5.3a9.5 9.5 0 0 1 0 13.4"/></symbol>
    <symbol id="i-atom" viewBox="0 0 24 24"><circle cx="12" cy="12" r="1.7"/><ellipse cx="12" cy="12" rx="9.6" ry="3.8"/><ellipse cx="12" cy="12" rx="9.6" ry="3.8" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="9.6" ry="3.8" transform="rotate(-60 12 12)"/></symbol>
    <symbol id="i-planet" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5.4"/><path d="M6.3 14.6C2.6 17 2.3 19 4.6 18.9c3.6-.2 9.6-3.4 13.6-7.4 3.4-3.4 3.8-6 1.4-5.8-1 .1-2.2.5-3.4 1.1"/></symbol>
    <symbol id="i-pilot" viewBox="0 0 24 24"><path d="M12 3 19.6 6v5.7c0 4.8-3.3 7.9-7.6 9.1-4.3-1.2-7.6-4.3-7.6-9.1V6z"/><path d="m12 8.3 1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.3-2.4 1.3.5-2.6-1.9-1.8 2.6-.4z"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24"><path d="M2.6 5.2c3-1 6-1 9.4.9 3.4-1.9 6.4-1.9 9.4-.9v13.6c-3-1-6-1-9.4.9-3.4-1.9-6.4-1.9-9.4-.9z"/><path d="M12 6.1v13.6"/></symbol>
    <symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.4a2.6 2.6 0 0 1 5 .9c0 1.8-2.5 2.1-2.5 4"/><circle cx="12" cy="17.3" r=".5"/></symbol>
    <symbol id="i-trophy" viewBox="0 0 24 24"><path d="M7 3.8h10v5.4a5 5 0 0 1-10 0z"/><path d="M7 5.6H3.8c0 3 1.6 4.6 3.6 4.9M17 5.6h3.2c0 3-1.6 4.6-3.6 4.9"/><path d="M12 14.2v2.6M9.6 16.8h4.8v3.6H9.6zM7.6 20.4h8.8"/></symbol>
    <symbol id="i-port" viewBox="0 0 24 24"><path d="M2.6 17.2 9.4 8h4.2l1.8 4 5.8 1.2-3.4 4z"/><path d="M7.6 13.2h7.2"/><path d="m4.4 20.2 2.4-3M15 17.2l1.6 3"/></symbol>
    <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19.4C5 11.4 10.2 5 20 5c0 10-6 15-14.2 15"/><path d="m5 19.4 8.4-8.4"/></symbol>
    <symbol id="i-game" viewBox="0 0 24 24"><path d="M7.2 8h9.6a4 4 0 0 1 4 3.6l.5 4.4a2.5 2.5 0 0 1-4.3 2L15 16H9l-2 2a2.5 2.5 0 0 1-4.3-2l.5-4.4A4 4 0 0 1 7.2 8z"/><path d="M7.4 10.8v4M5.4 12.8h4"/><circle cx="16" cy="11.6" r=".7"/><circle cx="18" cy="13.6" r=".7"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    <symbol id="i-pause" viewBox="0 0 24 24"><path d="M9 6.5v11M15 6.5v11"/></symbol>
    <symbol id="i-play" viewBox="0 0 24 24"><path d="M8.5 5.8 18.5 12l-10 6.2z"/></symbol>
    <symbol id="i-arena" viewBox="0 0 24 24"><path d="m12 2.8 2 5.6 5.9.2-4.7 3.6 1.7 5.7L12 14.6l-4.9 3.3 1.7-5.7-4.7-3.6 5.9-.2z"/></symbol>
  </defs>
</svg>

<a class="pular" href="#principal">Ir para o conteúdo</a>

<header class="topo" id="topo">
  <div class="topo-in">
    <a class="marca" href="#inicio" data-rota="inicio" aria-label="FPIM — Faculdade de Pilotos Intergalácticos do Multiverso, página inicial">
      <?php $em = ['fonte' => 'brasao', 'classe' => 'marca-brasao', 'largura' => 44, 'altura' => 44, 'caixa' => true]; require FPIM_APP . '/Views/partials/emblema.php'; ?>
      <span class="marca-txt" aria-hidden="true">
        <img class="marca-wordmark" src="assets/img/fpim-wordmark.png" alt="">
        <small>FACULDADE DE PILOTOS<br>INTERGALÁCTICOS DO MULTIVERSO</small>
      </span>
    </a>

    <nav class="menu" id="menu" aria-label="Navegação principal">
      <ul class="menu-lista">
        <li><a class="menu-link" href="#inicio" data-rota="inicio"><svg class="ic"><use href="#i-home"/></svg>Início</a></li>
        <li class="tem-sub">
          <a class="menu-link" href="#institucional" data-rota="institucional">A FPIM</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu A FPIM"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#institucional" data-rota="institucional">Missão e universidade</a></li>
            <li><a href="#institucional/diretrizes" data-rota="institucional">Diretrizes acadêmicas</a></li>
            <li><a href="#infra" data-rota="infra">Sede orbital</a></li>
          </ul>
        </li>
        <li class="tem-sub">
          <a class="menu-link" href="#escolas" data-rota="escolas">Acadêmico</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu Acadêmico"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#escolas" data-rota="escolas">Oito Escolas Superiores</a></li>
            <li><a href="#ingresso" data-rota="ingresso">Ingresso</a></li>
            <li><a href="#campus" data-rota="campus">Campus Digital</a></li>
          </ul>
        </li>
        <li class="tem-sub">
          <a class="menu-link" href="#infra" data-rota="infra">Infraestrutura</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu Infraestrutura"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#infra/espacoporto" data-rota="infra">Espaçoporto e hangares</a></li>
            <li><a href="#infra/sistemas" data-rota="infra">Energia, proteção e ecossistema</a></li>
            <li><a href="#infra/simulacao" data-rota="infra">Centro de Simulação</a></li>
          </ul>
        </li>
        <li class="tem-sub">
          <a class="menu-link" href="#vida" data-rota="vida">Vida no Campus</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu Vida no Campus"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#vida" data-rota="vida">Comunidade multiespécies</a></li>
            <li><a href="#vida/saude" data-rota="vida">Saúde e bem-estar</a></li>
          </ul>
        </li>
        <li class="tem-sub">
          <a class="menu-link" href="#programas" data-rota="programas">Programas Especiais</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu Programas Especiais"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#programas" data-rota="programas">Programa de Excelência</a></li>
            <li><a href="#programas/comando" data-rota="programas">Comando de Frotas</a></li>
          </ul>
        </li>
        <li class="tem-sub">
          <a class="menu-link" href="#multiverso" data-rota="multiverso">Multiverso</a>
          <button class="sub-btn" type="button" aria-expanded="false" aria-label="Abrir submenu Multiverso"><svg class="ic"><use href="#i-chev"/></svg></button>
          <ul class="sub">
            <li><a href="#multiverso" data-rota="multiverso">Seis civilizações</a></li>
            <li><a href="#noticias" data-rota="noticias">Notícias e eventos</a></li>
          </ul>
        </li>
        <li><a class="menu-link menu-arena" href="#arena" data-rota="arena"><svg class="ic"><use href="#i-arena"/></svg>Arena FPIM</a></li>
<?php /* [slot 1] */ require FPIM_APP . '/Views/partials/nav_topo_extra.php'; ?>
      </ul>
    </nav>

    <div class="ferramentas">
      <form class="busca" role="search" id="buscaForm">
        <label class="sr" for="buscaCampo">Buscar no site</label>
        <input id="buscaCampo" type="search" role="combobox" aria-autocomplete="list" placeholder="Buscar no site..." autocomplete="off" aria-controls="buscaResultados" aria-expanded="false">
        <button type="submit" aria-label="Buscar"><svg class="ic"><use href="#i-search"/></svg></button>
        <div class="busca-res" id="buscaResultados" role="listbox" hidden></div>
      </form>
      <button class="icone-btn" type="button" id="btnAvisos" aria-label="Notificações"><svg class="ic"><use href="#i-bell"/></svg></button>
<?php /* [slot 2] */ require FPIM_APP . '/Views/partials/sessao_topo.php'; ?>
      <button class="menu-btn" type="button" id="menuBtn" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu"><svg class="ic"><use href="#i-menu"/></svg></button>
    </div>
  </div>
</header>

<main id="principal" tabindex="-1">

<!-- ================= INÍCIO ================= -->
<section class="pagina ativa home" data-pagina="inicio" aria-label="Página inicial">
  <div class="hero" id="hero">
    <!-- Cenário animado (camada decorativa). Interface fica no HTML abaixo. -->
    <div class="cena cena-full" aria-hidden="true">
      <img class="cena-estatica" src="assets/img/hero-cena.jpg" alt="" width="1672" height="470">
      <canvas class="cena-canvas" data-janela="full"></canvas>
      <?php $em = ['fonte' => 'hero']; require FPIM_APP . '/Views/partials/emblema.php'; ?>
    </div>

    <!-- Camada não interativa: portais e rastros luminosos inspirados nas teorias de multiversos. -->
    <div class="multiverso-fx" aria-hidden="true"><i class="fx-orbita fx-um"></i><i class="fx-orbita fx-dois"></i>
      <i class="fx-centelha"></i><i class="fx-centelha fx-segunda"></i><i class="fx-centelha fx-terceira"></i>
      <!-- Rastros de trânsito orbital: atmosfera visual, sem capturar eventos. -->
      <i class="fx-rastro fx-rastro-a"></i><i class="fx-rastro fx-rastro-b"></i>
      <i class="fx-rastro fx-rastro-c"></i><i class="fx-rastro fx-rastro-d"></i></div>
    <div class="hero-id">
      <div class="cena cena-terra" aria-hidden="true"><canvas class="cena-canvas" data-janela="terra"></canvas></div>
      <h1 class="hero-titulo">
        <?php $em = ['fonte' => 'lockup', 'classe' => 'hero-lockup', 'largura' => 450, 'altura' => 198, 'alt' => 'FPIM']; require FPIM_APP . '/Views/partials/emblema.php'; ?>
        <span class="sr">FPIM — </span>
        <span class="hero-sub">Faculdade de Pilotos<br>Intergalácticos do<br>Multiverso</span>
      </h1>
      <p class="hero-lema">A maior instituição de formação, pesquisa e cooperação entre civilizações, realidades e universos.</p>
      <div class="hero-ctas">
        <a class="cta cta-pri" href="#ingresso" data-rota="ingresso">Tornar-se Cadete<svg class="ic"><use href="#i-next"/></svg></a>
        <a class="cta cta-sec" href="#institucional" data-rota="institucional">Conheça a FPIM<svg class="ic"><use href="#i-next"/></svg></a>
      </div>
    </div>

    <div class="cena cena-cidade" aria-hidden="true"><canvas class="cena-canvas" data-janela="cidade"></canvas></div>

    <aside class="sede" aria-labelledby="sedeTitulo">
      <svg class="ic sede-pin" aria-hidden="true"><use href="#i-pin"/></svg>
      <div class="sede-cab">
        <h2 id="sedeTitulo">Sede Principal</h2>
        <p>Megaestação Orbital da FPIM<br>Entre as órbitas da Terra e Marte</p>
      </div>
      <img class="sede-diagrama" src="assets/img/sede-diagrama.webp" alt="Diagrama: a megaestação FPIM em órbita entre a Terra e Marte" width="508" height="120">
      <ul class="sede-lista">
        <li><svg class="ic"><use href="#i-check"/></svg>Centro acadêmico e de pesquisa</li>
        <li><svg class="ic"><use href="#i-check"/></svg>Treinamento de alta performance</li>
        <li><svg class="ic"><use href="#i-check"/></svg>Missões e cooperação multiversal</li>
      </ul>
    </aside>

    <button class="mov-btn" type="button" id="movBtn" aria-pressed="false">
      <svg class="ic ic-pause"><use href="#i-pause"/></svg><svg class="ic ic-play"><use href="#i-play"/></svg>
      <span class="mov-txt">Pausar animações</span>
    </button>
  </div>

  <nav class="atalhos" aria-label="Atalhos da FPIM">
    <a href="#escolas" data-rota="escolas"><svg class="ic"><use href="#i-cap"/></svg><span>Vida Acadêmica</span></a>
    <a href="#infra" data-rota="infra"><svg class="ic"><use href="#i-layers"/></svg><span>Infraestrutura</span></a>
    <a href="#vida" data-rota="vida"><svg class="ic"><use href="#i-users"/></svg><span>Vida no Campus</span></a>
    <a href="#arena" data-rota="arena"><svg class="ic"><use href="#i-rocket"/></svg><span>Treinamento</span></a>
    <a href="#vida/saude" data-rota="vida"><svg class="ic"><use href="#i-health"/></svg><span>Saúde</span></a>
    <a href="#infra/sistemas" data-rota="infra"><svg class="ic"><use href="#i-shield"/></svg><span>Segurança</span></a>
    <a href="#escolas/computacao" data-rota="escolas"><svg class="ic"><use href="#i-bolt"/></svg><span>Tecnologia</span></a>
    <a href="#programas/comando" data-rota="programas"><svg class="ic"><use href="#i-fleet"/></svg><span>Frotas</span></a>
  </nav>

  <div class="linha1">
    <article class="painel p-escolas">
      <h2 class="painel-tit"><svg class="ic"><use href="#i-layers"/></svg>Oito Escolas Superiores</h2>
      <div class="escolas-corpo">
        <img class="escolas-img" src="assets/img/escolas-interior.webp" alt="Átrio acadêmico da FPIM com cadetes e o globo holográfico central" width="604" height="300" loading="lazy">
        <div class="escolas-lado">
          <ul class="escolas-lista">
            <li><a href="#escolas/engenharia" data-rota="escolas"><svg class="ic ic-roxo"><use href="#i-atom"/></svg>Engenharia e Tecnologia de Naves</a></li>
            <li><a href="#escolas/exploracao" data-rota="escolas"><svg class="ic ic-roxo"><use href="#i-planet"/></svg>Exploração e Ciências Planetárias</a></li>
            <li><a href="#escolas/pilotagem" data-rota="escolas"><svg class="ic ic-roxo"><use href="#i-pilot"/></svg>Pilotagem e Navegação Multiversal</a></li>
          </ul>
          <a class="pill-btn" href="#escolas" data-rota="escolas"><svg class="ic"><use href="#i-plus"/></svg>Ver todas as escolas<svg class="ic"><use href="#i-next"/></svg></a>
        </div>
      </div>
    </article>

    <article class="painel p-diretrizes">
      <div class="painel-cab"><h2 class="painel-tit"><svg class="ic"><use href="#i-clip"/></svg>Diretrizes Acadêmicas</h2></div>
      <ul class="lista-check">
        <li><span class="chk"><svg class="ic"><use href="#i-check"/></svg></span>Formação fundamental interdisciplinar</li>
        <li><span class="chk"><svg class="ic"><use href="#i-check"/></svg></span>Ensino teórico e prático obrigatório</li>
        <li><span class="chk"><svg class="ic"><use href="#i-check"/></svg></span>Média mínima 8,0 · frequência 85%</li>
        <li><span class="chk"><svg class="ic"><use href="#i-check"/></svg></span>Especializações, TCC e certificação</li>
      </ul>
      <a class="link-sutil link-reg" href="#institucional/diretrizes" data-rota="institucional">Ver regulamento<svg class="ic"><use href="#i-next"/></svg></a>
    </article>

    <article class="painel p-programas">
      <h2 class="painel-tit"><svg class="ic ic-ouro ic-cheio"><use href="#i-star"/></svg>Programas Especiais</h2>
      <a class="prog" href="#programas" data-rota="programas">
        <img src="assets/img/emblema-excelencia.webp" alt="" width="162" height="126">
        <span><strong>Programa de Excelência</strong><small>Trilha voluntária: projetos especiais e pesquisa de fronteira.</small></span>
      </a>
      <a class="prog" href="#programas/comando" data-rota="programas">
        <img src="assets/img/emblema-comando.webp" alt="" width="196" height="126">
        <span><strong>Comando de Frotas</strong><small>Formação de líderes para operações multiespécies em múltiplos universos.</small></span>
      </a>
    </article>

    <article class="painel p-acesso">
      <h2 class="painel-tit"><svg class="ic"><use href="#i-link"/></svg>Acesso Rápido</h2>
      <a class="acesso acesso-dest" href="<?= e($destinoPortal) ?>"><svg class="ic"><use href="#i-user"/></svg><span><strong>Portal do Cadete</strong><small>Matrículas, cursos e notas</small></span></a>
      <a class="acesso" href="<?= e($destinoPortal) ?>"><svg class="ic"><use href="#i-cap"/></svg><span>Portal do Corpo Docente</span></a>
      <button class="acesso" type="button" data-previa="Biblioteca Multiversal"><svg class="ic"><use href="#i-book"/></svg><span>Biblioteca Multiversal</span></button>
      <a class="acesso" href="#ingresso" data-rota="ingresso"><svg class="ic"><use href="#i-help"/></svg><span>Ingresso e Matrícula</span></a>
    </article>
  </div>

  <div class="linha2">
    <section class="painel p-infra" aria-labelledby="infraTit">
      <div class="painel-cab">
        <h2 class="painel-tit" id="infraTit"><svg class="ic"><use href="#i-bank"/></svg>Infraestrutura Integrada da Megaestação</h2>
        <a class="link-sutil" href="#infra" data-rota="infra">Ver detalhes<svg class="ic"><use href="#i-next"/></svg></a>
      </div>
      <div class="infra-grade">
        <a class="infra-card" href="#infra/espacoporto" data-rota="infra"><img src="assets/img/infra-espacoporto.webp" alt="Espaçoporto com naves e equipes de solo" width="516" height="230" loading="lazy"><span class="infra-leg"><svg class="ic"><use href="#i-port"/></svg><span><strong>Espaçoporto Multiespécies</strong><small>Operações, frotas e logística orbital</small></span></span></a>
        <a class="infra-card" href="#infra/espacoporto" data-rota="infra"><img src="assets/img/infra-manutencao.webp" alt="Nave em doca de manutenção" width="450" height="230" loading="lazy"><span class="infra-leg"><svg class="ic"><use href="#i-layers"/></svg><span><strong>Complexo de Manutenção</strong><small>Suporte e modernização de aeronaves</small></span></span></a>
        <a class="infra-card" href="#infra/sistemas" data-rota="infra"><img src="assets/img/infra-ecossistema.webp" alt="Cúpula com vegetação e convivência entre espécies" width="446" height="230" loading="lazy"><span class="infra-leg"><svg class="ic"><use href="#i-leaf"/></svg><span><strong>Ecossistema Adaptativo</strong><small>Ambientes de múltiplas civilizações</small></span></span></a>
        <a class="infra-card" href="#infra/simulacao" data-rota="infra"><img src="assets/img/infra-simulacao.webp" alt="Cockpit diante de um portal no centro de simulação" width="440" height="230" loading="lazy"><span class="infra-leg"><svg class="ic"><use href="#i-game"/></svg><span><strong>Centro de Simulação</strong><small>Treinamento imersivo e missões táticas</small></span></span></a>
      </div>
    </section>

    <section class="painel p-arena" aria-labelledby="arenaTit">
      <a class="arena-img" href="#arena" data-rota="arena" tabindex="-1" aria-hidden="true"><img src="assets/img/arena-podio.webp" alt="" width="500" height="254" loading="lazy"></a>
      <div class="arena-txt">
        <svg class="ic ic-ouro"><use href="#i-trophy"/></svg>
        <div>
          <h2 id="arenaTit">Arena FPIM</h2>
          <p>Competições, desafios e ranking intergaláctico.</p>
        </div>
      </div>
      <a class="arena-btn" href="#arena" data-rota="arena">Entrar na Arena<svg class="ic"><use href="#i-next"/></svg></a>
    </section>

    <section class="painel p-noticias" aria-labelledby="notTit">
      <h2 class="painel-tit" id="notTit"><svg class="ic"><use href="#i-radio"/></svg>Notícias e Eventos</h2>
      <a class="noticia" href="#noticias" data-rota="noticias"><img src="assets/img/noticia-simuladores.webp" alt="" width="214" height="100" loading="lazy"><span><strong>Inauguração da nova Ala de Simuladores Multiversais</strong><small>Novidade em destaque</small></span></a>
      <a class="noticia" href="#noticias" data-rota="noticias"><img src="assets/img/noticia-arena.webp" alt="" width="214" height="106" loading="lazy"><span><strong>Inscrições abertas para o Desafio Arena FPIM</strong><small>Atividade planejada</small></span></a>
      <a class="pill-btn pill-larga" href="#noticias" data-rota="noticias">Ver todas as notícias e eventos<svg class="ic"><use href="#i-next"/></svg></a>
    </section>
  </div>
<?php /* [slot 4] */ if (!empty($cursos)) require FPIM_APP . '/Views/home/_cursos_destaque.php'; ?>
</section>

<!-- ================= A FPIM ================= -->
<section class="pagina" data-pagina="institucional" aria-label="A FPIM">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Universidade intergaláctica</p><h1>Uma cidade dedicada ao conhecimento.</h1><p class="lead">A FPIM é uma instituição fictícia de ensino superior situada em uma megaestação orbital modular na região entre as órbitas da Terra e de Marte, conectando civilizações e novas fronteiras científicas.</p></header>
    <div class="grade g2">
      <div class="card"><h3>Missão institucional</h3><p>Formar profissionais capazes de navegar, pesquisar, desenvolver tecnologias e colaborar com diferentes civilizações, combinando teoria, prática e simulações.</p></div>
      <div class="card"><h3>Universidade viva</h3><p>A megaestação reúne espaços acadêmicos, habitats multiespécies, centros médicos, áreas de lazer, mobilidade orbital, energia híbrida, hangares e laboratórios.</p></div>
    </div>
    <div class="secao" id="sec-diretrizes"><p class="sobre">Diretrizes</p><h2>Como funciona a formação</h2>
      <div class="grade g3">
        <div class="card"><span class="tag">Fundamentos</span><h3>Base interdisciplinar</h3><p>Ciclo fundamental em contato com as oito Escolas Superiores antes da escolha das especializações.</p></div>
        <div class="card"><span class="tag">Competência</span><h3>Aprendizagem validada</h3><p>Teoria e prática obrigatórias e não intercambiáveis; avaliação de 0 a 10 com média mínima 8,0 e frequência mínima de 85%.</p></div>
        <div class="card"><span class="tag">Trajetória</span><h3>Formação contínua</h3><p>Especializações múltiplas e cumulativas, pré-requisitos por atividade, TCC e habilitação profissional quando cabíveis.</p></div>
      </div>
      <div class="card nota">Recuperação com professor em até duas tentativas: após a primeira falha, quatro meses de estudo da disciplina antes da segunda; após a segunda, repetição integral. Pré-requisitos bloqueiam apenas as atividades dependentes.</div>
    </div>
    <div class="secao faixa"><div><p class="sobre">Programa voluntário</p><h3>Excelência e Comando de Frotas</h3><p>A classificação vale apenas para participantes inscritos. O primeiro colocado concluinte recebe o título de Capitão de Frota; o segundo, Vice-Capitão. São títulos acadêmicos distintos do título esportivo da Arena.</p></div><a class="cta cta-sec" href="#programas" data-rota="programas">Conhecer programas</a></div>
  </div>
  <div class="botoes portal-acesso-ingresso"><a class="cta cta-pri" href="index.php?r=institucional">Página institucional completa</a>
  <a class="cta cta-sec" href="index.php?r=cursos">Nossos cursos superiores</a></div>
</section>

<!-- ================= ESCOLAS ================= -->
<section class="pagina" data-pagina="escolas" aria-label="Escolas Superiores">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Formação FPIM</p><h1>As oito Escolas Superiores.</h1><p class="lead">Todas as trajetórias começam pelo ciclo fundamental interdisciplinar compartilhado pelas oito Escolas. Use a busca e os filtros para encontrar uma área.</p></header>
    <div class="ferr-lista">
      <label class="campo"><span>Buscar escola</span><input id="escolaBusca" type="search" placeholder="Ex.: Pilotagem, Computação, Economia" autocomplete="off"></label>
      <div class="pilulas" id="escolaFiltros" role="group" aria-label="Filtrar escolas">
        <button class="pilula ativa" type="button" data-filtro="Todas" aria-pressed="true">Todas</button>
        <button class="pilula" type="button" data-filtro="Ciência e tecnologia" aria-pressed="false">Ciência e tecnologia</button>
        <button class="pilula" type="button" data-filtro="Operações" aria-pressed="false">Operações</button>
        <button class="pilula" type="button" data-filtro="Sociedade" aria-pressed="false">Sociedade</button>
      </div>
    </div>
    <p class="contagem" id="escolaContagem" aria-live="polite"></p>
    <div class="grade g4" id="escolaGrade"></div>
  </div>
</section>

<!-- ================= INGRESSO ================= -->
<section class="pagina" data-pagina="ingresso" aria-label="Ingresso">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Jornada acadêmica</p><h1>Sua trajetória começa com uma escolha.</h1><p class="lead">Entenda o processo de admissão e teste as regras de ingresso já aprovadas. Faça seu pré-cadastro real no Campus Digital e aguarde a validação da administração.</p></header>
    <div class="botoes portal-acesso-ingresso"><a class="cta cta-pri" href="index.php?r=registro">Iniciar pré-cadastro real</a>
    <a class="cta cta-sec" href="index.php?r=orientacao">Descubra seu curso — 6 perguntas</a>
    <a class="cta cta-sec" href="index.php?r=cursos">Catálogo de cursos</a></div>
    <ol class="grade g3 etapas">
      <li class="card"><span class="num">01</span><h3>Conheça as escolas</h3><p>Explore as áreas e a formação interdisciplinar inicial.</p></li>
      <li class="card"><span class="num">02</span><h3>Avaliação de ingresso</h3><p>Aprovação com pelo menos 80% de aproveitamento na prova institucional.</p></li>
      <li class="card"><span class="num">03</span><h3>Formação e especialização</h3><p>Ciclo fundamental e, depois, especializações progressivas.</p></li>
    </ol>
    <div class="grade g2 secao">
      <div class="card"><p class="sobre">Simulador da regra de admissão</p><h3>Teste um resultado</h3>
        <form id="notaForm" class="form-linha" novalidate>
          <label class="campo"><span>Aproveitamento (%)</span><input id="nota" type="number" min="0" max="100" step="1" inputmode="numeric" placeholder="Ex.: 82" required></label>
          <button class="cta cta-pri" type="submit">Consultar regra</button>
        </form>
        <div class="resultado" id="notaRes" aria-live="polite" hidden></div>
      </div>
      <div class="card"><p class="sobre">Regras consolidadas</p><h3>Condições para ingresso</h3>
        <dl class="linhas">
          <div><dt>80–100%</dt><dd><span class="tag verde">Aprovação</span></dd></div>
          <div><dt>74–79%</dt><dd><span class="tag ouro">Nova tentativa após 2 dias</span></dd></div>
          <div><dt>Falha na segunda tentativa</dt><dd>Aguardar 1 ano</dd></div>
          <div><dt>Abaixo de 74% na 1ª tentativa</dt><dd>Regra ainda não definida</dd></div>
        </dl>
      </div>
    </div>
  </div>
</section>

<!-- ================= CAMPUS DIGITAL ================= -->
<section class="pagina" data-pagina="campus" aria-label="Campus Digital">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Área acadêmica</p><h1>Campus Digital FPIM.</h1><p class="lead">Ambiente de tarefas acadêmicas, separado do visual cinematográfico do portal e da Arena.</p></header>
    <div class="card portao" id="campusPortao">
      <p class="sobre">Campus Digital operacional</p>
      <div class="botoes"><a class="cta cta-pri" href="index.php?r=login">Entrar no Campus Digital real</a>
      <a class="cta cta-sec" href="index.php?r=registro">Pré-cadastrar cadete</a></div>
      <span class="selo">Abaixo: demonstração de interface, sem dados de banco</span>
      <h3>Explorar o ambiente acadêmico</h3>
      <p>Escolha um perfil fictício para ver a organização das informações. No sistema final, os perfis terão login e autorização no backend PHP/PostgreSQL.</p>
      <label class="campo"><span>Perfil para demonstração</span><select id="perfil"><option value="cadete">Cadete</option><option value="docente">Docente</option></select></label>
      <button class="cta cta-pri" type="button" id="entrarCampus">Abrir demonstração</button>
    </div>
    <div id="campusDemo" hidden>
      <div class="linha-entre"><div><span class="tag roxo">Painel demonstrativo</span><h2 id="campusSaud">Painel do Cadete</h2></div><button class="cta cta-sec" type="button" id="sairCampus">Trocar perfil</button></div>
      <div id="painelCadete">
        <div class="stats"><div><strong>8,6</strong><span>Média ilustrativa</span></div><div><strong>92%</strong><span>Frequência ilustrativa</span></div><div><strong>03</strong><span>Disciplinas em andamento</span></div></div>
        <div class="grade g2"><div class="card"><h3>Minhas disciplinas</h3><dl class="linhas"><div><dt>Introdução à Navegação</dt><dd><span class="tag">72%</span></dd></div><div><dt>Fundamentos Quânticos</dt><dd><span class="tag">49%</span></dd></div><div><dt>Culturas Multiversais</dt><dd><span class="tag">86%</span></dd></div></dl></div>
        <div class="card"><h3>Próximas atividades</h3><dl class="linhas"><div><dt>Simulação de trajetória</dt><dd><span class="tag ouro">Pendente</span></dd></div><div><dt>Relatório científico</dt><dd><span class="tag">Em andamento</span></dd></div></dl><p class="nota-txt">Aprovação: média mínima 8,0, teoria e prática obrigatórias e frequência mínima de 85%. Dados fictícios.</p></div></div>
      </div>
      <div id="painelDocente" hidden>
        <div class="stats"><div><strong>03</strong><span>Turmas de exemplo</span></div><div><strong>12</strong><span>Avaliações a revisar</span></div><div><strong>85%</strong><span>Frequência mínima exigida</span></div></div>
        <div class="grade g2"><div class="card"><h3>Turmas</h3><dl class="linhas"><div><dt>Navegação I</dt><dd>Simulações práticas</dd></div><div><dt>Fundamentos da Física</dt><dd>Avaliação teórica</dd></div><div><dt>Operações de Voo</dt><dd>Controle de frequência</dd></div></dl></div>
        <div class="card"><h3>Rotinas do docente</h3><p>Avaliação de competências, registro de presença e acompanhamento de recuperação.</p><p class="nota-txt">Cadastro, notas e frequência reais serão implementados com validação e autorização no backend.</p></div></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= ARENA ================= -->
<section class="pagina" data-pagina="arena" aria-label="Arena FPIM">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">FPIM Flight Academy</p><h1>Arena FPIM — Desafio dos Sete Circuitos.</h1><p class="lead">Prévia das interfaces planejadas: transmissão pública, visão do piloto, entrada por QR Code e painel do apresentador. Nenhuma partida, rede ou dado real.</p></header>
    <div class="tags-linha"><span class="tag roxo">26 pilotos</span><span class="tag">7 missões × 2 voltas</span><span class="tag ouro">60 s por missão</span><span class="tag">Meta: 29 conexões (não validada)</span></div>
    <div class="abas" role="tablist" aria-label="Interfaces da Arena">
      <button class="aba ativa" role="tab" id="aba-publico" aria-controls="arena-publico" aria-selected="true" data-aba="publico">Transmissão pública</button>
      <button class="aba" role="tab" id="aba-cockpit" aria-controls="arena-cockpit" aria-selected="false" tabindex="-1" data-aba="cockpit">Cockpit do piloto</button>
      <button class="aba" role="tab" id="aba-entrada" aria-controls="arena-entrada" aria-selected="false" tabindex="-1" data-aba="entrada">Entrada por QR</button>
      <button class="aba" role="tab" id="aba-controle" aria-controls="arena-controle" aria-selected="false" tabindex="-1" data-aba="controle">Painel do apresentador</button>
    </div>

    <div class="arena-painel ativo" id="arena-publico" role="tabpanel" aria-labelledby="aba-publico">
      <div class="transmissao">
        <div class="card ranking"><div class="linha-entre"><h3>Ranking ao vivo</h3><span class="tag">Missão 03</span></div><ol id="rankLista"></ol><button class="link-sutil" type="button" id="rankMais">Ver 26 pilotos</button></div>
        <div class="pista"><div class="pista-tags"><span class="tag roxo">Visão aérea · conceito</span><span class="tag">Volta 1/2</span></div>
          <svg viewBox="0 0 640 400" preserveAspectRatio="none" aria-hidden="true"><path d="M174 76C72 92 52 302 155 339c89 38 237-8 340-5 113 3 122-199 27-254C418 25 266 55 174 76Z" fill="none" stroke="#172d55" stroke-width="78"/><path d="M174 76C72 92 52 302 155 339c89 38 237-8 340-5 113 3 122-199 27-254C418 25 266 55 174 76Z" fill="none" stroke="#5697d8" stroke-dasharray="14 14" stroke-width="3"/><circle cx="318" cy="198" r="38" fill="#192f58" stroke="#7399ce"/></svg>
          <div id="marcadores"></div>
          <p class="pista-nota">Os 26 rótulos aparecem de propósito para avaliar a legibilidade antes do algoritmo de posicionamento final.</p>
        </div>
      </div>
    </div>

    <div class="arena-painel" id="arena-cockpit" role="tabpanel" aria-labelledby="aba-cockpit" hidden>
      <div class="grade g2 cockpit-grade">
        <div class="cockpit" id="cockpit">
          <img src="assets/img/cockpit.webp" alt="Referência visual de cockpit em primeira pessoa" width="640" height="480" loading="lazy">
          <div class="hud"><div class="hud-e"><b>Integridade 85%</b><span class="barra"><i style="width:85%"></i></span><span class="hud-extra">Dano leve · asa esquerda</span></div><div class="hud-d"><b>Missão 03/07</b><br>Volta 1/2<br>Posição 04/26<br><span class="hud-extra">Portal 06/12</span></div><div class="hud-b">Velocidade 365 u/s</div></div>
          <span class="joy" aria-hidden="true"></span><span class="pedais" aria-hidden="true"><i>Acelerar</i><i>Frear</i></span>
        </div>
        <div class="card"><h3>HUD adaptativo</h3><p>Indicadores essenciais em destaque; detalhes aparecem apenas quando necessários.</p><label class="chk-linha"><input type="checkbox" id="hudDet"> Mostrar indicadores secundários</label><p class="nota-txt">Imagem de referência para avaliar a sensação de cockpit. A versão final será renderizada em Three.js no celular, na horizontal.</p></div>
      </div>
    </div>

    <div class="arena-painel" id="arena-entrada" role="tabpanel" aria-labelledby="aba-entrada" hidden>
      <div class="grade g2">
        <div class="card"><span class="selo">Entrada por QR Code — fluxo simulado</span><h3>Cadastro de piloto</h3><p>Identidade temporária, separada da conta acadêmica.</p>
          <label class="campo"><span>Nome de exibição</span><input id="piloto" maxlength="24" placeholder="Ex.: Cadete Orion"></label>
          <p class="rot">Escolha sua civilização</p>
          <div class="civs" id="civs" role="radiogroup" aria-label="Civilização do avatar"></div>
          <button class="cta cta-pri" type="button" id="registrar">Entrar na Arena</button>
          <div class="resultado" id="registroRes" aria-live="polite" hidden></div>
          <div class="fluxo" id="fluxo" hidden><h4>Etapas do piloto</h4><p id="fluxoTxt"></p><p class="nota-txt" id="fluxoPasso"></p><button class="cta cta-pri" type="button" id="fluxoProx">Continuar</button></div>
        </div>
        <div class="card"><h3>Sequência da experiência</h3><dl class="linhas"><div><dt>1 · QR Code</dt><dd>Acesso ao evento</dd></div><div><dt>2 · Nome e avatar</dt><dd>Identidade temporária</dd></div><div><dt>3 · Modo horizontal</dt><dd>Orientação do celular</dd></div><div><dt>4 · Tutorial</dt><dd>Quatro etapas</dd></div><div><dt>5 · Estou Pronto</dt><dd>Sala de espera</dd></div><div><dt>6 · Largada</dt><dd>Autorizada pelo apresentador</dd></div></dl><p class="nota-txt">Aparência do avatar não altera o desempenho da nave.</p></div>
      </div>
    </div>

    <div class="arena-painel" id="arena-controle" role="tabpanel" aria-labelledby="aba-controle" hidden>
      <div class="grade g2">
        <div class="card"><p class="sobre">Sala de controle · simulação local</p><h3>Painel privado do apresentador</h3>
          <div class="stats"><div><strong id="apMissao">01/07</strong><span>Missão</span></div><div><strong id="apRelogio">01:00</strong><span>Limite da etapa</span></div><div><strong>26/26</strong><span>Prontos (demo)</span></div></div>
          <p>Estado: <b id="apEstado">AGUARDANDO LARGADA</b></p>
          <div class="botoes"><button class="cta cta-pri" type="button" id="apIniciar">Iniciar demonstração</button><button class="cta cta-sec" type="button" id="apPausar">Pausar</button><button class="cta cta-sec" type="button" id="apProx">Próxima missão</button><button class="cta cta-sec" type="button" id="apReset">Reiniciar</button></div>
          <p class="nota-txt">O apresentador controla largada e pausa; nunca altera pontuação ou colocação. Relógio acelerado (5 s simulados por segundo).</p>
        </div>
        <div class="card"><h3>Regras do campeonato</h3><dl class="linhas"><div><dt>Pilotos</dt><dd>26</dd></div><div><dt>Duração</dt><dd>7 × 60 s (máx. 7 min)</dd></div><div><dt>Entre missões</dt><dd>Relatório → boxes → Estou Pronto</dd></div><div><dt>OUT</dt><dd>Integridade 0% · definitivo</dd></div><div><dt>DNF</dt><dd>Sem elegibilidade ao pódio</dd></div><div><dt>Colisão entre naves</dt><dd>Desativada na 1ª versão</dd></div><div><dt>Premiação</dt><dd>Top 3 homologado · Capitão da Simulação FPIM</dd></div><div><dt>Histórico público</dt><dd>Somente posição e pontuação</dd></div></dl></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= INFRAESTRUTURA ================= -->
<section class="pagina" data-pagina="infra" aria-label="Infraestrutura">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Cidade orbital integrada</p><h1>Infraestrutura da Megaestação FPIM.</h1><p class="lead">Cidade acadêmica modular entre as órbitas da Terra e de Marte, dedicada à pesquisa, convivência e operação aeroespacial.</p></header>
    <div class="grade g4 vitrine" id="sec-espacoporto">
      <article class="card vit"><img src="assets/img/infra-espacoporto.webp" alt="Espaçoporto FPIM" loading="lazy" width="516" height="230"><h3>Complexo Integrado de Operações Aeroespaciais</h3><p>Espaçoporto multiespécies, hangares, oficinas e logística de frotas.</p></article>
      <article class="card vit"><img src="assets/img/infra-manutencao.webp" alt="Complexo de manutenção" loading="lazy" width="450" height="230"><h3>Complexo de Manutenção</h3><p>Diagnóstico, reparo e modernização de aeronaves.</p></article>
      <article class="card vit"><img src="assets/img/infra-ecossistema.webp" alt="Ecossistema adaptativo" loading="lazy" width="446" height="230"><h3>Ecossistema Ambiental Adaptativo</h3><p>Habitats para diferentes biotipos e civilizações.</p></article>
      <article class="card vit" id="sec-simulacao"><img src="assets/img/infra-simulacao.webp" alt="Centro de simulação" loading="lazy" width="440" height="230"><h3>Rede de Simulação e Certificação</h3><p>Treinamento imersivo, missões táticas e certificação de pilotos.</p></article>
    </div>
    <div class="secao" id="sec-sistemas"><p class="sobre">Sistemas da megaestação</p><h2>Subprogramas aprovados</h2>
      <ul class="grade g3 lista-cards">
        <li class="card"><h3>Rede Energética Híbrida Multiversal</h3><p>Geração de múltiplas fontes, armazenamento e redundância.</p></li>
        <li class="card"><h3>Sistema Integrado de Proteção Multiversal</h3><p>Proteção física e cibernética da cidade universitária.</p></li>
        <li class="card"><h3>Complexo Integrado de Medicina Multiespécies</h3><p>Atendimento médico para diferentes biologias.</p></li>
        <li class="card"><h3>Rede Integrada de Alimentação Multiespécies</h3><p>Nutrição adaptada a diferentes biotipos.</p></li>
        <li class="card"><h3>Ecossistema Circular Multiversal Integrado</h3><p>Reciclagem e economia circular a bordo.</p></li>
        <li class="card"><h3>Rede Integrada de Comunicação Multiversal</h3><p>Comunicação entre regiões, realidades e universos.</p></li>
      </ul>
    </div>
  </div>
</section>

<!-- ================= VIDA NO CAMPUS ================= -->
<section class="pagina" data-pagina="vida" aria-label="Vida no Campus">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Comunidade multiversal</p><h1>Vida no Campus.</h1><p class="lead">A FPIM integra civilizações diferentes em habitats adaptativos, com serviços essenciais e ambientes de convivência.</p></header>
    <div class="grade g3">
      <article class="card vit"><img src="assets/img/avatar.webp" alt="Representantes de civilizações da FPIM" loading="lazy" width="371" height="283"><h3>Comunidade multiespécies</h3><p>Convivência, acolhimento intercultural e adaptações ambientais.</p></article>
      <article class="card"><h3>Residências e mobilidade</h3><p>Módulos residenciais, circulação interna, portais e transporte integrado.</p></article>
      <article class="card" id="sec-saude"><h3>Saúde e bem-estar</h3><p>Medicina multiespécies, nutrição adaptativa, esporte, lazer e ambientes de repouso.</p></article>
    </div>
  </div>
</section>

<!-- ================= PROGRAMAS ================= -->
<section class="pagina" data-pagina="programas" aria-label="Programas Especiais">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Excelência e liderança</p><h1>Programa de Excelência e Comando de Frotas.</h1><p class="lead">Trilha de mérito <strong>voluntária</strong>: não participar não impede a conclusão dos cursos.</p></header>
    <div class="grade g2">
      <article class="card"><img class="emblema" src="assets/img/emblema-excelencia.webp" alt="" width="162" height="126"><h3>Programa de Excelência</h3><p>Inscritos são avaliados por desempenho técnico, teórico e prático, responsabilidade e liderança. O ranking considera apenas participantes inscritos.</p></article>
      <article class="card" id="sec-comando"><img class="emblema" src="assets/img/emblema-comando.webp" alt="" width="196" height="126"><h3>Comando de Frotas</h3><p>Primeiro colocado concluinte: título de <strong>Capitão de Frota</strong>, com nave institucional conforme regulamento. Segundo colocado: <strong>Vice-Capitão</strong>. O desempate pode envolver missão comercial supervisionada de baixo risco.</p><p class="nota-txt">O título esportivo “Capitão da Simulação FPIM”, da Arena, não equivale à patente acadêmica de Capitão de Frota.</p></article>
    </div>
  </div>
</section>

<!-- ================= MULTIVERSO ================= -->
<section class="pagina" data-pagina="multiverso" aria-label="Multiverso">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Civilizações originais</p><h1>As seis civilizações FPIM.</h1><p class="lead">Identidades criadas para o universo FPIM. Na Arena, a aparência escolhida não altera o desempenho.</p></header>
    <ul class="grade g3 lista-cards">
      <li class="card"><h3>Aurelith</h3><p>Humanoides estelares dourados e luminosos.</p></li>
      <li class="card"><h3>Naquoris</h3><p>Civilização aquática e anfíbia bioluminescente.</p></li>
      <li class="card"><h3>Ceravox</h3><p>Seres biomecânicos, tecno-orgânicos.</p></li>
      <li class="card"><h3>Trakhor</h3><p>Constituição rochosa, mineral e cristalina.</p></li>
      <li class="card"><h3>Vespiryn</h3><p>Espécie alada e insetoide, de ambientes atmosféricos.</p></li>
      <li class="card"><h3>Velunari</h3><p>Entidades cristalinas e luminescentes.</p></li>
    </ul>
  </div>
</section>

<!-- ================= NOTÍCIAS ================= -->
<section class="pagina" data-pagina="noticias" aria-label="Notícias e Eventos">
  <div class="interna">
    <header class="cab-pag"><p class="sobre">Comunicação institucional</p><h1>Notícias e Eventos.</h1><p class="lead">Notícias ilustrativas do universo fictício da FPIM; o calendário acadêmico real é publicado no Campus Digital.</p></header>
    <div class="grade g2">
      <article class="card vit"><img src="assets/img/noticia-simuladores.webp" alt="" loading="lazy" width="214" height="100"><h3>Inauguração da nova Ala de Simuladores Multiversais</h3><p class="nota-txt">Novidade em destaque</p></article>
      <article class="card vit"><img src="assets/img/noticia-arena.webp" alt="" loading="lazy" width="214" height="106"><h3>Inscrições abertas para o Desafio Arena FPIM</h3><p class="nota-txt">Atividade planejada</p><a class="cta cta-pri" href="#arena" data-rota="arena">Conhecer a Arena</a></article>
    </div>
  </div>
</section>

</main>

<footer class="rodape">
  <p><strong>FPIM</strong> · Faculdade de Pilotos Intergalácticos do Multiverso · projeto acadêmico fictício</p>
  <p>Portal institucional integrado ao Campus Digital em PHP/PostgreSQL. A Arena permanece demonstrativa, sem partidas reais. O hero combina Terra WebGL e megaestação em perspectiva 2.5D.</p>
</footer>

<div class="aviso" id="aviso" role="status" aria-live="polite"></div>

<script src="assets/js/cena-config.js"></script>
<script src="assets/js/cena-texturas.js"></script>
<script src="assets/js/cena.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/multiverso.js" defer></script>
</body>
</html>
