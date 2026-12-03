<?php
declare(strict_types=1);
namespace App\Core;

/** Token CSRF por sessão, conferido em toda requisição POST. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }

    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function validar(): bool
    {
        $enviado = $_POST['_csrf'] ?? '';
        return is_string($enviado) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $enviado);
    }
}
