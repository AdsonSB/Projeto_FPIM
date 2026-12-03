<?php
/**
 * Mapa de rotas: 'rota' => [GET, POST]. URL: index.php?r=rota
 * Quem pode acessar cada rota é decidido DENTRO do controller (Auth + Policies),
 * nunca aqui. Ações que alteram dados existem apenas como POST (com CSRF).
 */
use App\Controllers\{AcademicoController, AgendaController, AuthController, CadeteController, CursoController,
    DashboardController, EquipeController, HomeController, InstitucionalController, OrientacaoController,
    PainelController, ProjetoController};

return [
    // Portal institucional (público)
    ''                     => [[HomeController::class, 'index'], null],
    'institucional'        => [[InstitucionalController::class, 'index'], null],
    'cursos'               => [[CursoController::class, 'index'], null],
    'cursos.ver'           => [[CursoController::class, 'ver'], null],
    'orientacao'           => [[OrientacaoController::class, 'index'], null],
    'orientacao.resultado' => [null, [OrientacaoController::class, 'resultado']],

    // Autenticação
    'login'                => [[AuthController::class, 'loginForm'], [AuthController::class, 'login']],
    'registro'             => [[AuthController::class, 'registroForm'], [AuthController::class, 'registro']],
    'logout'               => [null, [AuthController::class, 'logout']],

    // Campus Digital
    'painel'               => [[PainelController::class, 'index'], null],
    'perfil'               => [[PainelController::class, 'perfilForm'], [PainelController::class, 'perfil']],
    'dashboard'            => [[DashboardController::class, 'index'], null],
    'dashboard.disciplina' => [[DashboardController::class, 'disciplina'], null],

    // CRUD 1 — Cadetes
    'cadetes'              => [[CadeteController::class, 'index'], null],
    'cadetes.ver'          => [[CadeteController::class, 'ver'], null],
    'cadetes.novo'         => [[CadeteController::class, 'novoForm'], [CadeteController::class, 'criar']],
    'cadetes.editar'       => [[CadeteController::class, 'editarForm'], [CadeteController::class, 'atualizar']],
    'cadetes.situacao'     => [null, [CadeteController::class, 'situacao']],
    'cadetes.excluir'      => [[CadeteController::class, 'excluirForm'], [CadeteController::class, 'excluir']],

    // CRUD 2 — Cursos Superiores
    'cursos.form'          => [[CursoController::class, 'form'], null],
    'cursos.salvar'        => [null, [CursoController::class, 'salvar']],
    'cursos.excluir'       => [[CursoController::class, 'excluirForm'], [CursoController::class, 'excluir']],

    // CRUD 3 — Equipe institucional
    'equipe'               => [[EquipeController::class, 'index'], null],
    'equipe.form'          => [[EquipeController::class, 'form'], null],
    'equipe.salvar'        => [null, [EquipeController::class, 'salvar']],
    'equipe.excluir'       => [[EquipeController::class, 'excluirForm'], [EquipeController::class, 'excluir']],

    // Acadêmico, calendário e projetos
    'academico'            => [[AcademicoController::class, 'index'], null],
    'academico.matricular' => [null, [AcademicoController::class, 'matricular']],
    'academico.lancar'     => [null, [AcademicoController::class, 'lancar']],
    'agenda'               => [[AgendaController::class, 'index'], null],
    'agenda.form'          => [[AgendaController::class, 'form'], null],
    'agenda.salvar'        => [null, [AgendaController::class, 'salvar']],
    'agenda.excluir'       => [null, [AgendaController::class, 'excluir']],
    'projetos'             => [[ProjetoController::class, 'index'], null],
    'projetos.form'        => [[ProjetoController::class, 'form'], null],
    'projetos.salvar'      => [null, [ProjetoController::class, 'salvar']],
    'projetos.excluir'     => [null, [ProjetoController::class, 'excluir']],
    'projetos.inscrever'   => [null, [ProjetoController::class, 'inscrever']],
];
