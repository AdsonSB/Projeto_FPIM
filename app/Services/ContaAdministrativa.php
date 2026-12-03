<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Database, Model};
use App\Models\{Auditoria, Usuario};

/**
 * Regras das contas criadas FORA do site, pelo operador local, com os assistentes de bin/.
 *
 * Por que existe: o site nunca permite autocadastro de administrador, diretoria, docente ou
 * funcionário (a origem de confiança dos papéis é o banco). A primeira conta mestre, portanto,
 * só pode nascer no terminal de quem já tem acesso ao servidor e ao config.local.php.
 * Esta classe concentra essas regras para que bin/criar_admin.php, bin/diagnostico_acesso.php
 * e bin/redefinir_senha.php sejam apenas interface — e para que os testes possam exercitá-las
 * sem um terminal.
 *
 * Nada aqui imprime, registra ou devolve senha ou hash.
 */
final class ContaAdministrativa extends Model
{
    /**
     * Verificações de ambiente antes de perguntar qualquer coisa ao operador.
     * @return list<array{ok:bool, item:string, detalhe:string}>
     */
    public static function verificarAmbiente(): array
    {
        $r = [];
        $r[] = ['ok' => PHP_VERSION_ID >= 80100, 'item' => 'PHP 8.1 ou superior', 'detalhe' => 'em uso: ' . PHP_VERSION . ' (' . PHP_BINARY . ')'];
        $r[] = ['ok' => extension_loaded('pdo_pgsql'), 'item' => 'extensão pdo_pgsql', 'detalhe' => extension_loaded('pdo_pgsql') ? 'carregada' : 'ative "extension=pdo_pgsql" no php.ini deste PHP'];
        $r[] = ['ok' => extension_loaded('mbstring'), 'item' => 'extensão mbstring', 'detalhe' => extension_loaded('mbstring') ? 'carregada' : 'ative "extension=mbstring" no php.ini deste PHP'];
        $local = FPIM_APP . '/config/config.local.php';
        $r[] = ['ok' => is_file($local), 'item' => 'app/config/config.local.php', 'detalhe' => is_file($local) ? 'encontrado' : 'copie config.local.example.php e informe usuário/senha do PostgreSQL'];
        $db = config('db');
        $alvo = sprintf('%s:%d, banco "%s", usuário "%s"', $db['host'], $db['porta'], $db['nome'], $db['usuario']);
        try {
            Database::pdo();
            $r[] = ['ok' => true, 'item' => 'conexão com PostgreSQL', 'detalhe' => $alvo];
        } catch (\Throwable $e) {
            $r[] = ['ok' => false, 'item' => 'conexão com PostgreSQL', 'detalhe' => $alvo . ' — ' . self::explicarFalhaConexao($e)];
            return $r;
        }
        $tem = (bool)self::valor("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'fpim' AND table_name = 'usuarios'");
        $r[] = ['ok' => $tem, 'item' => 'tabela usuarios', 'detalhe' => $tem ? 'existe' : 'schema fpim não instalado: rode "php bin/migrar.php --status"'];
        return $r;
    }

    /** Traduz o erro do PDO para a causa provável, sem repetir a senha do banco. */
    public static function explicarFalhaConexao(\Throwable $e): string
    {
        $m = $e->getMessage();
        return match (true) {
            str_contains($m, 'could not find driver') => 'Habilite extension=pdo_pgsql no php.ini.',
            str_contains($m, '28P01') || str_contains($m, 'password authentication failed') => 'Usuário ou senha PostgreSQL recusados. Confira a conexão Session pooler.',
            str_contains($m, '3D000') => 'Banco PostgreSQL não encontrado. No Supabase o banco padrão costuma ser postgres.',
            str_contains($m, '08006') || str_contains($m, 'refused') || str_contains($m, 'timeout') => 'Servidor/pooler inacessível. Verifique host, porta 5432 e rede.',
            default => 'falha de conexão (SQLSTATE ' . $e->getCode() . '). Consulte o log privado do servidor sem expor segredos.',
        };
    }

