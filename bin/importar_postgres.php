<?php
declare(strict_types=1);
/** Importa um backup JSON do MySQL para um schema fpim PostgreSQL TOTALMENTE VAZIO. */
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database;
$tabelas = ['escolas','usuarios','login_tentativas','auditoria','cursos','preferencias_curso','disciplinas','matriculas_disciplinas','agenda_academica','projetos','inscricoes_projetos','vinculos_funcionais','registros_demo'];
$arquivo = $argv[1] ?? '';
if (!is_file($arquivo) || !in_array('--confirmo-backup', $argv, true)) {
    fwrite(STDERR,"Uso: php bin/importar_postgres.php storage/backups/fpim_mysql_*.json --confirmo-backup\nNUNCA publique esse JSON; instale APENAS supabase/migrations/001_schema.sql antes de importar.\n");exit(2);
}
$dados = json_decode((string)file_get_contents($arquivo),true,512,JSON_THROW_ON_ERROR);
if (($dados['formato']??'')!=='fpim_mysql_export_v1' || !isset($dados['tabelas']) || array_diff($tabelas,array_keys($dados['tabelas']))) {
    fwrite(STDERR,"JSON fora do formato esperado. Nenhum dado importado.\n");exit(3);
}
$pdo=Database::pdo();
// Importe antes de qualquer seed. O banco de destino DEVE estar vazio para não sobrescrever pessoas reais.
foreach ($tabelas as $tab) {
    $quant=(int)$pdo->query('SELECT COUNT(*) FROM '.$tab)->fetchColumn();
    if ($quant!==0) {fwrite(STDERR,"BLOQUEADO: $tab tem $quant registros; importe para schema fpim vazio. Nada gravado.\n");exit(3);}
}
try {
    $pdo->beginTransaction();
    foreach($tabelas as $tab){
        $colunas=$pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema='fpim' AND table_name=?");
        $colunas->execute([$tab]);
        $permitidas=$colunas->fetchAll(PDO::FETCH_COLUMN);
        if (!$permitidas) throw new RuntimeException('Tabela PG ausente: '.$tab);
        $linhas=$dados['tabelas'][$tab];
        if (!is_array($linhas)) throw new RuntimeException('Conjunto inválido: '.$tab);
        foreach ($linhas as $linha) {
            if (!is_array($linha) || !$linha) throw new RuntimeException('Registro inválido: '.$tab);
            if (array_diff(array_keys($linha),$permitidas)) throw new RuntimeException('Colunas incompatíveis em '.$tab);
            // Normaliza formato MySQL antigo 2026.2 → 2026/2; duplicatas serão recusadas pelo UNIQUE.
            if ($tab==='matriculas_disciplinas' && isset($linha['periodo_letivo']))
                $linha['periodo_letivo']=preg_replace('/^(20\d{2})\.([12])$/','$1/$2',$linha['periodo_letivo']);
            $cols=array_keys($linha);
            foreach ($cols as $c) if(!preg_match('/^[a-z][a-z0-9_]*$/',$c)) throw new RuntimeException('Identificador inválido');
            $sql='INSERT INTO '.$tab.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';
            $st=$pdo->prepare($sql);
            foreach(array_values($linha) as $n=>$valor){
                $tipo=$valor===null?PDO::PARAM_NULL:(is_int($valor)?PDO::PARAM_INT:PDO::PARAM_STR);
                $st->bindValue($n+1,$valor,$tipo);
            }
            $st->execute();
        }
        printf("%-27s %d registros importados\n",$tab,count($linhas));
    }
    // Identidades PostgreSQL precisam continuar acima dos IDs preservados do MySQL.
    foreach (['usuarios','login_tentativas','auditoria','cursos','preferencias_curso','disciplinas','matriculas_disciplinas','agenda_academica','projetos'] as $tab) {
        $pdo->query("SELECT setval(pg_get_serial_sequence('fpim.$tab','id'),COALESCE(MAX(id),1),COUNT(*)>0) FROM fpim.$tab");
    }
    $pdo->commit();
    echo "Importação confirmada. Execute agora o seed supabase/seeds/002_catalogo.sql (sem sobrescrever registros).\n";
} catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    fwrite(STDERR,'ROLLBACK: '.$e->getMessage()."\nNenhum dado novo desta tentativa foi confirmado.\n");exit(4);
}
