<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Leitura tipada da entrada HTTP. Nunca devolve arrays onde se espera texto,
 * e converte números com limites — primeira barreira antes do Validator.
 */
final class Request
{
    public static function metodo(): string
    {
        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    /** Texto aparado (GET ou POST conforme a origem), limitado em tamanho. */
    public static function texto(string $chave, int $max = 255, ?array $origem = null): string
    {
        $v = ($origem ?? self::origem())[$chave] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
    }

    /** Inteiro validado dentro de [min,max]; fora disso devolve o padrão. */
    public static function inteiro(string $chave, int $padrao = 0, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX, ?array $origem = null): int
    {
        $v = ($origem ?? self::origem())[$chave] ?? null;
        if (!is_string($v) && !is_int($v)) return $padrao;
        $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $n === false ? $padrao : $n;
    }

    /** Valor dentro de uma lista branca, ou o padrão. */
    public static function opcao(string $chave, array $permitidas, string $padrao = '', ?array $origem = null): string
    {
        $v = ($origem ?? self::origem())[$chave] ?? '';
        return is_string($v) && in_array($v, $permitidas, true) ? $v : $padrao;
    }

    /** ID positivo vindo de GET ou POST (0 quando ausente/inválido). */
    public static function id(string $chave = 'id'): int
    {
        $v = $_POST[$chave] ?? $_GET[$chave] ?? null;
        return is_string($v) && ctype_digit($v) && strlen($v) < 10 ? (int)$v : 0;
    }

    private static function origem(): array
    {
        return self::metodo() === 'POST' ? $_POST : $_GET;
    }
}
