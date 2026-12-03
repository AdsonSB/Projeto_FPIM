<?php
/** Copie para config.local.php; NUNCA publique a senha do PostgreSQL. */
return [
    'app' => ['ambiente' => 'desenvolvimento'],
    'db' => [
        'host' => 'aws-0-REGIAO.pooler.supabase.com', // Supabase > Connect > Session pooler
        'porta' => 5432,
        'nome' => 'postgres',
        'usuario' => 'postgres.SEU_PROJECT_REF',
        'senha' => 'SENHA_DO_BANCO_POSTGRESQL_AQUI',
        'schema' => 'fpim',
        'sslmode' => 'require',
    ],
];
