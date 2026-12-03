<?php
declare(strict_types=1);
namespace App\Core;

/** Sessão PHP com cookie seguro, expiração por inatividade e regeneração do ID. */
final class Session
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(config('seguranca.sessao_nome'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,       // em produção com HTTPS, o cookie só trafega cifrado
            'httponly' => true,         // inacessível ao JavaScript
            'samesite' => 'Lax',
        ]);
        session_start();
        $agora = time();
        $limite = (int)config('seguranca.sessao_inatividade');
        if (isset($_SESSION['_ultimo_uso']) && ($agora - $_SESSION['_ultimo_uso']) > $limite && isset($_SESSION['usuario_id'])) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('aviso', 'Sua sessão expirou por inatividade. Entre novamente.');
        }
        $_SESSION['_ultimo_uso'] = $agora;
    }

    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
    }
}
