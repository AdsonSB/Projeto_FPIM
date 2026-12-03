<?php
/**
 * FPIM — Assistente de criação do ADMINISTRADOR técnico (perfil "admin").
 *
 * Não existe usuário/senha padrão no sistema: a primeira conta mestre só pode ser criada aqui,
 * por quem tem acesso ao servidor. Depois dela, as demais contas institucionais (diretoria,
 * docentes, funcionários) são criadas pelo site, no CRUD de Equipe, conforme a matriz RBAC.
 *
 * Windows (XAMPP + serviço MySQL80), no PowerShell ou no Prompt de Comando:
 *     C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\criar_admin.php
 * Linux/macOS:
 *     php bin/criar_admin.php
 *
 * Opções:
 *     --adicional        permite criar mais um administrador quando já existe algum
 *     --nao-interativo   automação: lê --nome, --usuario, --email e a senha de FPIM_ADMIN_SENHA
 *
 * Em qualquer pergunta, digite :sair para cancelar sem gravar nada.
 * Guia completo: docs/CRIACAO_ADMINISTRADOR.md
 *
 * Códigos de saída: 0 criado · 1 dados inválidos (modo não interativo) · 2 tentativas esgotadas
 *                   3 já existe administrador (use --adicional) · 4 ambiente/banco com problema
 *                   130 cancelado pelo operador
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{CanceladoNoTerminal, Terminal as T};
use App\Services\{ContaAdministrativa as Conta, PoliticaSenha};

const TENTATIVAS = 5;
$o = getopt('', ['nome:', 'usuario:', 'email:', 'adicional', 'nao-interativo', 'ajuda']);
if (isset($o['ajuda'])) { echo preg_replace('/^ \* ?/m', '', explode('*/', explode('/**', (string)file_get_contents(__FILE__), 2)[1], 2)[0]); exit(0); }
$naoInterativo = isset($o['nao-interativo']);

T::linha('');
T::linha('FPIM · Criação do administrador técnico');
T::linha(str_repeat('─', 52));

// 1) Ambiente -------------------------------------------------------------------------------
$falhou = false;
foreach (Conta::verificarAmbiente() as $c) {
    T::linha('  [' . ($c['ok'] ? 'ok' : '!!') . '] ' . $c['item'] . str_repeat(' ', max(1, 30 - preg_match_all('/./su', $c['item']))) . $c['detalhe']);
    $falhou = $falhou || !$c['ok'];
}
if ($falhou) {
    T::aviso("\nCorrija o item marcado com !! e execute novamente. Nada foi gravado.");
    exit(4);
}

// 2) Já existe administrador? -----------------------------------------------------------------
$admins = Conta::administradores();
if ($admins) {
    T::linha("\nJá existe administrador neste banco: " . implode(', ', array_map(fn($a) => "{$a['usuario']} ({$a['situacao']})", $admins)) . '.');
    if (!isset($o['adicional'])) {
        T::linha('Entre com essa conta pelo card "Acesso Institucional" do site.');
        T::linha('Esqueceu a senha?  php bin/redefinir_senha.php');
        T::linha('Diagnóstico de login sem expor segredos:  php bin/diagnostico_acesso.php');
        T::linha('Para criar mais um administrador mesmo assim, use a opção --adicional.');
        exit(3);
    }
    T::linha('Opção --adicional: será criado mais um administrador.');
}

// 3) Modo automação ----------------------------------------------------------------------------
if ($naoInterativo) {
    $d = ['nome_completo' => trim($o['nome'] ?? ''), 'usuario' => mb_strtolower(trim($o['usuario'] ?? '')),
          'email' => mb_strtolower(trim($o['email'] ?? '')), 'senha' => (string)getenv('FPIM_ADMIN_SENHA')];
    $erros = array_filter([
        'nome'    => Conta::problemaNome($d['nome_completo']),
        'usuario' => Conta::problemaUsuario($d['usuario']),
        'email'   => Conta::problemaEmail($d['email']),
        'senha'   => $d['senha'] === '' ? 'Defina a variável FPIM_ADMIN_SENHA.' : PoliticaSenha::problema($d['senha'], $d['usuario'], 'admin'),
    ]);
    foreach ($erros as $campo => $msg) T::aviso("  $campo: $msg");
    if ($erros) exit(1);
    $id = Conta::criarAdministrador($d);
    T::linha("Administrador \"{$d['usuario']}\" criado (id $id).");
    exit(0);
}
if (getenv('FPIM_ADMIN_SENHA') !== false) {
    T::aviso('Aviso: a variável FPIM_ADMIN_SENHA está definida neste terminal e será IGNORADA no modo interativo.');
    T::aviso('       (antes ela era usada em silêncio e podia causar recusas sem você perceber).');
}

// 4) Perguntas, campo a campo -----------------------------------------------------------------
/** Repete a pergunta até o valor ser aceito ou as tentativas acabarem. */
function perguntar(string $rotulo, callable $validar, ?callable $padrao = null): string
{
    for ($i = 1; $i <= TENTATIVAS; $i++) {
        $v = T::ler($rotulo, $padrao ? $padrao() : null);
        $p = $validar($v);
        if ($p === null) return $v;
        T::aviso("  ✗ $p" . ($i < TENTATIVAS ? ' Tente novamente.' : ''));
    }
    T::aviso("\nNúmero máximo de tentativas para \"$rotulo\". Nada foi gravado.");
    exit(2);
}

