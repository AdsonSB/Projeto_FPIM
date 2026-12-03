<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Model, Paginacao};

/**
 * Consultas agregadas do Dashboard de Monitoramento de Notas (diretoria/administração).
 *
 * Regra aplicada (documentada no regimento FPIM): aprovação exige média ≥ 8,0 E frequência ≥ 85%.
 * Frequência da matrícula = (aulas_dadas − faltas) / aulas_dadas. Matrícula sem nota ou sem aulas
 * registradas é "pendente de lançamento" — nunca contada como reprovação.
 * Todo cálculo é feito no PostgreSQL (COUNT/AVG/SUM), sem carregar tudo em memória.
 */
final class Desempenho extends Model
{
    public const MEDIA_MINIMA = 8.0;
    public const FREQUENCIA_MINIMA = 85.0;

    /** Expressões SQL fixas (não recebem entrada do usuário). */
    private const FREQ = 'CASE WHEN m.aulas_dadas > 0 THEN 100.0 * (m.aulas_dadas - m.faltas) / m.aulas_dadas END';
    private const SITUACAO = "CASE
        WHEN m.nota IS NULL OR m.aulas_dadas = 0 THEN 'pendente'
        WHEN 100.0 * (m.aulas_dadas - m.faltas) / m.aulas_dadas < 85 THEN 'frequencia'
        WHEN m.nota < 8 THEN 'media'
        ELSE 'aprovado' END";
    private const BASE = 'FROM matriculas_disciplinas m
        JOIN usuarios u ON u.id = m.cadete_id AND u.perfil = \'cadete\'
        JOIN disciplinas d ON d.id = m.disciplina_id
        JOIN cursos c ON c.id = d.curso_id
        JOIN escolas e ON e.id = c.escola_id
        LEFT JOIN usuarios p ON p.id = m.docente_id';

    public const ORDENS_RISCO = [
        'media'      => 'media ASC',
        'frequencia' => 'frequencia ASC',
        'nome'       => 'u.nome_completo ASC',
        'pendencias' => 'reprovacoes DESC, media ASC',
    ];

