<?php
/**
 * Configuração da aplicação FPIM.
 * Valores sensíveis (senha do banco) ficam em config.local.php, que NÃO deve ir para o Git.
 * Copie config.local.example.php → config.local.php e ajuste.
 */
$config = [
    'app' => [
        'nome'       => 'FPIM — Faculdade de Pilotos Intergalácticos do Multiverso',
        'ambiente'   => 'desenvolvimento',   // 'producao' esconde detalhes de erro
        'fuso'       => 'America/Sao_Paulo',
    ],
    'db' => [
        'host'    => '', // host Session Pooler do Supabase
        'porta'   => 5432,
        'nome'    => 'postgres',
        'usuario' => '', // postgres.<PROJECT_REF> do Session Pooler
        'senha'   => '', // definir somente em config.local.php (fora do Git)
        'schema'  => 'fpim',
        'sslmode' => 'require', // em produção prefira verify-full com certificado CA confiável
    ],
    'seguranca' => [
        'sessao_nome'          => 'FPIMSESSID',
        'sessao_inatividade'   => 1800,   // 30 min sem uso → nova autenticação
        'login_max_tentativas' => 5,      // por conta ou por IP...
        'login_janela_seg'     => 900,    // ...dentro de 15 min
        'senha_min'            => 10,
    ],
];
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
// Somente linha de comando (testes e operador local): aponta para outro banco sem editar arquivos.
// Ex.: FPIM_DB_NOME=postgres php bin/migrar.php --status. Ignorado em requisições web.
if (PHP_SAPI === 'cli' && ($nomeBanco = getenv('FPIM_DB_NOME')) && preg_match('/^[A-Za-z0-9_]{1,64}$/', $nomeBanco)) {
    $config['db']['nome'] = $nomeBanco;
}
return $config;
