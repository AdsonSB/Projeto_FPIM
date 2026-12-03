<?php
declare(strict_types=1);

/** Configuração por caminho "secao.chave". */
function config(string $caminho, mixed $padrao = null): mixed
{
    $v = $GLOBALS['FPIM_CONFIG'];
    foreach (explode('.', $caminho) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $padrao;
        $v = $v[$p];
    }
    return $v;
}

/** Escapa saída HTML (proteção contra XSS). Use em TODO dado exibido. */
function e(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL de uma rota: url('cadetes', ['pagina'=>2]) → index.php?r=cadetes&pagina=2 */
function url(string $rota = '', array $params = []): string
{
    $q = $rota === '' ? $params : ['r' => $rota] + $params;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

function redirecionar(string $rota, array $params = []): never
{
    header('Location: ' . url($rota, $params), true, 303);
    exit;
}

function flash(string $tipo, string $msg): void
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Mensagem de erro de um campo (já escapada), associada por id para aria-describedby. */
function erro_campo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<span class="erro-campo" id="err-' . e($campo) . '">' . e($erros[$campo]) . '</span>' : '';
}

/** Atributos ARIA de campo inválido. */
function aria_invalido(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' aria-invalid="true" aria-describedby="err-' . e($campo) . '"' : '';
}

/** Formata número decimal no padrão brasileiro; null vira travessão. */
function num(mixed $v, int $casas = 1): string
{
    return $v === null || $v === '' ? '—' : number_format((float)$v, $casas, ',', '.');
}
