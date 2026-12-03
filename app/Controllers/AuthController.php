<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Auditoria;
use App\Models\Escola;
use App\Models\Curso;
use App\Models\Usuario;
use App\Services\CadastroUsuario;
use App\Services\LimiteLogin;

/**
 * Login, logout e pré-cadastro público de cadete.
 *
 * Regras de segurança (por quê):
 *  - a mesma mensagem genérica para usuário inexistente e senha errada, e password_verify contra
 *    um hash falso quando a conta não existe: o tempo de resposta não revela quais contas existem;
 *  - o card escolhido (cadete × institucional) não concede perfil: o perfil vem do banco e precisa
 *    pertencer ao portal (pertenceAoPortal), senão 403 com orientação;
 *  - limite de tentativas por conta e por IP (Services\LimiteLogin) → 429;
 *  - ID de sessão regenerado após o login (anti-fixação); logout só por POST com CSRF;
 *  - o pré-cadastro cria SEMPRE perfil "cadete" em situação "pendente": não existe autocadastro de
 *    administração, diretoria, docente ou funcionário (contas institucionais: CLI ou CRUD de Equipe).
 */
final class AuthController
{
    private const MSG_INVALIDO = 'Usuário/e-mail ou senha inválidos.';
    /**
     * Identifica o portal correto usando o PERFIL VALIDADO NO BANCO.
     * Nunca autoriza uma ação com base apenas no campo HTML tipo_acesso.
     */
    public static function pertenceAoPortal(string $perfil, string $portal): bool
    {
        return match ($portal) {
            'cadete' => $perfil === 'cadete',
            'institucional' => in_array($perfil, ['admin', 'diretoria', 'professor', 'funcionario'], true),
            default => false,
        };
    }

    /** Hash válido usado quando a conta não existe: o tempo de resposta fica igual (não revela quais contas existem). */
    private static function hashFalso(): string
    {
        static $h = null;
        return $h ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    }

    public function loginForm(): void
    {
        if (Auth::verificado()) redirecionar('painel');
        View::render('auth/login', ['titulo' => 'Entrar', 'login' => '']);
    }

    public function login(): void
    {
        $login = trim((string)($_POST['login'] ?? ''));
        // O card selecionado ajuda a orientar o usuário, mas NÃO concede permissões.
        $tipoAcesso = ($_POST['tipo_acesso'] ?? '') === 'institucional' ? 'institucional' : 'cadete';
        $senha = (string)($_POST['senha'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $chave = mb_strtolower($login);
        if ($login === '' || $senha === '') {
            View::render('auth/login', ['titulo' => 'Entrar', 'login' => $login, 'tipoAcesso' => $tipoAcesso, 'erro' => 'Informe usuário (ou e-mail) e senha.'], 422);
            return;
        }
        if (LimiteLogin::bloqueado($chave, $ip)) {
            View::render('auth/login', ['titulo' => 'Entrar', 'login' => $login, 'tipoAcesso' => $tipoAcesso,
                'erro' => 'Muitas tentativas sem sucesso. Aguarde 15 minutos e tente novamente.'], 429);
            return;
        }
        $u = Usuario::paraLogin($login);
        $ok = password_verify($senha, $u['senha_hash'] ?? self::hashFalso()) && $u;
        if (!$ok) {
            LimiteLogin::registrar($chave, $ip, false);
            View::render('auth/login', ['titulo' => 'Entrar', 'login' => $login, 'tipoAcesso' => $tipoAcesso, 'erro' => self::MSG_INVALIDO], 401);
            return;
        }
        if ($u['situacao'] !== 'ativo') {
            LimiteLogin::registrar($chave, $ip, false);
            $msg = $u['situacao'] === 'pendente'
                ? 'Seu cadastro aguarda aprovação da administração acadêmica.'
                : 'Esta conta não está ativa. Procure a administração acadêmica.';
            View::render('auth/login', ['titulo' => 'Entrar', 'login' => $login, 'tipoAcesso' => $tipoAcesso, 'erro' => $msg], 403);
            return;
        }
        // Os dois cards partilham a mesma autenticação; o servidor confirma
        // se o perfil realmente pertence ao portal utilizado.
        if (!self::pertenceAoPortal((string)$u['perfil'], $tipoAcesso)) {
            View::render('auth/login', [
                'titulo' => 'Entrar', 'login' => $login, 'tipoAcesso' => $tipoAcesso,
                'erro' => $u['perfil'] === 'cadete'
                    ? 'Esta conta pertence ao Portal do Cadete. Entre pelo card da esquerda.'
                    : 'Esta conta pertence à Área Institucional. Entre pelo card da direita.'
            ], 403);
            return;
        }
        LimiteLogin::registrar($chave, $ip, true);
        Usuario::registrarLogin((int)$u['id'], $senha, $u['senha_hash']);
        Auth::entrar($u);
        Auditoria::registrar((int)$u['id'], 'login', 'usuario', (int)$u['id']);
        flash('sucesso', 'Bem-vindo(a) ao Campus Digital FPIM.');
        redirecionar('painel');
    }

    public function logout(): void
    {
        $u = Auth::usuario();
        if ($u) Auditoria::registrar((int)$u['id'], 'logout', 'usuario', (int)$u['id']);
        Auth::sair();
        \App\Core\Session::iniciar();
        flash('sucesso', 'Você saiu com segurança.');
        redirecionar('login');
    }

    public function registroForm(): void
    {
        if (Auth::verificado()) redirecionar('painel');
        View::render('auth/registro', ['titulo' => 'Pré-cadastro de cadete', 'd' => CadastroUsuario::dados([]), 'erros' => [], 'escolas' => Escola::todas(), 'cursos' => Curso::ativos(), 'cursoEscolhido'=>(int)($_GET['curso_id']??0)]);
    }

    public function registro(): void
    {
        $d = CadastroUsuario::dados($_POST);
        // A especialização escolhida determina a Escola Superior, nunca o cliente.
        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $curso = $cursoId > 0 ? Curso::buscar($cursoId) : null;
        if ($curso && (int)$curso['ativo'] === 1) {
            $d['escola_id'] = (int)$curso['escola_id'];
            $d['curso_id'] = $cursoId;
            $sugeridos = $_SESSION['orientacao_cursos'] ?? [];
            $d['origem_curso'] = in_array($cursoId, $sugeridos, true) && time()-(int)($_SESSION['orientacao_em']??0)<1800 ? 'questionario' : 'escolha';
        } else {
            $d['escola_id'] = null;
            $d['curso_id'] = null;
        }
        $d['perfil'] = 'cadete';          // autocadastro nunca escolhe perfil
        $d['situacao'] = 'pendente';      // ativação depende da administração
        $v = CadastroUsuario::validar($d, true);
        if (!$d['curso_id']) $v->erro('curso_id', 'Escolha um curso válido e disponível ou responda ao questionário.');
        if (!$v->ok()) {
            View::render('auth/registro', ['titulo' => 'Pré-cadastro de cadete', 'd' => $d, 'erros' => $v->erros,
               'escolas' => Escola::todas(), 'cursos' => Curso::ativos(), 'cursoEscolhido'=>$cursoId], 422);
            return;
        }
        $id = Usuario::criar($d);
        unset($_SESSION['orientacao_cursos'], $_SESSION['orientacao_em']);
        Auditoria::registrar(null, 'autocadastro', 'usuario', $id, ['usuario' => $d['usuario']]);
        flash('sucesso', 'Pré-cadastro recebido. Você poderá entrar assim que a administração ativar sua conta.');
        redirecionar('login');
    }
}
