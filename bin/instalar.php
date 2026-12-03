<?php
/** Compatibilidade: instalar Supabase é aplicar as migrações com confirmação explícita. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!in_array('--confirmo-backup', $argv, true)) {
    fwrite(STDERR, "Nenhuma alteração. Primeiro faça backup e execute php bin/instalar.php --confirmo-backup\n");
    exit(2);
}
require dirname(__DIR__) . '/app/bootstrap.php';
$m = new App\Core\Migrador(App\Core\Database::pdo());
try {
    foreach ($m->aplicar() as $l) echo $l, "\n";
    echo "Esquema PostgreSQL pronto. Depois: php bin/criar_admin.php\n";
} catch (Throwable $e) {fwrite(STDERR, $e->getMessage() . "\n");exit(1);}
