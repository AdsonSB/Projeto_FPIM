<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

/** As oito Escolas Superiores oficiais (tabela de referência, somente leitura pela aplicação). */
final class Escola extends Model
{
    private static ?array $cache = null;

    public static function todas(): array
    {
        return self::$cache ??= self::todos('SELECT id, slug, nome, grupo FROM escolas ORDER BY ordem');
    }

    /** @return int[] */
    public static function ids(): array
    {
        return array_map('intval', array_column(self::todas(), 'id'));
    }

    public static function existe(int $id): bool
    {
        return in_array($id, self::ids(), true);
    }
}
