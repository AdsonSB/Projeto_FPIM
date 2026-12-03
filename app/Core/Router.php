<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Roteador mínimo por parâmetro ?r= (funciona no XAMPP sem mod_rewrite).
 * O mapa de rotas fica em app/config/rotas.php. Aqui ficam as regras globais:
 * 404 para rota desconhecida, 405 para método não aceito e CSRF em todo POST.
 */
final class Router
{
    /** @param array<string, array{0: ?array, 1: ?array}> $rotas */
    public function __construct(private readonly array $rotas) {}

    public function despachar(string $rota, string $metodo): void
    {
        if (!array_key_exists($rota, $this->rotas)) {
            View::render('erros/404', ['titulo' => 'Página não encontrada'], 404);
            return;
        }
        [$get, $post] = $this->rotas[$rota];
        $alvo = match ($metodo) { 'GET', 'HEAD' => $get, 'POST' => $post, default => null };
        if ($alvo === null) {
            header('Allow: ' . implode(', ', array_filter([$get ? 'GET' : null, $post ? 'POST' : null])));
            View::render('erros/405', ['titulo' => 'Método não permitido'], 405);
            return;
        }
        if ($metodo === 'POST' && !Csrf::validar()) {
            View::render('erros/419', ['titulo' => 'Sessão expirada'], 403);
            return;
        }
        [$classe, $acao] = $alvo;
        (new $classe())->$acao();
    }
}
