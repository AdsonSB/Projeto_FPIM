<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

/**
 * Instala o esquema PRIVADO fpim no PostgreSQL/Supabase.
 * Migrações SQL numeradas contêm BEGIN/COMMIT e são idempotentes.
 * --status não faz nenhuma escrita.
 */
final class Migrador
{
    private const PASSOS = [
        '001_schema' => 'supabase/migrations/001_schema.sql',
        '002_catalogo' => 'supabase/seeds/002_catalogo.sql',
    ];

    public function __construct(private readonly PDO $pdo) {}

    /** @return array<string, array{estado:string,arquivo:string}> */
    public function status(): array
    {
        $temTabela = (bool)$this->pdo->query("SELECT to_regclass('fpim.schema_migrations') IS NOT NULL")->fetchColumn();
        $feitas = $temTabela ? $this->pdo->query('SELECT versao FROM fpim.schema_migrations')->fetchAll(PDO::FETCH_COLUMN) : [];
        $r = [];
        foreach (self::PASSOS as $versao=>$arquivo) {
            $r[$versao] = ['estado' => in_array($versao, $feitas, true) ? 'aplicada' : 'pendente', 'arquivo'=>$arquivo];
        }
        return $r;
    }

    /** @return string[] */
    public function aplicar(): array
    {
        $resultados=[];
        foreach ($this->status() as $versao=>$info) {
            if ($info['estado'] === 'aplicada') { $resultados[]="= $versao já aplicada";continue; }
            $sql = file_get_contents(FPIM_RAIZ . '/' . $info['arquivo']);
            if (!$sql) throw new \RuntimeException("Não foi possível ler migração $versao");
            try {
                $this->pdo->exec($sql);
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                throw new \RuntimeException("Erro aplicando $versao: " . $e->getMessage(), 0, $e);
            }
            $resultados[]="+ $versao aplicada";
        }
        return $resultados;
    }

    public static function sqlCompleto(): string
    {
        return implode("\n\n", array_map(
            fn($a)=> (string)file_get_contents(FPIM_RAIZ . '/' . $a),
            array_values(self::PASSOS)
        ));
    }
}
