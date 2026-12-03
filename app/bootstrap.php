<?php
declare(strict_types=1);

define('FPIM_RAIZ', dirname(__DIR__));
define('FPIM_APP', __DIR__);

spl_autoload_register(static function (string $classe): void {
    if (strncmp($classe, 'App\\', 4) !== 0) return;
    $arquivo = FPIM_APP . '/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
    if (is_file($arquivo)) require $arquivo;
});

$GLOBALS['FPIM_CONFIG'] = require FPIM_APP . '/config/config.php';
date_default_timezone_set($GLOBALS['FPIM_CONFIG']['app']['fuso']);

$dev = $GLOBALS['FPIM_CONFIG']['app']['ambiente'] !== 'producao';
ini_set('display_errors', $dev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', FPIM_RAIZ . '/storage/logs/php-erros.log');
error_reporting(E_ALL);

require FPIM_APP . '/Core/helpers.php';
