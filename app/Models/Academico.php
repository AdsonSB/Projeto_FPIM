<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Model, Paginacao};

/**
 * Matrículas em disciplinas, notas e frequência (modelo agregado inicial:
 * uma nota 0–10 e faltas/aulas dadas por matrícula — ver docs sobre a evolução teórica/prática).
 * Escopo: o controller passa $docenteId para professores; o SQL filtra por docente_id.
 */
final class Academico extends Model
{
    public const PERIODO_REGEX = '/^20\d{2}\/[12]$/';

    public static function disciplinasDoCadete(int $cadeteId): array
    {
        return self::todos('SELECT m.id, m.periodo_letivo, m.nota, m.faltas, m.aulas_dadas,
                d.nome AS disciplina, d.codigo, c.nome AS curso, u.nome_completo AS docente
            FROM matriculas_disciplinas m
            JOIN disciplinas d ON d.id = m.disciplina_id JOIN cursos c ON c.id = d.curso_id
            LEFT JOIN usuarios u ON u.id = m.docente_id
            WHERE m.cadete_id = ? ORDER BY m.periodo_letivo DESC, d.nome', [$cadeteId]);
    }

    /** Diário: matrículas (todas para gestão; só as atribuídas para o professor), com filtros e paginação. */
    public static function diario(?int $docenteId, array $f, Paginacao $pg): array
    {
        $where = ['1=1']; $p = [];
        if ($docenteId !== null) { $where[] = 'm.docente_id = ?'; $p[] = $docenteId; }
        if (!empty($f['periodo'])) { $where[] = 'm.periodo_letivo = ?'; $p[] = $f['periodo']; }
        if (!empty($f['disciplina'])) { $where[] = 'm.disciplina_id = ?'; $p[] = (int)$f['disciplina']; }
        if (($f['q'] ?? '') !== '') { $where[] = 'c.nome_completo ILIKE ?'; $p[] = self::like($f['q']); }
        return self::paginar('m.*, c.nome_completo AS cadete, c.matricula, d.nome AS disciplina, d.codigo, p.nome_completo AS professor',
            'FROM matriculas_disciplinas m JOIN usuarios c ON c.id = m.cadete_id JOIN disciplinas d ON d.id = m.disciplina_id
             LEFT JOIN usuarios p ON p.id = m.docente_id WHERE ' . implode(' AND ', $where), $p, 'd.nome ASC, c.nome_completo ASC, m.id ASC', $pg);
    }

    public static function contarDoDocente(int $docenteId): int
    {
        return (int)self::valor('SELECT COUNT(*) FROM matriculas_disciplinas WHERE docente_id = ?', [$docenteId]);
    }

    /** Disciplinas em que o docente tem matrículas atribuídas (filtro do diário). */
    public static function disciplinasDoDocente(?int $docenteId): array
    {
        if ($docenteId === null) return self::disciplinasAtivas();
        return self::todos('SELECT DISTINCT d.id, d.nome, c.nome AS curso FROM matriculas_disciplinas m
            JOIN disciplinas d ON d.id = m.disciplina_id JOIN cursos c ON c.id = d.curso_id WHERE m.docente_id = ? ORDER BY d.nome', [$docenteId]);
    }

    public static function periodos(): array
    {
        return array_column(self::todos('SELECT DISTINCT periodo_letivo FROM matriculas_disciplinas ORDER BY periodo_letivo DESC'), 'periodo_letivo');
    }

    public static function resumoDoCadete(int $id): array
    {
        return self::um('SELECT COUNT(*) AS disciplinas, ROUND(AVG(nota), 2) AS media, SUM(faltas) AS faltas, SUM(aulas_dadas) AS aulas
            FROM matriculas_disciplinas WHERE cadete_id = ?', [$id]) ?? [];
    }

    /** Posição do cadete no ranking por média, sem expor notas de terceiros. */
    public static function posicao(int $id): array
    {
        $medias = self::todos("SELECT m.cadete_id, AVG(m.nota) AS media FROM matriculas_disciplinas m
            JOIN usuarios u ON u.id = m.cadete_id
            WHERE m.nota IS NOT NULL AND u.perfil = 'cadete' AND u.situacao = 'ativo'
            GROUP BY m.cadete_id ORDER BY media DESC, m.cadete_id ASC");
        foreach ($medias as $i => $r) if ((int)$r['cadete_id'] === $id) return ['posicao' => $i + 1, 'participantes' => count($medias)];
        return ['posicao' => null, 'participantes' => count($medias)];
    }

    public static function disciplinasAtivas(): array
    {
        return self::todos('SELECT d.id, d.nome, c.nome AS curso FROM disciplinas d JOIN cursos c ON c.id = d.curso_id WHERE d.ativa = 1 ORDER BY c.nome, d.nome');
    }

    public static function disciplinaAtiva(int $id): bool
    {
        return (bool)self::valor('SELECT 1 FROM disciplinas WHERE id = ? AND ativa = 1', [$id]);
    }

    public static function matricular(int $cadete, int $disciplina, int $docente, string $periodo): int
    {
        self::executar('INSERT INTO matriculas_disciplinas (cadete_id, disciplina_id, docente_id, periodo_letivo) VALUES (?,?,?,?)',
            [$cadete, $disciplina, $docente, $periodo]);
        return self::ultimoId();
    }

    /**
     * Lança nota/frequência. Para professor, o WHERE inclui docente_id: um ID forjado de outra
     * turma não altera nenhuma linha. Devolve false se o registro não existe no escopo do ator.
     */
    public static function lancar(int $id, ?int $docente, ?string $nota, int $faltas, int $aulas): bool
    {
        $escopo = $docente !== null ? ' AND docente_id = ?' : '';
        $existe = (bool)self::valor('SELECT 1 FROM matriculas_disciplinas WHERE id = ?' . $escopo, $docente !== null ? [$id, $docente] : [$id]);
        if (!$existe) return false;
        self::executar('UPDATE matriculas_disciplinas SET nota = ?, faltas = ?, aulas_dadas = ? WHERE id = ?' . $escopo,
            $docente !== null ? [$nota, $faltas, $aulas, $id, $docente] : [$nota, $faltas, $aulas, $id]);
        return true;
    }
}
