<?php
/**
 * FPIM — Redefinição de senha pelo operador local (terminal).
 *
 * Para quando a única conta administrativa esqueceu a senha (ou a senha da Direção da carga
 * DEMO foi perdida). Não existe recuperação por e-mail no site; este é o caminho oficial.
 * Pede a nova senha de forma oculta, aplica a política única, registra auditoria e libera o
 * bloqueio de tentativas. Não altera perfil, situação, usuário nem e-mail.
 *
 *     C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\redefinir_senha.php
 *     php bin/redefinir_senha.php [--login=usuario-ou-email]
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{CanceladoNoTerminal, Terminal as T};
use App\Services\{ContaAdministrativa as Conta, PoliticaSenha};

$o = getopt('', ['login:']);
T::linha("\nFPIM · Redefinir senha (operador local)");
T::linha(str_repeat('─', 52));
foreach (Conta::verificarAmbiente() as $c) {
    if (!$c['ok']) { T::aviso("  [!!] {$c['item']}: {$c['detalhe']}"); exit(4); }
}
try {
    $login = $o['login'] ?? T::ler('Usuário ou e-mail da conta');
    $d = Conta::diagnosticar($login);
    if (!$d) { T::aviso('  ✗ Conta não encontrada. Nada foi alterado.'); exit(5); }
    T::linha("  Conta: {$d['usuario']} · perfil {$d['perfil']} · situação {$d['situacao']}");
    T::linha('  Requisitos: ' . implode('; ', PoliticaSenha::requisitos($d['perfil'])) . '.');
    $nova = null;
    for ($i = 1; $i <= 5 && $nova === null; $i++) {
        $s = T::lerOculto('Nova senha (não aparece enquanto digita)');
        if (($p = PoliticaSenha::problema($s, $d['usuario'], $d['perfil'])) !== null) { T::aviso("  ✗ $p"); continue; }
        if (!PoliticaSenha::confere($s, T::lerOculto('Confirme a nova senha'))) { T::aviso('  ✗ A confirmação não confere. Digite as duas novamente.'); continue; }
        $nova = $s;
    }
    if ($nova === null) { T::aviso('Número máximo de tentativas. Nada foi alterado.'); exit(2); }
    if (!T::confirmar("Gravar a nova senha de \"{$d['usuario']}\"?")) throw new CanceladoNoTerminal();
    Conta::redefinirSenha($d['id'], $d['usuario'], $nova);
    Conta::liberarBloqueio($d['usuario'], $d['email']);
    $nova = $s = null;
    T::linha("  ✓ Senha redefinida. Entre pelo card {$d['card']}.");
    if ($d['situacao'] !== 'ativo') T::linha("  ! A conta está \"{$d['situacao']}\": ela continuará sem entrar até ser ativada.");
} catch (CanceladoNoTerminal) {
    T::aviso('Cancelado. Nada foi alterado.');
    exit(130);
} catch (\RuntimeException $e) {
    T::aviso('  ! ' . $e->getMessage());
    exit(4);
}
exit(0);
