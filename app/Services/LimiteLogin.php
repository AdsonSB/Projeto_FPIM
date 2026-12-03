<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Bloqueio temporário contra força bruta: N falhas por conta OU por IP dentro da janela. */
final class LimiteLogin
{
    public static function bloqueado(string $chave, string $ip): bool
    {
        $max = (int)config('seguranca.login_max_tentativas');
        $jan = (int)config('seguranca.login_janela_seg');
        $st = Database::pdo()->prepare('SELECT
              (SELECT COUNT(*) FROM login_tentativas WHERE chave = ? AND sucesso = 0 AND criado_em > NOW() - (?::integer * INTERVAL \'1 second\')),
              (SELECT COUNT(*) FROM login_tentativas WHERE ip = ? AND sucesso = 0 AND criado_em > NOW() - (?::integer * INTERVAL \'1 second\'))');
        $st->execute([$chave, $jan, $ip, $jan]);
        [$porConta, $porIp] = $st->fetch(\PDO::FETCH_NUM);
        return $porConta >= $max || $porIp >= $max * 4;   // IP compartilhado (evento) tolera mais falhas
    }

    public static function registrar(string $chave, string $ip, bool $sucesso): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO login_tentativas (chave, ip, sucesso) VALUES (?,?,?)')->execute([$chave, $ip, (int)$sucesso]);
        if ($sucesso) $pdo->prepare('DELETE FROM login_tentativas WHERE chave = ? AND sucesso = 0')->execute([$chave]);
    }
}
