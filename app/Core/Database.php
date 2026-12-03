<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use RuntimeException;

/** Conexão PDO PostgreSQL server-side; não expõe credenciais ao navegador. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) return self::$pdo;
        if (!extension_loaded('pdo_pgsql')) {
            throw new RuntimeException('Extensão pdo_pgsql ausente. Habilite no php.ini do PHP usado no terminal/Apache.');
        }
        $c = config('db');
        foreach (['host', 'usuario', 'senha'] as $campo) {
            if (!isset($c[$campo]) || trim((string)$c[$campo]) === '') {
                throw new RuntimeException('Credencial de conexão PostgreSQL ausente: db.' . $campo . ' (use config.local.php).');
            }
        }
        $schema = (string)($c['schema'] ?? 'fpim');
        if (!preg_match('/^[a-z][a-z0-9_]{0,62}$/', $schema)) {
            throw new RuntimeException('Nome de schema inválido.');
        }
        $ssl = (string)($c['sslmode'] ?? 'require');
        if (!in_array($ssl, ['require', 'verify-ca', 'verify-full'], true)) {
            throw new RuntimeException('Modo SSL inválido: nunca desabilite TLS.');
        }
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $c['host'], (int)$c['porta'], $c['nome'], $ssl);
        if (!empty($c['sslrootcert'])) $dsn .= ';sslrootcert=' . $c['sslrootcert'];
        self::$pdo = new PDO($dsn, $c['usuario'], $c['senha'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        // O schema fpim não é exposto na Data API; o PHP aplica autorização no servidor.
        $st = self::$pdo->prepare("SELECT set_config('search_path', ?, false)");
        $st->execute([$schema . ',public']);
        $st = self::$pdo->prepare("SELECT set_config('TimeZone', ?, false)");
        $st->execute([config('app.fuso')]);
        return self::$pdo;
    }
}