    /** @return list<array{usuario:string, situacao:string}> contas de administração existentes */
    public static function administradores(): array
    {
        return self::todos("SELECT usuario, situacao FROM usuarios WHERE perfil = 'admin' ORDER BY id");
    }

    /** @return array<string,int> quantidade de contas por perfil */
    public static function contasPorPerfil(): array
    {
        $out = [];
        foreach (self::todos('SELECT perfil, COUNT(*) AS n FROM usuarios GROUP BY perfil ORDER BY perfil') as $l) $out[$l['perfil']] = (int)$l['n'];
        return $out;
    }

    /** Problema do nome completo (mesma regra do site) ou null. */
    public static function problemaNome(string $nome): ?string
    {
        $n = mb_strlen($nome);
        if ($n < 5 || $n > 120) return "O nome completo deve ter entre 5 e 120 caracteres (foram $n).";
        return preg_match(CadastroUsuario::REGEX_NOME, $nome) ? null : CadastroUsuario::MSG_NOME;
    }

    /** Problema do nome de usuário (formato e unicidade) ou null. Espera o valor já em minúsculas. */
    public static function problemaUsuario(string $usuario): ?string
    {
        if (!preg_match(CadastroUsuario::REGEX_USUARIO, $usuario)) return CadastroUsuario::MSG_USUARIO;
        $dono = self::um('SELECT usuario, perfil FROM usuarios WHERE usuario = ?', [$usuario]);
        return $dono ? "O usuário \"$usuario\" já existe (perfil {$dono['perfil']}). Escolha outro." : null;
    }

