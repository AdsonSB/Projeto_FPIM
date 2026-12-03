<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller};
use App\Models\Curso;

/**
 * Homepage aprovada (v3). O controller só reúne DADOS; o HTML está em Views/home/home.php,
 * com quatro pontos dinâmicos explícitos (antes eram substituições de texto com str_replace,
 * frágeis a qualquer espaço alterado no HTML).
 * Se o banco estiver indisponível, a homepage continua sendo exibida sem a seção de cursos.
 */
final class HomeController extends Controller
{
    public function index(): void
    {
        $dados = [
            '__u'           => Auth::usuario(),
            '__rota'        => '',
            '__navHome'     => true,
            'destinoPortal' => Auth::verificado() ? url('painel') : url('login'),
            'cursos'        => [],
            'totalCursos'   => 0,
        ];
        try {
            $dados['cursos'] = Curso::destaques(8);
            $dados['totalCursos'] = Curso::contarAtivos();
        } catch (\PDOException $e) {
            error_log('[FPIM] Home sem cursos (banco indisponível): ' . $e->getMessage());
        }
        header('Content-Type: text/html; charset=utf-8');
        extract($dados, EXTR_SKIP);
        require FPIM_APP . '/Views/home/home.php';
    }
}
