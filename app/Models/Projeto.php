<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

/** Projetos estudantis com inscrição transacional (vagas e duplicidade protegidas). */
final class Projeto extends Model
{
    private const COM_INSCRITOS = 'SELECT p.*, (SELECT COUNT(*) FROM inscricoes_projetos i WHERE i.projeto_id = p.id) AS inscritos FROM projetos p';

    public static function abertos(int $limite = 20): array
    {
        return self::todos(self::COM_INSCRITOS . ' WHERE p.ativo = 1 AND p.inscricoes_ate >= CURRENT_DATE ORDER BY p.inscricoes_ate ASC LIMIT ?', [max(1, min(100, $limite))]);
    }

    public static function paraGestao(): array
    {
        return self::todos(self::COM_INSCRITOS . ' ORDER BY p.id DESC LIMIT 100');
    }

    public static function buscar(int $id): ?array
    {
        return self::um('SELECT * FROM projetos WHERE id = ?', [$id]);
    }

    public static function totalInscritos(int $id): int
    {
        return (int)self::valor('SELECT COUNT(*) FROM inscricoes_projetos WHERE projeto_id = ?', [$id]);
    }

    /** @return int[] IDs dos projetos em que o cadete está inscrito. */
    public static function inscritosDoCadete(int $cadeteId): array
    {
        return array_map('intval', array_column(self::todos('SELECT projeto_id FROM inscricoes_projetos WHERE cadete_id = ?', [$cadeteId]), 'projeto_id'));
    }

    /**
     * Inscrição com SELECT ... FOR UPDATE: duas inscrições simultâneas não ultrapassam as vagas.
     * @return string mensagem de erro ('' em caso de sucesso)
     */
    public static function inscrever(int $projeto, int $cadete): string
    {
        try {
            return self::transacao(function () use ($projeto, $cadete): string {
                $p = self::um('SELECT id, vagas, ativo, inscricoes_ate FROM projetos WHERE id = ? FOR UPDATE', [$projeto]);
                if (!$p || (int)$p['ativo'] !== 1 || $p['inscricoes_ate'] < date('Y-m-d')) return 'Este projeto não está recebendo inscrições.';
                if (self::totalInscritos($projeto) >= (int)$p['vagas']) return 'As vagas deste projeto foram preenchidas.';
                self::executar('INSERT INTO inscricoes_projetos (projeto_id, cadete_id) VALUES (?,?)', [$projeto, $cadete]);
                return '';
            });
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') return 'Você já se inscreveu neste projeto.';
            throw $e;
        }
    }

    public static function inserir(array $d, int $ator): int
    {
        self::executar('INSERT INTO projetos (titulo, descricao, vagas, inscricoes_ate, ativo, criado_por) VALUES (?,?,?,?,?,?)',
            [$d['titulo'], $d['descricao'], $d['vagas'], $d['inscricoes_ate'], $d['ativo'], $ator]);
        return self::ultimoId();
    }

    public static function atualizar(int $id, array $d): int
    {
        return self::executar('UPDATE projetos SET titulo = ?, descricao = ?, vagas = ?, inscricoes_ate = ?, ativo = ? WHERE id = ?',
            [$d['titulo'], $d['descricao'], $d['vagas'], $d['inscricoes_ate'], $d['ativo'], $id]);
    }

    public static function excluir(int $id): int
    {
        return self::executar('DELETE FROM projetos WHERE id = ?', [$id]);
    }
}
