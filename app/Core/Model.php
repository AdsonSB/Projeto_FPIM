<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use PDOStatement;

/**
 * Base de todos os Models (camada de acesso a dados).
 *
 * Centraliza o padrão exigido pelo enunciado: prepare() → bindValue() → execute().
 * Nenhum Model monta SQL com valores vindos do usuário: valores sempre viram
 * parâmetros "?" e são ligados aqui com o tipo PDO correto. Identificadores
 * dinâmicos (ORDER BY, colunas) só podem vir de listas fixas definidas no Model.
 */
abstract class Model
{
    protected static function pdo(): PDO
    {
        return Database::pdo();
    }

    /** Prepara, liga cada parâmetro com bindValue() tipado e executa. */
    protected static function consulta(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $i = 1;
        foreach ($params as $valor) {
            $st->bindValue($i++, $valor, self::tipo($valor));
        }
        $st->execute();
        return $st;
    }

    /** Primeira linha ou null. */
    protected static function um(string $sql, array $params = []): ?array
    {
        $linha = self::consulta($sql, $params)->fetch();
        return $linha === false ? null : $linha;
    }

    /** Todas as linhas. */
    protected static function todos(string $sql, array $params = []): array
    {
        return self::consulta($sql, $params)->fetchAll();
    }

    /** Valor da primeira coluna da primeira linha. */
    protected static function valor(string $sql, array $params = []): mixed
    {
        $v = self::consulta($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** INSERT/UPDATE/DELETE: devolve o número de linhas afetadas. */
    protected static function executar(string $sql, array $params = []): int
    {
        return self::consulta($sql, $params)->rowCount();
    }

    protected static function ultimoId(): int
    {
        // INSERT executado na MESMA conexão imediatamente antes deste método.
        // Em PostgreSQL PDO::lastInsertId() sem sequência não devolve o IDENTITY.
        return (int)self::pdo()->query('SELECT LASTVAL()')->fetchColumn();
    }

    /**
     * Executa $fn numa transação. Se já houver uma transação aberta (por exemplo,
     * um Service coordenando vários Models), participa dela sem commit antecipado.
     */
    public static function transacao(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn();
        }
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Termo de busca para LIKE com % e _ digitados tratados como texto literal. */
    protected static function like(string $termo): string
    {
        return '%' . addcslashes($termo, '%_\\') . '%';
    }

    /**
     * Listagem paginada padrão: COUNT(*) com o mesmo filtro + SELECT com LIMIT/OFFSET no banco.
     * $from contém FROM/JOIN/WHERE (com "?"), $ordem vem de lista branca.
     */
    protected static function paginar(string $colunas, string $from, array $params, string $ordem, Paginacao $pg): array
    {
        $total = (int)self::valor("SELECT COUNT(*) $from", $params);
        $pg->definirTotal($total);
        $itens = self::todos("SELECT $colunas $from ORDER BY $ordem LIMIT ? OFFSET ?",
            [...$params, $pg->porPagina, $pg->offset()]);
        return ['itens' => $itens, 'total' => $total];
    }

    private static function tipo(mixed $v): int
    {
        return match (true) {
            is_int($v)  => PDO::PARAM_INT,
            is_bool($v) => PDO::PARAM_BOOL,
            $v === null => PDO::PARAM_NULL,
            default     => PDO::PARAM_STR,
        };
    }
}
