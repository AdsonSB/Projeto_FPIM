<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\Usuario;

/** Autenticação e autorização verificadas no SERVIDOR. */
final class Auth
{
    private static ?array $usuario = null;

    public static function entrar(array $u): void
    {
        Session::regenerar();                     // evita fixação de sessão
        $_SESSION['usuario_id'] = (int)$u['id'];
        $_SESSION['perfil'] = $u['perfil'];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        self::$usuario = null;
    }

    public static function sair(): void
    {
        Session::destruir();
        self::$usuario = null;
    }

    /** Usuário logado recarregado do banco a cada requisição (situação/perfil sempre atuais). */
    public static function usuario(): ?array
    {
        if (self::$usuario !== null) return self::$usuario;
        $id = $_SESSION['usuario_id'] ?? null;
        if (!$id) return null;
        $u = Usuario::buscar((int)$id);
        if (!$u || $u['situacao'] !== 'ativo') {    // conta desativada/suspensa perde acesso imediatamente
            unset($_SESSION['usuario_id'], $_SESSION['perfil']);
            return null;
        }
        return self::$usuario = $u;
    }

    public static function verificado(): bool { return self::usuario() !== null; }

    /** Exige login e um dos perfis informados; caso contrário 302→login ou 403. */
    public static function exigir(string ...$perfis): array
    {
        $u = self::usuario();
        if (!$u) {
            flash('aviso', 'Entre com sua conta para acessar esta área.');
            redirecionar('login');
        }
        if ($perfis && !in_array($u['perfil'], $perfis, true)) {
            View::render('erros/403', ['titulo' => 'Acesso negado'], 403);
            exit;
        }
        return $u;
    }
}
