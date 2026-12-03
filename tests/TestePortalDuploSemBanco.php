<?php
/** Testes sem MySQL — login visual por perfil, sem autorizar pela interface. */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
use App\Controllers\AuthController;

$casos = [
    ['cadete', 'cadete', true],
    ['cadete', 'institucional', false],
    ['professor', 'institucional', true],
    ['diretoria', 'institucional', true],
    ['admin', 'institucional', true],
    ['funcionario', 'institucional', true],
    ['funcionario', 'cadete', false],
    ['diretoria', 'cadete', false],
    ['admin', 'cadete', false],
    ['qualquer', 'institucional', false],
    ['admin', 'invalido', false],
];
foreach ($casos as [$perfil, $portal, $esperado]) {
    $real = AuthController::pertenceAoPortal($perfil, $portal);
    if ($real !== $esperado) {
        fwrite(STDERR, "ERRO: perfil=$perfil portal=$portal\n"); exit(1);
    }
}
echo count($casos) . " testes de perfis dos portais aprovados.\n";
