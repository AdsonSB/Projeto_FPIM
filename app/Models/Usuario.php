<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Model, Paginacao};

/**
 * Tabela `usuarios` (cadetes e equipe). Este Model não decide permissões:
 * cada controller restringe o perfil que pode ser consultado/alterado.
 */
final class Usuario extends Model
{
    public const PERFIS = ['cadete', 'professor', 'diretoria', 'admin', 'funcionario'];
    public const PERFIS_EQUIPE = ['professor', 'diretoria', 'admin', 'funcionario'];
    public const SITUACOES = ['pendente', 'ativo', 'suspenso', 'inativo'];

    /** Lista branca de ordenação: chave da URL → expressão SQL fixa. */
    public const ORDENS = [
        'nome'      => 'u.nome_completo',
        'usuario'   => 'u.usuario',
        'email'     => 'u.email',
        'cadastro'  => 'u.criado_em',
        'situacao'  => 'u.situacao',
        'escola'    => 'e.ordem',
        'matricula' => 'u.matricula',
        'perfil'    => 'u.perfil',
    ];
    private const BUSCA = [
        'nome' => ['u.nome_completo'], 'email' => ['u.email'], 'usuario' => ['u.usuario'], 'matricula' => ['u.matricula'],
        'todos' => ['u.nome_completo', 'u.email', 'u.usuario', 'u.matricula'],
    ];
    private const CAMPOS = 'u.id, u.matricula, u.nome_completo, u.usuario, u.email, u.perfil, u.situacao, u.escola_id,
        u.criado_em, u.atualizado_em, u.ultimo_login, u.desativado_em, e.nome AS escola_nome';

    public static function buscar(int $id): ?array
    {
        return self::um('SELECT ' . self::CAMPOS . ' FROM usuarios u LEFT JOIN escolas e ON e.id = u.escola_id WHERE u.id = ?', [$id]);
    }

    /** Busca restrita a um conjunto de perfis — usada pelos CRUDs para evitar acesso cruzado (IDOR). */
    public static function buscarComPerfil(int $id, array $perfis): ?array
    {
        $u = $id > 0 ? self::buscar($id) : null;
        return $u && in_array($u['perfil'], $perfis, true) ? $u : null;
    }

    /** Somente para autenticação: inclui o hash da senha. */
    public static function paraLogin(string $login): ?array
    {
        return self::um('SELECT id, usuario, email, senha_hash, perfil, situacao FROM usuarios WHERE usuario = ? OR email = ? LIMIT 1',
            [mb_strtolower($login), mb_strtolower($login)]);
    }

    public static function existe(string $campo, string $valor, ?int $ignorarId = null): bool
    {
        $coluna = match ($campo) { 'usuario' => 'usuario', 'email' => 'email', default => throw new \InvalidArgumentException('campo') };
        $sql = "SELECT 1 FROM usuarios WHERE $coluna = ?" . ($ignorarId ? ' AND id <> ?' : '');
        return (bool)self::valor($sql, $ignorarId ? [$valor, $ignorarId] : [$valor]);
    }

    /**
     * INSERT do usuário (+ matrícula se cadete, + preferência de curso se informada), numa transação.
     * Participa de uma transação externa quando chamado por um Service.
     */
    public static function criar(array $d): int
    {
        return self::transacao(function () use ($d): int {
            self::executar('INSERT INTO usuarios (nome_completo, usuario, email, senha_hash, perfil, situacao, escola_id) VALUES (?,?,?,?,?,?,?)', [
                $d['nome_completo'], mb_strtolower($d['usuario']), mb_strtolower($d['email']),
                password_hash($d['senha'], PASSWORD_DEFAULT), $d['perfil'], $d['situacao'], $d['escola_id'] ?: null,
            ]);
            $id = self::ultimoId();
            if ($d['perfil'] === 'cadete') {
                self::executar('UPDATE usuarios SET matricula = ? WHERE id = ?', [sprintf('FPIM-%s-%05d', date('Y'), $id), $id]);
                if (!empty($d['curso_id'])) {
                    self::executar('INSERT INTO preferencias_curso (usuario_id, curso_id, origem) VALUES (?,?,?)',
                        [$id, (int)$d['curso_id'], ($d['origem_curso'] ?? 'escolha') === 'questionario' ? 'questionario' : 'escolha']);
                }
            }
            return $id;
        });
    }

