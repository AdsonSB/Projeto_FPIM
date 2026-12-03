<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

/** Calendário acadêmico (aulas, provas, eventos, prazos). */
final class Agenda extends Model
{
    public const TIPOS = ['aula', 'prova', 'evento', 'prazo'];

    public static function proximos(int $limite = 20): array
    {
        return self::todos('SELECT * FROM agenda_academica WHERE COALESCE(fim, inicio) >= NOW() ORDER BY inicio ASC LIMIT ?', [max(1, min(100, $limite))]);
    }

    /** Gestão vê também datas passadas para corrigir ou remover. */
    public static function paraGestao(int $limite = 100): array
    {
        return self::todos('SELECT * FROM agenda_academica ORDER BY inicio DESC LIMIT ?', [max(1, min(200, $limite))]);
    }

    public static function buscar(int $id): ?array
    {
        return self::um('SELECT * FROM agenda_academica WHERE id = ?', [$id]);
    }

    public static function inserir(array $d, int $ator): int
    {
        self::executar('INSERT INTO agenda_academica (titulo, descricao, tipo, inicio, fim, criado_por) VALUES (?,?,?,?,?,?)',
            [$d['titulo'], $d['descricao'], $d['tipo'], $d['inicio'], $d['fim'], $ator]);
        return self::ultimoId();
    }

    public static function atualizar(int $id, array $d): int
    {
        return self::executar('UPDATE agenda_academica SET titulo = ?, descricao = ?, tipo = ?, inicio = ?, fim = ? WHERE id = ?',
            [$d['titulo'], $d['descricao'], $d['tipo'], $d['inicio'], $d['fim'], $id]);
    }

    public static function excluir(int $id): int
    {
        return self::executar('DELETE FROM agenda_academica WHERE id = ?', [$id]);
    }
}
