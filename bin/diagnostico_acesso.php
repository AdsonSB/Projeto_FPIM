<?php
/**
 * FPIM — Diagnóstico de acesso (somente leitura, operador local).
 *
 * Responde "por que esta conta não entra?" sem mostrar senha ou hash:
 * banco em uso, contas por perfil, existência do usuário/e-mail, perfil, situação, card correto,
 * hash válido, bloqueio por tentativas e, opcionalmente, se uma senha digitada (oculta) confere.
 *
 *     C:\xampp\php\php.exe C:\xampp\htdocs\fpim\bin\diagnostico_acesso.php
 *     php bin/diagnostico_acesso.php [--login=usuario-ou-email] [--liberar-bloqueio]
 *
 * --liberar-bloqueio remove o bloqueio temporário de tentativas daquela conta (única escrita feita).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{CanceladoNoTerminal, Terminal as T};
use App\Services\ContaAdministrativa as Conta;

$o = getopt('', ['login:', 'liberar-bloqueio']);
T::linha("\nFPIM · Diagnóstico de acesso (somente leitura)");
T::linha(str_repeat('─', 52));
$falhou = false;
foreach (Conta::verificarAmbiente() as $c) {
    T::linha('  [' . ($c['ok'] ? 'ok' : '!!') . '] ' . $c['item'] . str_repeat(' ', max(1, 30 - preg_match_all('/./su', $c['item']))) . $c['detalhe']);
    $falhou = $falhou || !$c['ok'];
}
if ($falhou) exit(4);

$porPerfil = Conta::contasPorPerfil();
T::linha("\nContas neste banco: " . ($porPerfil ? implode(' · ', array_map(fn($p, $n) => "$p $n", array_keys($porPerfil), $porPerfil)) : 'nenhuma'));
if (!$porPerfil) {
    T::linha('  → Banco sem contas. Crie o administrador:  php bin/criar_admin.php');
    T::linha('    ou, após backup, a base DEMO:            php bin/popular_demo.php --verificar');
}
if (empty($porPerfil['diretoria'])) T::linha('  → Nenhuma conta de diretoria. Ela é criada pelo administrador no site (Campus Digital → Equipe) ou pela carga DEMO.');

try {
    $login = $o['login'] ?? T::ler("\nUsuário ou e-mail a diagnosticar (Enter para encerrar)", '');
    if ($login === '') exit(0);
    $d = Conta::diagnosticar($login);
    if (!$d) {
        T::linha("\n  ✗ Nenhuma conta com o usuário ou e-mail \"" . mb_strtolower(trim($login)) . '".');
        T::linha('    O site mostra a mesma mensagem genérica de "senha inválida" para não revelar quais contas existem.');
        T::linha('    Confira a digitação; se a conta nunca foi criada, veja docs/CRIACAO_ADMINISTRADOR.md.');
        exit(5);
    }
    T::linha("\n  Usuário ........ {$d['usuario']}");
    T::linha("  E-mail ......... {$d['email']}");
    T::linha("  Perfil ......... {$d['perfil']}");
    T::linha("  Situação ....... {$d['situacao']}" . ($d['situacao'] !== 'ativo' ? '   ✗ só contas ATIVAS entram (o administrador ativa em Cadetes/Equipe)' : '   ✓'));
    T::linha("  Card correto ... {$d['card']}");
    T::linha('  Senha gravada .. ' . ($d['hash_valido'] ? 'hash válido (password_hash) ✓' : '✗ formato inválido — redefina com bin/redefinir_senha.php'));
    T::linha("  Tentativas ..... {$d['falhas_recentes']} falha(s) na janela atual" . ($d['bloqueado'] ? '   ✗ BLOQUEADA temporariamente (espere 15 min ou use --liberar-bloqueio)' : '   ✓'));
    T::linha('  Último login ... ' . ($d['ultimo_login'] ?: 'nunca'));

    if (isset($o['liberar-bloqueio'])) {
        $n = Conta::liberarBloqueio($d['usuario'], $d['email']);
        T::linha("  → Bloqueio liberado ($n registro(s) de tentativa removido(s)).");
    }
    if (T::interativo() && T::confirmar("\nQuer testar uma senha (ela não aparece e não é gravada)?")) {
        $s = T::lerOculto('Senha');
        T::linha('  Resultado: ' . (password_verify($s, $d['_hash']) ? 'a senha CONFERE ✓ (se o site recusar, veja card, situação e bloqueio acima)' : 'a senha NÃO confere ✗ (use bin/redefinir_senha.php)'));
        $s = null;
    }
} catch (CanceladoNoTerminal) {
    exit(130);
} catch (\RuntimeException $e) {
    T::aviso('  ! ' . $e->getMessage());
    exit(4);
}
exit(0);
