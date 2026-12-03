<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Base dos Controllers: respostas padronizadas de erro e atalho de renderização.
 * Os controllers ficam responsáveis apenas por: autorizar → ler/validar → delegar → responder.
 */
abstract class Controller
{
    protected function render(string $view, array $dados = [], int $status = 200): void
    {
        View::render($view, $dados, $status);
    }

    /** 404 sem revelar se o registro existe para outro perfil (evita enumeração). */
    protected function naoEncontrado(string $titulo = 'Não encontrado'): never
    {
        View::render('erros/404', ['titulo' => $titulo], 404);
        exit;
    }

    protected function negar(string $titulo = 'Acesso negado'): never
    {
        View::render('erros/403', ['titulo' => $titulo], 403);
        exit;
    }

    /** POST/Redirect/GET com mensagem flash. */
    protected function voltar(string $rota, string $tipo, string $mensagem, array $params = []): never
    {
        flash($tipo, $mensagem);
        redirecionar($rota, $params);
    }
}
