<?php
declare(strict_types=1);
namespace App\Policies;

/**
 * Autorização centralizada (RBAC + escopo). Matriz: docs/MATRIZ_DE_PERMISSOES.md
 *
 * Regras de ouro:
 *  - perfil ≠ cargo ≠ escolha visual do card de login; só o PERFIL do banco autoriza;
 *  - negação por padrão: ação desconhecida → false;
 *  - o controller chama pode() ANTES de consultar/alterar e filtra o SQL por dono/atribuição.
 */
final class Permissoes
{
    /** ação => perfis autorizados (escopo adicional é aplicado nos métodos específicos). */
    private const MATRIZ = [
        'cadetes.gerir'      => ['admin', 'diretoria'],
        'cursos.gerir'       => ['admin', 'diretoria'],
        'equipe.listar'      => ['admin', 'diretoria'],
        'academico.ver'      => ['admin', 'diretoria', 'professor'],   // professor: só matrículas atribuídas
        'academico.lancar'   => ['admin', 'diretoria', 'professor'],   // professor: só matrículas atribuídas
        'academico.matricular' => ['admin', 'diretoria'],
        'agenda.gerir'       => ['admin', 'diretoria'],
        'projetos.gerir'     => ['admin', 'diretoria'],
        'projetos.inscrever' => ['cadete'],
        'dashboard.notas'    => ['admin', 'diretoria'],
        'auditoria.ler'      => ['admin', 'diretoria'],
    ];

    public static function pode(string $acao, ?array $ator): bool
    {
        if (!$ator || ($ator['situacao'] ?? '') !== 'ativo') return false;
        return in_array($ator['perfil'] ?? '', self::MATRIZ[$acao] ?? [], true);
    }

    /** Perfis com acesso a uma ação (para Auth::exigir(...)). */
    public static function perfis(string $acao): array
    {
        return self::MATRIZ[$acao] ?? [];
    }

    public static function administra(string $perfil): bool
    {
        return in_array($perfil, ['admin', 'diretoria'], true);
    }

    /**
     * Gestão de equipe: diretoria só gere professores e funcionários;
     * contas de diretoria e administração só pelo administrador.
     */
    public static function editaEquipe(string $ator, string $alvo): bool
    {
        return $ator === 'admin' || ($ator === 'diretoria' && in_array($alvo, ['professor', 'funcionario'], true));
    }

    public static function editaCurso(string $perfil): bool { return self::administra($perfil); }

    public static function lancaNotas(string $perfil): bool
    {
        return in_array($perfil, self::MATRIZ['academico.lancar'], true);
    }
}
