<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Curso, Escola, Usuario, VinculoFuncional};

/** Página institucional (requisito 2 do enunciado): história, missão, visão, valores, escolas, cursos e docentes do banco. */
final class InstitucionalController extends Controller
{
    public function index(): void
    {
        $porEscola = [];
        foreach (Curso::ativos() as $c) $porEscola[(int)$c['escola_id']][] = $c;
        $docentes = array_slice(Usuario::ativosDoPerfil('professor', 8), 0, 8);
        $this->render('institucional/index', [
            'titulo' => 'Conheça a FPIM', 'escolas' => Escola::todas(), 'cursosPorEscola' => $porEscola,
            'docentes' => $docentes, 'vinculos' => VinculoFuncional::porUsuarios(array_column($docentes, 'id')),
        ]);
    }
}