    /** WHERE comum aos filtros do painel (período, escola, curso). @return array{0:string,1:array} */
    private static function filtro(array $f): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['periodo'])) { $w[] = 'm.periodo_letivo = ?'; $p[] = $f['periodo']; }
        if (!empty($f['escola']))  { $w[] = 'c.escola_id = ?';      $p[] = (int)$f['escola']; }
        if (!empty($f['curso']))   { $w[] = 'c.id = ?';             $p[] = (int)$f['curso']; }
        return [' WHERE ' . implode(' AND ', $w), $p];
    }

    public static function indicadores(array $f): array
    {
        [$w, $p] = self::filtro($f);
        $r = self::um('SELECT COUNT(*) AS matriculas, COUNT(DISTINCT m.cadete_id) AS cadetes,
                ROUND(AVG(m.nota), 2) AS media,
                ROUND(100.0 * SUM(m.aulas_dadas - m.faltas) / NULLIF(SUM(m.aulas_dadas), 0), 1) AS frequencia,
                COUNT(*) FILTER (WHERE ' . self::SITUACAO . " = 'aprovado') AS aprovadas,
                COUNT(*) FILTER (WHERE " . self::SITUACAO . " = 'media') AS abaixo_media,
                COUNT(*) FILTER (WHERE " . self::SITUACAO . " = 'frequencia') AS abaixo_frequencia,
                COUNT(*) FILTER (WHERE " . self::SITUACAO . " = 'pendente') AS pendentes,
                COUNT(DISTINCT CASE WHEN " . self::SITUACAO . " IN ('media','frequencia') THEN m.cadete_id END) AS cadetes_risco
            " . self::BASE . $w, $p) ?? [];
        $avaliadas = (int)($r['matriculas'] ?? 0) - (int)($r['pendentes'] ?? 0);
        $r['taxa_aprovacao'] = $avaliadas > 0 ? round(100 * (int)$r['aprovadas'] / $avaliadas, 1) : null;
        $r['avaliadas'] = $avaliadas;
        return $r;
    }

    /** Agregado por Escola Superior (sempre as 8, inclusive sem matrículas). */
    public static function porEscola(array $f): array
    {
        $fe = $f; unset($fe['escola'], $fe['curso']);
        [$w, $p] = self::filtro($fe);
        $agg = self::todos('SELECT c.escola_id, COUNT(*) AS matriculas, ROUND(AVG(m.nota), 2) AS media,
                ROUND(100.0 * SUM(m.aulas_dadas - m.faltas) / NULLIF(SUM(m.aulas_dadas), 0), 1) AS frequencia,
                COUNT(*) FILTER (WHERE ' . self::SITUACAO . " = 'aprovado') AS aprovadas, COUNT(*) FILTER (WHERE " . self::SITUACAO . " <> 'pendente') AS avaliadas
            " . self::BASE . $w . ' GROUP BY c.escola_id', $p);
        $por = array_column($agg, null, 'escola_id');
        return array_map(fn($es) => ['id' => (int)$es['id'], 'nome' => $es['nome']] + ($por[$es['id']] ?? ['matriculas' => 0, 'media' => null, 'frequencia' => null, 'aprovadas' => 0, 'avaliadas' => 0]), Escola::todas());
    }

    public static function porCurso(array $f): array
    {
        [$w, $p] = self::filtro($f);
        return self::todos('SELECT c.id, c.codigo, c.nome, e.nome AS escola, COUNT(*) AS matriculas, COUNT(DISTINCT m.cadete_id) AS cadetes,
                ROUND(AVG(m.nota), 2) AS media, ROUND(100.0 * SUM(m.aulas_dadas - m.faltas) / NULLIF(SUM(m.aulas_dadas), 0), 1) AS frequencia,
                COUNT(*) FILTER (WHERE ' . self::SITUACAO . " = 'aprovado') AS aprovadas, COUNT(*) FILTER (WHERE " . self::SITUACAO . " <> 'pendente') AS avaliadas
            " . self::BASE . $w . ' GROUP BY c.id, c.codigo, c.nome, e.nome, e.ordem ORDER BY e.ordem, c.nome', $p);
    }

    public static function porDisciplina(array $f): array
    {
        [$w, $p] = self::filtro($f);
        return self::todos('SELECT d.id, d.codigo, d.nome, c.codigo AS curso, STRING_AGG(DISTINCT p.nome_completo, \', \') AS docentes,
                COUNT(*) AS matriculas, ROUND(AVG(m.nota), 2) AS media, MIN(m.nota) AS minima, MAX(m.nota) AS maxima,
                ROUND(100.0 * SUM(m.aulas_dadas - m.faltas) / NULLIF(SUM(m.aulas_dadas), 0), 1) AS frequencia,
                COUNT(*) FILTER (WHERE ' . self::SITUACAO . " = 'aprovado') AS aprovadas, COUNT(*) FILTER (WHERE " . self::SITUACAO . " = 'pendente') AS pendentes
            " . self::BASE . $w . ' GROUP BY d.id, d.codigo, d.nome, c.codigo ORDER BY AVG(m.nota) IS NULL, AVG(m.nota) ASC, d.nome', $p);
    }

    /** Histograma de notas em faixas fixas + matrículas sem nota. */
    public static function distribuicao(array $f): array
    {
        [$w, $p] = self::filtro($f);
        $r = self::um("SELECT COUNT(*) FILTER (WHERE m.nota IS NULL) AS sem_nota, COUNT(*) FILTER (WHERE m.nota < 4) AS f0, COUNT(*) FILTER (WHERE m.nota >= 4 AND m.nota < 6) AS f4,
                COUNT(*) FILTER (WHERE m.nota >= 6 AND m.nota < 7) AS f6, COUNT(*) FILTER (WHERE m.nota >= 7 AND m.nota < 8) AS f7,
                COUNT(*) FILTER (WHERE m.nota >= 8 AND m.nota < 9) AS f8, COUNT(*) FILTER (WHERE m.nota >= 9) AS f9 " . self::BASE . $w, $p) ?? [];
        return [
            ['faixa' => '0 – 3,9', 'n' => (int)($r['f0'] ?? 0), 'aprova' => false],
            ['faixa' => '4 – 5,9', 'n' => (int)($r['f4'] ?? 0), 'aprova' => false],
            ['faixa' => '6 – 6,9', 'n' => (int)($r['f6'] ?? 0), 'aprova' => false],
            ['faixa' => '7 – 7,9', 'n' => (int)($r['f7'] ?? 0), 'aprova' => false],
            ['faixa' => '8 – 8,9', 'n' => (int)($r['f8'] ?? 0), 'aprova' => true],
            ['faixa' => '9 – 10',  'n' => (int)($r['f9'] ?? 0), 'aprova' => true],
            ['faixa' => 'Sem nota', 'n' => (int)($r['sem_nota'] ?? 0), 'aprova' => null],
        ];
    }

    /**
     * Cadetes que exigem acompanhamento: ao menos uma matrícula avaliada abaixo da média
     * ou da frequência mínima. Busca LIKE por nome/matrícula, ordenação em lista branca, paginação.
     */
    public static function cadetesEmRisco(array $f, Paginacao $pg): array
    {
        [$w, $p] = self::filtro($f);
        if (($f['q'] ?? '') !== '') { $w .= ' AND (u.nome_completo ILIKE ? OR u.matricula ILIKE ?)'; $p[] = self::like($f['q']); $p[] = self::like($f['q']); }
        $sub = 'SELECT u.id, u.nome_completo, u.matricula, STRING_AGG(DISTINCT e.nome, \', \') AS escola,
                ROUND(AVG(m.nota), 2) AS media, ROUND(100.0 * SUM(m.aulas_dadas - m.faltas) / NULLIF(SUM(m.aulas_dadas), 0), 1) AS frequencia,
                COUNT(*) FILTER (WHERE ' . self::SITUACAO . " IN ('media','frequencia')) AS reprovacoes, COUNT(*) AS matriculas
            " . self::BASE . $w . ' GROUP BY u.id, u.nome_completo, u.matricula
            HAVING COUNT(*) FILTER (WHERE ' . self::SITUACAO . " IN ('media','frequencia')) > 0";
        $ordem = str_replace('u.nome_completo', 'r.nome_completo', self::ORDENS_RISCO[$f['ordem'] ?? 'media'] ?? self::ORDENS_RISCO['media']);
        $total = (int)self::valor("SELECT COUNT(*) FROM ($sub) r", $p);
        $pg->definirTotal($total);
        $itens = self::todos("SELECT r.* FROM ($sub) r ORDER BY $ordem, r.id LIMIT ? OFFSET ?", [...$p, $pg->porPagina, $pg->offset()]);
        return ['itens' => $itens, 'total' => $total];
    }

    /** Detalhe de uma disciplina: todas as matrículas com nota, frequência e situação. */
    public static function matriculasDaDisciplina(int $disciplinaId, array $f): array
    {
        [$w, $p] = self::filtro($f);
        return self::todos('SELECT m.id, u.nome_completo AS cadete, u.matricula, m.periodo_letivo, m.nota, m.faltas, m.aulas_dadas,
                ROUND(' . self::FREQ . ', 1) AS frequencia, ' . self::SITUACAO . ' AS situacao, p.nome_completo AS docente
            ' . self::BASE . $w . ' AND d.id = ? ORDER BY m.nota IS NULL, m.nota ASC, u.nome_completo', [...$p, $disciplinaId]);
    }

    public static function disciplina(int $id): ?array
    {
        return self::um('SELECT d.id, d.codigo, d.nome, c.nome AS curso, e.nome AS escola FROM disciplinas d
            JOIN cursos c ON c.id = d.curso_id JOIN escolas e ON e.id = c.escola_id WHERE d.id = ?', [$id]);
    }
}