    /** UPDATE apenas das colunas recebidas, de uma lista permitida (nunca nomes vindos da requisição). */
    public static function atualizar(int $id, array $d): int
    {
        $sets = []; $vals = [];
        foreach (['nome_completo', 'usuario', 'email', 'perfil', 'situacao', 'escola_id', 'desativado_em'] as $c) {
            if (array_key_exists($c, $d)) {
                $sets[] = "$c = ?";
                $vals[] = in_array($c, ['email', 'usuario'], true) ? mb_strtolower((string)$d[$c]) : $d[$c];
            }
        }
        if (array_key_exists('senha', $d)) { $sets[] = 'senha_hash = ?'; $vals[] = password_hash($d['senha'], PASSWORD_DEFAULT); }
        if (!$sets) return 0;
        $vals[] = $id;
        return self::executar('UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?', $vals);
    }

    public static function senhaHash(int $id): ?string
    {
        $h = self::valor('SELECT senha_hash FROM usuarios WHERE id = ?', [$id]);
        return $h === null ? null : (string)$h;
    }

    public static function registrarLogin(int $id, string $senhaDigitada, string $hashAtual): void
    {
        self::executar('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?', [$id]);
        if (password_needs_rehash($hashAtual, PASSWORD_DEFAULT)) {
            self::executar('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senhaDigitada, PASSWORD_DEFAULT), $id]);
        }
    }

    /**
     * SELECT com busca LIKE, filtros, ordenação (lista branca) e LIMIT/OFFSET no banco.
     * Filtros: perfis[], situacao, escola, q, campo, ordem, dir.
     */
    public static function listar(array $f, Paginacao $pg): array
    {
        $where = []; $p = [];
        $perfis = array_values(array_intersect((array)($f['perfis'] ?? self::PERFIS), self::PERFIS));
        if (!$perfis) return ['itens' => [], 'total' => 0];
        $where[] = 'u.perfil IN (' . implode(',', array_fill(0, count($perfis), '?')) . ')';
        array_push($p, ...$perfis);
        if (!empty($f['situacao']) && in_array($f['situacao'], self::SITUACOES, true)) { $where[] = 'u.situacao = ?'; $p[] = $f['situacao']; }
        if (!empty($f['escola'])) { $where[] = 'u.escola_id = ?'; $p[] = (int)$f['escola']; }
        if (($f['q'] ?? '') !== '') {
            $cols = self::BUSCA[$f['campo'] ?? 'todos'] ?? self::BUSCA['todos'];
            $where[] = '(' . implode(' OR ', array_map(fn($c) => "$c ILIKE ?", $cols)) . ')';
            foreach ($cols as $_) $p[] = self::like($f['q']);
        }
        $ordem = (self::ORDENS[$f['ordem'] ?? 'nome'] ?? self::ORDENS['nome']) . (($f['dir'] ?? 'asc') === 'desc' ? ' DESC' : ' ASC') . ', u.id ASC';
        return self::paginar(self::CAMPOS, 'FROM usuarios u LEFT JOIN escolas e ON e.id = u.escola_id WHERE ' . implode(' AND ', $where), $p, $ordem, $pg);
    }

    public static function contarPorSituacao(string $perfil): array
    {
        return array_column(self::todos('SELECT situacao, COUNT(*) n FROM usuarios WHERE perfil = ? GROUP BY situacao', [$perfil]), 'n', 'situacao');
    }

    public static function contarAdminsAtivos(): int
    {
        return (int)self::valor("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin' AND situacao = 'ativo'");
    }

    /** Ativos de um perfil (seletores de formulário). */
    public static function ativosDoPerfil(string $perfil, int $limite = 300): array
    {
        return self::todos("SELECT id, nome_completo FROM usuarios WHERE perfil = ? AND situacao = 'ativo' ORDER BY nome_completo LIMIT ?", [$perfil, $limite]);
    }

    /**
     * DELETE físico. As FKs RESTRICT do banco recusam a exclusão (SQLSTATE 23503)
     * quando há matrículas, inscrições ou outros registros acadêmicos vinculados.
     */
    public static function excluir(int $id): int
    {
        return self::executar('DELETE FROM usuarios WHERE id = ?', [$id]);
    }
}
