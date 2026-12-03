<?php
declare(strict_types=1);
/** Exportação somente LEITURA do MySQL antigo; arquivo JSON sensível fora do public/. */
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
$raiz = dirname(__DIR__);
$configFile = $raiz . '/app/config/mysql.import.local.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Copie app/config/mysql.import.example.php para mysql.import.local.php e preencha SOMENTE no seu computador.\n");exit(2);
}
if (!extension_loaded('pdo_mysql')) {fwrite(STDERR, "pdo_mysql ausente no PHP.\n");exit(2);}
$c = require $configFile;
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['porta'], $c['nome']), $c['usuario'], $c['senha'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
// Ordem pensada para manter todas as FKs na importação.
$tabelas = ['escolas','usuarios','login_tentativas','auditoria','cursos','preferencias_curso','disciplinas','matriculas_disciplinas','agenda_academica','projetos','inscricoes_projetos','vinculos_funcionais','registros_demo'];
$d = ['formato'=>'fpim_mysql_export_v1','criado_em'=>gmdate('c'),'tabelas'=>[]];
foreach ($tabelas as $tab) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $st->execute([$tab]);
    $rows = (int)$st->fetchColumn() > 0 ? $pdo->query('SELECT * FROM ' . $tab)->fetchAll() : [];
    $d['tabelas'][$tab] = $rows;
    printf("%-27s %d linhas\n",$tab,count($rows));
}
$dir = $raiz . '/storage/backups';
if (!is_dir($dir)) mkdir($dir, 0700, true);
$dest = $dir . '/fpim_mysql_' . gmdate('Ymd_His') . '.json';
$data = json_encode($d, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
if (file_put_contents($dest, $data, LOCK_EX) === false) throw new RuntimeException('Falha ao gravar backup');
@chmod($dest, 0600);
echo "Arquivo exportado: $dest\nATENÇÃO: contém dados de contas e hashes de senha; NÃO envie ao GitHub ou compartilhe aqui.\n";
