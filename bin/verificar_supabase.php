<?php
declare(strict_types=1);
/** Diagnóstico read-only da conexão e do catálogo FPIM no Supabase. */
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database;
$phpOk=PHP_VERSION_ID>=80100;
$pdoOk=extension_loaded('pdo_pgsql');
$mbOk=extension_loaded('mbstring');
printf("PHP >= 8.1: %s | pdo_pgsql: %s | mbstring: %s\n",$phpOk?'OK':'FALHA',$pdoOk?'OK':'FALHA',$mbOk?'OK':'FALHA');
if (!$phpOk||!$pdoOk||!$mbOk)exit(2);
$c=config('db');
$local=FPIM_APP.'/config/config.local.php';
if (!is_file($local)) {fwrite(STDERR,"Configure app/config/config.local.php (não publique senha).\n");exit(2);}
printf("Alvo: host=%s porta=%d banco=%s schema=%s (senha OCULTA)\n",$c['host'],$c['porta'],$c['nome'],$c['schema']);
try {
    $pdo=Database::pdo();
    $versao=$pdo->query('SELECT version()')->fetchColumn();
    printf("Conexão PostgreSQL: OK (%s)\n",explode(' ',$versao)[0]);
    $existe=(bool)$pdo->query("SELECT to_regclass('fpim.usuarios') IS NOT NULL")->fetchColumn();
    if (!$existe) {echo "Esquema FPIM ainda não instalado. Execute as migrações no SQL Editor.\n";exit(3);}
    foreach (['escolas','usuarios','cursos','disciplinas','preferencias_curso','matriculas_disciplinas','agenda_academica','projetos','inscricoes_projetos','vinculos_funcionais','registros_demo','login_tentativas','auditoria'] as $tabela) {
        $total=(int)$pdo->query('SELECT COUNT(*) FROM '.$tabela)->fetchColumn();
        printf("%-27s %d registros\n",$tabela,$total);
    }
    echo "Diagnóstico de conexão e estrutura concluído. Execute testes funcionais dos CRUDs.\n";
} catch(Throwable $e) {
    fwrite(STDERR,"ERRO: " . $e->getCode() . " — confira host/pooler/usuário/senha, pdo_pgsql e estrutura; detalhes nos logs privados.\n");exit(4);
}
