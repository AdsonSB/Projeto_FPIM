<?php
/**
 * Testes SEM banco: política de senhas, leitura no terminal (UTF-8 e script do PowerShell do Windows)
 * e modelo de navegação por perfil. Uso: php tests/TesteAssistentesSemBanco.php
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Terminal;
use App\Services\{Navegacao, PoliticaSenha};

$ok = 0; $falhas = [];
function caso(string $nome, bool $cond) { global $ok, $falhas; if ($cond) $ok++; else $falhas[] = $nome; echo ($cond ? 'PASS ' : 'FAIL ') . $nome . PHP_EOL; }

// ---- Política única de senhas
caso('mínimo global é 10 (nunca reduzido)', PoliticaSenha::minimo() === 10);
caso('9 caracteres recusados', str_contains((string)PoliticaSenha::problema('abcdefg12'), 'pelo menos 10'));
caso('mensagem informa quantos caracteres vieram', str_contains((string)PoliticaSenha::problema('abc123'), 'foram 6'));
caso('sem número: motivo específico', str_contains((string)PoliticaSenha::problema('somenteletras'), 'falta pelo menos um número'));
caso('sem letra: motivo específico', str_contains((string)PoliticaSenha::problema('1234567890'), 'falta pelo menos uma letra'));
caso('129 caracteres recusados', str_contains((string)PoliticaSenha::problema(str_repeat('a', 128) . '1'), 'no máximo 128'));
caso('128 caracteres aceitos', PoliticaSenha::problema(str_repeat('a', 127) . '1') === null);
caso('acentos contam como letras (Navegação2026)', PoliticaSenha::problema('Navegação2026') === null);
caso('frase com espaços aceita', PoliticaSenha::problema('Órbita Lunar 2026 segura') === null);
caso('não pode conter o usuário (sem diferenciar maiúsculas)', str_contains((string)PoliticaSenha::problema('Xana.Souza99', 'ana.souza'), 'nome de usuário'));
caso('bytes não-UTF-8 recusados com orientação (não "faltam letras")', str_contains((string)PoliticaSenha::problema("Navega\x87\xc6o2026"), 'codificação'));
caso('confirmação compara exatamente (espaço extra difere)', !PoliticaSenha::confere('Senha 2026x', 'Senha 2026x ') && PoliticaSenha::confere('Senha 2026x', 'Senha 2026x'));
$v = (new App\Core\Validator())->senha('senha', 'curta1', 'curta1');
caso('Validator (formulários web) usa a mesma política', isset($v->erros['senha']) && str_contains($v->erros['senha'], 'pelo menos 10'));

// ---- Perfis institucionais (somente admin/diretoria): mínimo 8, MAIÚSCULA e número
caso('admin: mínimo 8, separado do mínimo 10 global', PoliticaSenha::minimo('admin') === 8 && PoliticaSenha::minimo() === 10);
caso('diretoria: mínimo 8', PoliticaSenha::minimo('diretoria') === 8);
caso('admin: senha A1234567 de 8 caracteres aceita', PoliticaSenha::problema('A1234567', 'gestor', 'admin') === null);
caso('diretoria: senha A12345678 de 9 caracteres aceita', PoliticaSenha::problema('A12345678', 'direcao.geral', 'diretoria') === null);
caso('admin: 7 caracteres recusados', str_contains((string)PoliticaSenha::problema('A123456', 'gestor', 'admin'), 'pelo menos 8'));
caso('admin: sem letra maiúscula recusado', str_contains((string)PoliticaSenha::problema('abc12345', 'gestor', 'admin'), 'MAIÚSCULA'));
caso('admin: sem número recusado', str_contains((string)PoliticaSenha::problema('Abcdefgh', 'gestor', 'admin'), 'número'));
caso('diretoria: não exige símbolo nem minúscula', PoliticaSenha::problema('ABCDEFG1', 'gestor', 'diretoria') === null);
caso('cadete não recebe a regra facilitada', PoliticaSenha::problema('A1234567', 'aluno', 'cadete') !== null);
caso('docente não recebe a regra facilitada', PoliticaSenha::problema('A1234567', 'prof', 'professor') !== null);
caso('validação web: admin aceita padrão institucional', !(new App\Core\Validator())->senha('senha','A1234567','A1234567','gestor','admin')->erros);
caso('validação web: cadete recusa padrão institucional', isset((new App\Core\Validator())->senha('senha','A1234567','A1234567','aluno','cadete')->erros['senha']));

// ---- Terminal: UTF-8 e script do Windows
caso('texto UTF-8 válido não é alterado', Terminal::paraUtf8('Ação 2026') === 'Ação 2026');
caso('fora do Windows, bytes inválidos não são "consertados" em silêncio', !mb_check_encoding(Terminal::paraUtf8("a\x87b"), 'UTF-8') || Terminal::ehWindows());
$cmd = Terminal::comandoPowerShell("Senha (não aparece) d'Ávila");
caso('PowerShell chamado sem perfil e com -EncodedCommand', str_starts_with($cmd, 'powershell.exe -NoProfile -NoLogo -EncodedCommand '));
$script = mb_convert_encoding(base64_decode(substr($cmd, strrpos($cmd, ' ') + 1), true), 'UTF-8', 'UTF-16LE');
caso('script usa Read-Host -AsSecureString (digitação oculta)', str_contains($script, 'Read-Host -AsSecureString'));
caso('script devolve Base64 de bytes UTF-8 (acentos preservados)', str_contains($script, '[Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($p))'));
caso('script apaga a cópia da senha da memória (ZeroFreeBSTR)', str_contains($script, 'ZeroFreeBSTR'));
caso('rótulo com acento e apóstrofo chega íntegro e escapado', str_contains($script, "-Prompt 'Senha (não aparece) d''Ávila'"));
caso('nenhuma senha na linha de comando (só o script)', !preg_match('/senha\s*=/i', $cmd));
caso('alternativa pwsh.exe', str_starts_with(Terminal::comandoPowerShell('x', 'pwsh.exe'), 'pwsh.exe '));

// ---- Navegação declarativa por perfil
$u = fn(string $p, string $s = 'ativo') => ['id' => 1, 'perfil' => $p, 'situacao' => $s, 'usuario' => 'x', 'nome_completo' => 'X'];
$rot = fn(array $itens) => array_column($itens, 'rotulo');
foreach (['admin', 'diretoria'] as $p) {
    caso("$p: Dashboard Acadêmico no topo e no Campus", $rot(Navegacao::topo($u($p), '')) === ['Dashboard Acadêmico'] && in_array('Dashboard Acadêmico', $rot(Navegacao::campus($u($p), '')), true));
}
foreach (['professor', 'funcionario', 'cadete'] as $p) {
    caso("$p: sem Dashboard Acadêmico", !Navegacao::topo($u($p), '') && !in_array('Dashboard Acadêmico', $rot(Navegacao::campus($u($p), '')), true));
}
caso('visitante: nenhum item', !Navegacao::topo(null, '') && !Navegacao::campus(null, ''));
caso('conta suspensa: nenhum item (a política exige ativo)', !Navegacao::topo($u('admin', 'suspenso'), ''));
caso('professor vê Diário acadêmico, não vê Cadetes/Equipe', in_array('Diário acadêmico', $rot(Navegacao::campus($u('professor'), '')), true) && !array_intersect(['Cadetes', 'Equipe'], $rot(Navegacao::campus($u('professor'), ''))));
caso('cadete vê Projetos (inscrição), não vê Cursos', in_array('Projetos', $rot(Navegacao::campus($u('cadete'), '')), true) && !in_array('Cursos', $rot(Navegacao::campus($u('cadete'), '')), true));
$atual = array_values(array_filter(Navegacao::campus($u('diretoria'), 'dashboard.disciplina'), fn($i) => $i['atual']));
caso('rota filha (dashboard.disciplina) marca o item Dashboard como atual', count($atual) === 1 && $atual[0]['rotulo'] === 'Dashboard Acadêmico');
caso('rota "dashboardx" NÃO marca Dashboard (prefixo exato)', !array_filter(Navegacao::campus($u('diretoria'), 'dashboardx'), fn($i) => $i['atual']));

echo PHP_EOL . ($falhas ? 'FALHAS: ' . count($falhas) . PHP_EOL : "TOTAL: $ok testes sem banco aprovados." . PHP_EOL);
exit($falhas ? 1 : 0);
