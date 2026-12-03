<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

/** Cargo e setor da equipe. São atributos profissionais: NÃO concedem permissões. */
final class VinculoFuncional extends Model
{
    public const CATEGORIAS = ['docente', 'gestao', 'administrativo', 'tecnico', 'servicos'];

    public static function buscar(int $usuarioId): ?array
    {
        return self::um('SELECT cargo, setor, categoria, admissao FROM vinculos_funcionais WHERE usuario_id = ?', [$usuarioId]);
    }

    /** Vínculos em lote (evita N+1 consultas na listagem da equipe). */
    public static function porUsuarios(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn(int $i) => $i > 0)));
        if (!$ids) return [];
        $r = [];
        foreach (self::todos('SELECT usuario_id, cargo, setor, categoria FROM vinculos_funcionais WHERE usuario_id IN ('
            . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $l) $r[(int)$l['usuario_id']] = $l;
        return $r;
    }

    public static function salvar(int $usuarioId, string $cargo, string $setor, string $categoria): void
    {
        if (!in_array($categoria, self::CATEGORIAS, true) || trim($cargo) === '' || trim($setor) === '') {
            throw new \InvalidArgumentException('Vínculo institucional inválido.');
        }
        self::executar('INSERT INTO vinculos_funcionais (usuario_id, cargo, setor, categoria, admissao) VALUES (?,?,?,?,CURRENT_DATE)
            ON CONFLICT (usuario_id) DO UPDATE SET cargo = EXCLUDED.cargo, setor = EXCLUDED.setor, categoria = EXCLUDED.categoria',
            [$usuarioId, $cargo, $setor, $categoria]);
    }
}
