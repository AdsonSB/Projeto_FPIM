<?php
/** Gera um único SQL para execução manual no Supabase SQL Editor. Não altera banco. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__) . '/app/bootstrap.php';
$destino = FPIM_RAIZ . '/supabase/setup_fpim.sql';
file_put_contents($destino, App\Core\Migrador::sqlCompleto());
echo "Gerado: supabase/setup_fpim.sql (NÃO importar sobre banco existente sem verificar).\n";
