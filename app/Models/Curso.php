<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Model, Paginacao};

/** CRUD 2 — Cursos Superiores (entidade independente de usuários). */
final class Curso extends Model
{
    public const ORDENS = [
        'nome'      => 'c.nome ASC',
        'nome_desc' => 'c.nome DESC',
        'recentes'  => 'c.criado_em DESC, c.id DESC',
        'antigos'   => 'c.criado_em ASC, c.id ASC',
        'escola'    => 'e.ordem ASC, c.nome ASC',
        'codigo'    => 'c.codigo ASC',
    ];

    public static function ativos(): array
    {
        return self::todos('SELECT c.*, e.nome AS escola_nome FROM cursos c JOIN escolas e ON e.id = c.escola_id
            WHERE c.ativo = 1 ORDER BY e.ordem, c.nome');
    }


    public static function buscar(int $id): ?array
    {
        return self::um('SELECT c.*, e.nome AS escola_nome,
              (SELECT COUNT(*) FROM disciplinas d WHERE d.curso_id = c.id) AS total_disciplinas,
              (SELECT COUNT(*) FROM preferencias_curso p WHERE p.curso_id = c.id) AS total_interessados
            FROM cursos c JOIN escolas e ON e.id = c.escola_id WHERE c.id = ?', [$id]);
    }

    public static function codigoExiste(string $codigo, ?int $ignorarId = null): bool
    {
        return (bool)self::valor('SELECT 1 FROM cursos WHERE codigo = ?' . ($ignorarId ? ' AND id <> ?' : ''),
            $ignorarId ? [$codigo, $ignorarId] : [$codigo]);
    }

    /**
     * SELECT com LIKE (nome/código), filtro por escola e status, ordenação e paginação.
     * $somenteAtivos é forçado pelo controller para visitantes (catálogo público).
     */
    public static function listar(array $f, Paginacao $pg, bool $somenteAtivos): array
    {
        $where = ['1=1']; $p = [];
        if (($f['q'] ?? '') !== '') { $where[] = '(c.nome ILIKE ? OR c.codigo ILIKE ?)'; $p[] = self::like($f['q']); $p[] = self::like($f['q']); }
        if (!empty($f['escola'])) { $where[] = 'c.escola_id = ?'; $p[] = (int)$f['escola']; }
        if ($somenteAtivos) $where[] = 'c.ativo = 1';
        elseif (($f['status'] ?? '') !== '') { $where[] = 'c.ativo = ?'; $p[] = $f['status'] === 'ativo' ? 1 : 0; }
        $ordem = (self::ORDENS[$f['ordem'] ?? 'nome'] ?? self::ORDENS['nome']) . ', c.id ASC';
        return self::paginar('c.*, e.nome AS escola_nome', 'FROM cursos c JOIN escolas e ON e.id = c.escola_id WHERE ' . implode(' AND ', $where), $p, $ordem, $pg);
    }

    public static function inserir(array $d): int
    {
        self::executar('INSERT INTO cursos (codigo, nome, escola_id, descricao, semestres, ativo) VALUES (?,?,?,?,?,?)',
            [$d['codigo'], $d['nome'], $d['escola_id'], $d['descricao'], $d['semestres'], $d['ativo']]);
        return self::ultimoId();
    }

    public static function atualizar(int $id, array $d): int
    {
        return self::executar('UPDATE cursos SET codigo = ?, nome = ?, escola_id = ?, descricao = ?, semestres = ?, ativo = ? WHERE id = ?',
            [$d['codigo'], $d['nome'], $d['escola_id'], $d['descricao'], $d['semestres'], $d['ativo'], $id]);
    }

    /** DELETE físico; FK RESTRICT bloqueia se houver disciplinas ou preferências vinculadas. */
    public static function excluir(int $id): int
    {
        return self::executar('DELETE FROM cursos WHERE id = ?', [$id]);
    }

    /** Destaques da homepage: alguns cursos ativos, um por escola, em ordem editorial estável. */
    public static function destaques(int $limite = 8): array
    {
        return self::todos('SELECT c.id, c.codigo, c.nome, c.descricao, c.semestres, e.nome AS escola_nome
            FROM cursos c JOIN escolas e ON e.id = c.escola_id
            WHERE c.ativo = 1 AND c.id = (SELECT MIN(c2.id) FROM cursos c2 WHERE c2.escola_id = c.escola_id AND c2.ativo = 1)
            ORDER BY e.ordem LIMIT ?', [$limite]);
    }

    /** Curso de interesse informado no pré-cadastro (preferência, NÃO matrícula). */
    public static function preferenciaDoCadete(int $usuarioId): ?array
    {
        return self::um('SELECT c.id, c.nome, c.codigo, p.origem FROM preferencias_curso p JOIN cursos c ON c.id = p.curso_id WHERE p.usuario_id = ?', [$usuarioId]);
    }

    public static function contarAtivos(): int
    {
        return (int)self::valor('SELECT COUNT(*) FROM cursos WHERE ativo = 1');
    }
}