    /**
     * Problema do e-mail ou null. Quando o e-mail já pertence a outra conta, diz qual — o
     * operador local precisa saber, por exemplo, que a carga DEMO já usou o e-mail da direção.
     * (No site, para visitantes, essa informação nunca é revelada.)
     */
    public static function problemaEmail(string $email): ?string
    {
        if (mb_strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Informe um e-mail válido (ex.: nome@dominio.com).';
        $dono = self::um('SELECT usuario, perfil FROM usuarios WHERE email = ?', [$email]);
        if (!$dono) return null;
        return "Este e-mail já pertence à conta \"{$dono['usuario']}\" (perfil {$dono['perfil']})."
            . ($dono['perfil'] === 'diretoria' ? ' Se for a sua conta da Direção, entre com ela pelo card Área Institucional, ou use outro e-mail para o administrador técnico.' : ' Use outro e-mail.');
    }

    /** Sugestão de nome de usuário a partir do nome (ex.: "Ana Lívia Souza" → "ana.souza"). */
    public static function sugerirUsuario(string $nome): string
    {
        $t = mb_strtolower(trim($nome));
        if (class_exists(\Normalizer::class)) $t = (string)preg_replace('/\p{Mn}+/u', '', (string)\Normalizer::normalize($t, \Normalizer::FORM_D));
        else $t = strtr($t, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ü'=>'u','ç'=>'c']);
        $partes = array_values(array_filter(preg_split('/[^a-z0-9]+/', $t) ?: []));
        $base = $partes ? ($partes[0] . (count($partes) > 1 ? '.' . end($partes) : '')) : 'admin';
        $base = substr($base, 0, 26) ?: 'admin';
        $c = $base; $i = 2;
        while (self::valor('SELECT 1 FROM usuarios WHERE usuario = ?', [$c])) $c = $base . $i++;
        return $c;
    }

    /**
     * Cria a conta de administração em transação, revalidando a unicidade dentro dela
     * (dois terminais ao mesmo tempo não criam duplicata) e registrando auditoria sem segredos.
     *
     * @param array{nome_completo:string, usuario:string, email:string, senha:string} $d
     * @throws \DomainException quando uma regra deixa de ser atendida no momento da gravação
     */
    public static function criarAdministrador(array $d): int
    {
        foreach (['nome_completo' => self::problemaNome($d['nome_completo']), 'senha' => PoliticaSenha::problema($d['senha'], $d['usuario'], 'admin')] as $p) {
            if ($p !== null) throw new \DomainException($p);
        }
        return self::transacao(function () use ($d): int {
            // FOR UPDATE nas buscas por usuário/e-mail evita corrida entre dois terminais.
            if (self::valor('SELECT 1 FROM usuarios WHERE usuario = ? FOR UPDATE', [$d['usuario']])) throw new \DomainException('O usuário já existe.');
            if (self::valor('SELECT 1 FROM usuarios WHERE email = ? FOR UPDATE', [$d['email']])) throw new \DomainException('O e-mail já está em uso.');
            if (($p = self::problemaUsuario($d['usuario'])) !== null) throw new \DomainException($p);
            if (($p = self::problemaEmail($d['email'])) !== null) throw new \DomainException($p);
            $id = Usuario::criar([
                'nome_completo' => $d['nome_completo'], 'usuario' => $d['usuario'], 'email' => $d['email'],
                'senha' => $d['senha'], 'perfil' => 'admin', 'situacao' => 'ativo', 'escola_id' => null,
            ]);
            Auditoria::registrar(null, 'criou_admin_cli', 'usuario', $id, ['usuario' => $d['usuario'], 'origem' => 'bin/criar_admin.php']);
            return $id;
        });
    }

    /**
     * Diagnóstico de acesso de UMA conta, para o operador local (nunca exposto pela web).
     * @return array<string,mixed>|null null quando o identificador não existe
     */
    public static function diagnosticar(string $identificador): ?array
    {
        $id = mb_strtolower(trim($identificador));
        $u = self::um('SELECT id, usuario, email, perfil, situacao, senha_hash, ultimo_login FROM usuarios WHERE usuario = ? OR email = ? LIMIT 1', [$id, $id]);
        if (!$u) return null;
        $info = password_get_info((string)$u['senha_hash']);
        $janela = (int)config('seguranca.login_janela_seg');
        $falhas = (int)self::valor('SELECT COUNT(*) FROM login_tentativas WHERE chave IN (?, ?) AND sucesso = 0 AND criado_em > (NOW() - (?::integer * INTERVAL \'1 second\'))', [$u['usuario'], $u['email'], $janela]);
        return [
            'id' => (int)$u['id'], 'usuario' => $u['usuario'], 'email' => $u['email'], 'perfil' => $u['perfil'], 'situacao' => $u['situacao'],
            'card' => $u['perfil'] === 'cadete' ? 'Acesso do Cadete (esquerda)' : 'Acesso Institucional (direita)',
            'hash_valido' => $info['algo'] !== null && $info['algoName'] !== 'unknown',
            'falhas_recentes' => $falhas,
            'bloqueado' => $falhas >= (int)config('seguranca.login_max_tentativas'),
            'ultimo_login' => $u['ultimo_login'],
            '_hash' => (string)$u['senha_hash'],   // uso interno do bin/, nunca impresso
        ];
    }

    /** Remove o bloqueio temporário de login de uma conta (por usuário e e-mail). */
    public static function liberarBloqueio(string $usuario, string $email): int
    {
        return self::executar('DELETE FROM login_tentativas WHERE chave IN (?, ?)', [$usuario, $email]);
    }

    /** Define nova senha (já validada pela política) e audita, sem registrar a senha. */
    public static function redefinirSenha(int $id, string $usuario, string $senha): void
    {
        // Recupera o perfil REAL da conta, evitando afrouxar a política por entrada do usuário.
        $perfil = self::valor('SELECT perfil FROM usuarios WHERE id = ?', [$id]);
        if (!is_string($perfil)) throw new \DomainException('Conta não encontrada.');
        if (($p = PoliticaSenha::problema($senha, $usuario, $perfil)) !== null) throw new \DomainException($p);
        self::transacao(function () use ($id, $usuario, $senha): void {
            Usuario::atualizar($id, ['senha' => $senha]);
            Auditoria::registrar(null, 'senha_redefinida_cli', 'usuario', $id, ['usuario' => $usuario, 'origem' => 'bin/redefinir_senha.php']);
        });
    }
}
