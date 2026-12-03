<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Renderização de templates (app/Views). Os templates só apresentam dados já preparados pelo
 * controller e escapam toda saída com e() (htmlspecialchars). A homepage aprovada não usa este
 * layout: HomeController inclui Views/home/home.php diretamente.
 */
final class View
{
    /** Renderiza app/Views/{nome}.php dentro do layout do painel. */
    public static function render(string $nome, array $dados = [], int $status = 200, string $layout = 'layout/painel'): void
    {
        http_response_code($status);
        extract($dados, EXTR_SKIP);
        ob_start();
        require FPIM_APP . '/Views/' . $nome . '.php';
        $conteudo = ob_get_clean();
        require FPIM_APP . '/Views/' . $layout . '.php';
    }
}
