<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Paginacao, Request};
use App\Models\{Academico, Curso, Desempenho, Escola};
use App\Policies\Permissoes;

/**
 * Dashboard de Monitoramento de Notas — exclusivo da diretoria (e da administração).
 * Somente leitura: indicadores agregados calculados no PostgreSQL, filtros por período/Escola/curso,
 * lista paginada de cadetes que exigem acompanhamento e detalhamento por disciplina.
 */
final class DashboardController extends Controller
{
    /** Filtros validados (período no formato AAAA/S, IDs inteiros existentes). */
    private function filtros(): array
    {
        $periodos = Academico::periodos();
        $escola = Request::inteiro('escola', 0, 0, 255);
        $curso = Request::inteiro('curso', 0, 0);
        return [
            'periodo' => Request::opcao('periodo', $periodos, ''),
            'escola'  => Escola::existe($escola) ? $escola : 0,
            'curso'   => $curso,
            'q'       => Request::texto('q', 80),
            'ordem'   => Request::opcao('ordem', array_keys(Desempenho::ORDENS_RISCO), 'media'),
        ];
    }

    public function index(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('dashboard.notas'));
        $f = $this->filtros();
        $pg = Paginacao::daRequisicao([10, 20, 50], 10);
        $risco = Desempenho::cadetesEmRisco($f, $pg);
        $this->render('dashboard/index', [
            'titulo' => 'Dashboard Acadêmico', 'u' => $u, 'f' => $f, 'pg' => $pg,
            'kpi' => Desempenho::indicadores($f),
            'escolasAgg' => Desempenho::porEscola($f),
            'cursos' => Desempenho::porCurso($f),
            'disciplinas' => Desempenho::porDisciplina($f),
            'distribuicao' => Desempenho::distribuicao($f),
            'risco' => $risco['itens'],
            'periodos' => Academico::periodos(), 'escolas' => Escola::todas(), 'listaCursos' => Curso::ativos(),
        ]);
    }

    /** Detalhe de uma disciplina: matrículas, notas, frequência e situação de cada cadete. */
    public function disciplina(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('dashboard.notas'));
        $d = Desempenho::disciplina(Request::id()) ?? $this->naoEncontrado('Disciplina não encontrada');
        $f = $this->filtros();
        $this->render('dashboard/disciplina', ['titulo' => $d['nome'], 'u' => $u, 'd' => $d, 'f' => $f,
            'itens' => Desempenho::matriculasDaDisciplina((int)$d['id'], ['periodo' => $f['periodo']])]);
    }
}
