<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Paginacao, Request};
use App\Models\{Academico, Auditoria, Usuario};
use App\Policies\Permissoes;

/**
 * Diário acadêmico. Gestão (diretoria/admin) vê e matricula; professor vê e lança
 * SOMENTE as matrículas atribuídas a ele — o escopo vem da sessão, nunca da URL/POST.
 */
final class AcademicoController extends Controller
{
    /** null = gestão (sem recorte); int = professor (recorte por docente_id). */
    private function escopo(array $ator): ?int
    {
        return $ator['perfil'] === 'professor' ? (int)$ator['id'] : null;
    }

    public function index(): void
    {
        $ator = Auth::exigir(...Permissoes::perfis('academico.ver'));
        $docente = $this->escopo($ator);
        $f = [
            'periodo'    => preg_match(Academico::PERIODO_REGEX, $p = Request::texto('periodo', 7)) ? $p : '',
            'disciplina' => Request::inteiro('disciplina', 0, 0),
            'q'          => Request::texto('q', 80),
        ];
        $pg = Paginacao::daRequisicao([20, 50], 20);
        $r = Academico::diario($docente, $f, $pg);
        $gestor = Permissoes::pode('academico.matricular', $ator);
        $this->render('academico/index', [
            'titulo' => 'Diário acadêmico', 'u' => $ator, 'itens' => $r['itens'], 'pg' => $pg, 'f' => $f, 'gestor' => $gestor,
            'periodos' => Academico::periodos(), 'filtroDisciplinas' => Academico::disciplinasDoDocente($docente),
            'cadetes' => $gestor ? Usuario::ativosDoPerfil('cadete') : [],
            'docentes' => $gestor ? Usuario::ativosDoPerfil('professor') : [],
            'disciplinas' => $gestor ? Academico::disciplinasAtivas() : [],
        ]);
    }

    /** Cria matrícula cadete × disciplina × docente × período (AAAA/S). */
    public function matricular(): void
    {
        $ator = Auth::exigir(...Permissoes::perfis('academico.matricular'));
        $cadete = Usuario::buscarComPerfil(Request::inteiro('cadete_id', 0, 1), ['cadete']);
        $docente = Usuario::buscarComPerfil(Request::inteiro('docente_id', 0, 1), ['professor']);
        $disciplina = Request::inteiro('disciplina_id', 0, 1);
        $periodo = Request::texto('periodo_letivo', 7);
        if (!$cadete || $cadete['situacao'] !== 'ativo' || !$docente || $docente['situacao'] !== 'ativo'
            || !preg_match(Academico::PERIODO_REGEX, $periodo) || !Academico::disciplinaAtiva($disciplina)) {
            $this->voltar('academico', 'erro', 'Cadete ativo, docente ativo, disciplina ativa e período no formato AAAA/1 ou AAAA/2 são obrigatórios.');
        }
        try {
            $id = Academico::matricular((int)$cadete['id'], $disciplina, (int)$docente['id'], $periodo);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;
            $this->voltar('academico', 'erro', 'Este cadete já está matriculado nesta disciplina neste período.');
        }
        Auditoria::registrar((int)$ator['id'], 'matriculou_disciplina', 'matricula', $id, ['cadete' => (int)$cadete['id'], 'disciplina' => $disciplina, 'periodo' => $periodo]);
        $this->voltar('academico', 'sucesso', 'Matrícula em disciplina registrada.');
    }

    /** Nota 0–10 (vazia = ainda não avaliado), faltas ≥ 0 e faltas ≤ aulas dadas. */
    public function lancar(): void
    {
        $ator = Auth::exigir(...Permissoes::perfis('academico.lancar'));
        $id = Request::id();
        $notaTxt = str_replace(',', '.', Request::texto('nota', 6));
        $faltas = Request::inteiro('faltas', -1, 0, 1000);
        $aulas = Request::inteiro('aulas_dadas', -1, 0, 1000);
        $notaOk = $notaTxt === '' || (preg_match('/^\d{1,2}(\.\d{1,2})?$/', $notaTxt) && (float)$notaTxt <= 10);
        if ($id <= 0 || !$notaOk || $faltas < 0 || $aulas < 0 || $faltas > $aulas) {
            $this->voltar('academico', 'erro', 'Informe nota de 0 a 10, faltas não negativas e faltas menores ou iguais às aulas dadas.');
        }
        if (!Academico::lancar($id, $this->escopo($ator), $notaTxt === '' ? null : $notaTxt, $faltas, $aulas)) {
            $this->voltar('academico', 'erro', 'Registro não encontrado ou não atribuído ao seu perfil.');
        }
        Auditoria::registrar((int)$ator['id'], 'lancou_avaliacao', 'matricula', $id, ['nota' => $notaTxt === '' ? null : $notaTxt, 'faltas' => $faltas, 'aulas' => $aulas]);
        $this->voltar('academico', 'sucesso', 'Avaliação e frequência registradas.');
    }
}
