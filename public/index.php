<?php
/**
 * FPIM — controlador frontal. Toda página dinâmica passa por aqui: index.php?r=<rota>
 *
 * Fluxo: navegador → public/index.php (cabeçalhos, sessão) → Router (rota, método, CSRF)
 *        → Controller (Auth/Policy, validação) → Service/Model (PDO preparado) → MySQL
 *        → View (HTML escapado) → navegador.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Router, Session, View};

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

Session::iniciar();

try {
    $rota = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
    (new Router(require FPIM_APP . '/config/rotas.php'))->despachar($rota, strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'));
} catch (\PDOException $e) {
    // Mensagem técnica só no log privado; a tela nunca mostra SQL, caminho ou senha.
    error_log('[FPIM] Banco: ' . $e->getMessage());
    if (!headers_sent()) http_response_code(500);
    View::render('erros/500', ['titulo' => 'Erro', 'detalhe' => config('app.ambiente') !== 'producao'
        ? 'Falha de banco de dados: verifique app/config/config.local.php e se o MySQL está ativo.' : null], 500);
} catch (\Throwable $e) {
    error_log('[FPIM] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    View::render('erros/500', ['titulo' => 'Erro', 'detalhe' => null], 500);
}



// & "C:\xampp\php\php.exe" -S localhost:8000   --- utilizar para rodar o servidor embutido do PHP (localhost:8000) no Windows 10/11, se não houver Apache/Nginx.
