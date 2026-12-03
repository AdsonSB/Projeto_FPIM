<?php
/** php bin/migrar.php --status | --aplicar --confirmo-backup  (PostgreSQL) */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    $m = new App\Core\Migrador(App\Core\Database::pdo());
    if (in_array('--aplicar', $argv, true)) {
        if (!in_array('--confirmo-backup', $argv, true)) {
            fwrite(STDERR, "Nenhuma alteração: faça backup e use --confirmo-backup\n");exit(2);
        }
        foreach ($m->aplicar() as $l) echo $l, "\n";
    }
    foreach ($m->status() as $versao=>$v) printf("%-22s %s\n",$versao,$v['estado']);
} catch (Throwable $e) {fwrite(STDERR, $e->getMessage() . "\n");exit(1);}