try {
    T::linha("\nResponda às perguntas (digite " . T::CANCELAR . ' para cancelar).');
    $nome = perguntar('Nome completo', fn(string $v) => Conta::problemaNome($v));

    T::linha('  Usuário: 3 a 30 caracteres, minúsculas sem acento, números, ponto, hífen ou sublinhado.');
    $usuario = perguntar('Nome de usuário', function (string $v): ?string {
        return Conta::problemaUsuario(mb_strtolower($v));
    }, fn() => Conta::sugerirUsuario($nome));
    $usuario = mb_strtolower($usuario);

    $email = mb_strtolower(perguntar('E-mail', fn(string $v) => Conta::problemaEmail(mb_strtolower($v))));

    // Senha: oculta. Se este terminal não permitir ocultar, o operador decide — nunca fingimos.
    T::linha("\nRequisitos da senha:");
    foreach (PoliticaSenha::requisitos('admin') as $r) T::linha("  • $r");
    $ocultar = true;
    $lerSenha = function (string $rotulo) use (&$ocultar): string {
        if ($ocultar) {
            try {
                return T::lerOculto($rotulo);
            } catch (CanceladoNoTerminal $e) {
                throw $e;
            } catch (\RuntimeException $e) {
                T::aviso('  ! Não foi possível ocultar a digitação neste terminal: ' . $e->getMessage());
                T::aviso('    Recomendado: cancelar e abrir o PowerShell ou o Prompt de Comando do Windows.');
                if (!T::confirmar('  Continuar com a senha VISÍVEL na tela?')) throw new CanceladoNoTerminal();
                $ocultar = false;
            }
        }
        T::aviso('  (atenção: a senha ficará visível enquanto você digita)');
        return T::paraUtf8(rtrim((string)fgets(STDIN), "\r\n"));
    };
    if (!T::interativo()) T::aviso('  Entrada redirecionada (não é um console): a senha não é digitada na tela.');
    $senha = null;
    for ($i = 1; $i <= TENTATIVAS && $senha === null; $i++) {
        $s = $lerSenha('Senha (não aparece enquanto digita)');
        if (($p = PoliticaSenha::problema($s, $usuario, 'admin')) !== null) { T::aviso("  ✗ $p"); continue; }
        $c = $lerSenha('Confirme a senha');
        if (!PoliticaSenha::confere($s, $c)) { T::aviso('  ✗ A confirmação não confere com a senha. Digite as duas novamente.'); continue; }
        $senha = $s;
    }
    if ($senha === null) { T::aviso("\nNúmero máximo de tentativas para a senha. Nada foi gravado."); exit(2); }

    // 5) Resumo e confirmação ---------------------------------------------------------------
    T::linha("\nConfira:");
    T::linha("  Nome .......: $nome");
    T::linha("  Usuário ....: $usuario");
    T::linha("  E-mail .....: $email");
    T::linha('  Perfil .....: admin (administrador técnico), situação ativo');
    if (!T::confirmar('Criar esta conta?')) throw new CanceladoNoTerminal();

    $id = Conta::criarAdministrador(['nome_completo' => $nome, 'usuario' => $usuario, 'email' => $email, 'senha' => $senha]);
    $senha = $s = $c = null;
} catch (CanceladoNoTerminal) {
    T::aviso("\nCancelado. Nada foi gravado.");
    exit(130);
} catch (\DomainException $e) {
    T::aviso("\nNão gravado: " . $e->getMessage());
    exit(1);
}

T::linha("\n✓ Administrador \"$usuario\" criado (id $id).");
T::linha('Próximos passos:');
T::linha('  1. Abra http://localhost/fpim/ → Portal do Cadete → card "Acesso Institucional".');
T::linha("  2. Entre com \"$usuario\" (ou o e-mail) e a senha que você acabou de definir.");
T::linha('  3. No menu Campus Digital, use "Equipe" para cadastrar a diretoria, docentes e funcionários.');
exit(0);
