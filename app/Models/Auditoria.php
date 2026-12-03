<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

/** Trilha de auditoria: quem fez o quê, em qual registro e quando. Nunca grava senhas. */
final class Auditoria extends Model
{
    public static function registrar(?int $ator, string $acao, string $alvoTipo, ?int $alvoId, array $detalhes = []): void
    {
        unset($detalhes['senha'], $detalhes['senha_confirmacao'], $detalhes['senha_hash']);
        self::executar('INSERT INTO auditoria (ator_id, acao, alvo_tipo, alvo_id, detalhes, ip) VALUES (?,?,?,?,?,?)', [
            $ator, $acao, $alvoTipo, $alvoId,
            $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? 'cli',
        ]);
    }

    public static function doAlvo(string $tipo, int $id, int $limite = 15): array
    {
        return self::todos('SELECT a.acao, a.detalhes, a.criado_em, u.usuario AS ator
            FROM auditoria a LEFT JOIN usuarios u ON u.id = a.ator_id
            WHERE a.alvo_tipo = ? AND a.alvo_id = ? ORDER BY a.id DESC LIMIT ?', [$tipo, $id, max(1, min(100, $limite))]);
    }
}
