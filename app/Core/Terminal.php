<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Entrada e saída dos assistentes de linha de comando (bin/*.php).
 *
 * Resolve três problemas encontrados no Windows durante a criação do primeiro administrador:
 *  1. a senha aparecia na tela: no Windows não existe `stty -echo`. Aqui a leitura oculta usa o
 *     prompt seguro do PowerShell (Read-Host -AsSecureString) iniciado por -EncodedCommand, de modo
 *     que a senha não passa pela linha de comando, não vai para o histórico e volta ao PHP por um
 *     pipe, em Base64 de bytes UTF-8 (imune à página de código do console);
 *  2. senhas com acento eram recusadas com "deve combinar letras e números": o console do Windows
 *     entrega bytes na página de código OEM (CP850 em pt-BR), que não são UTF-8 válido. paraUtf8()
 *     converte para UTF-8 — o mesmo que o navegador enviará depois no formulário de login;
 *  3. o programa terminava no primeiro erro: os assistentes agora repetem só o campo inválido.
 *
 * Nunca ecoa, registra ou devolve em mensagem o conteúdo de um campo oculto.
 */
final class Terminal
{
    /** Palavra que cancela o assistente em qualquer pergunta. */
    public const CANCELAR = ':sair';

    public static function ehWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /** STDIN é um terminal de verdade (e não um pipe/arquivo de automação)? */
    public static function interativo(): bool
    {
        return function_exists('stream_isatty') && @stream_isatty(STDIN);
    }

    public static function linha(string $texto = ''): void
    {
        fwrite(STDOUT, $texto . PHP_EOL);
    }

    public static function aviso(string $texto): void
    {
        fwrite(STDERR, $texto . PHP_EOL);
    }

    /**
     * Lê um campo visível. Enter vazio devolve $padrao (quando informado).
     * @throws CanceladoNoTerminal quando o operador digita :sair ou a entrada termina (Ctrl+Z / Ctrl+D)
     */
    public static function ler(string $rotulo, ?string $padrao = null): string
    {
        fwrite(STDOUT, $rotulo . ($padrao !== null && $padrao !== '' ? " [$padrao]" : '') . ': ');
        $v = self::lerLinha();
        if ($v === null) throw new CanceladoNoTerminal();
        $v = trim($v);
        if ($v === self::CANCELAR) throw new CanceladoNoTerminal();
        return $v === '' && $padrao !== null ? $padrao : $v;
    }

    /**
     * Lê um campo sem exibi-lo. Espaços nas pontas são preservados (fazem parte da senha).
     *
     * @throws CanceladoNoTerminal
     * @throws \RuntimeException quando este terminal não permite ocultar (o chamador decide se continua)
     */
    public static function lerOculto(string $rotulo): string
    {
        if (!self::interativo()) {
            // Automação/teste: a entrada vem de um pipe, nada é digitado na tela.
            fwrite(STDOUT, $rotulo . ': ');
            $v = self::lerLinha();
            fwrite(STDOUT, PHP_EOL);
            if ($v === null) throw new CanceladoNoTerminal();
            if (trim($v) === self::CANCELAR) throw new CanceladoNoTerminal();
            return $v;
        }
        $v = self::ehWindows() ? self::ocultoWindows($rotulo) : self::ocultoUnix($rotulo);
        if (trim($v) === self::CANCELAR) throw new CanceladoNoTerminal();
        return $v;
    }

    /** Pergunta sim/não. Só "s"/"sim" confirma quando o padrão é não. */
    public static function confirmar(string $pergunta, bool $padrao = false): bool
    {
        $r = mb_strtolower(self::ler($pergunta . ($padrao ? ' (S/n)' : ' (s/N)')));
        if ($r === '') return $padrao;
        return in_array($r, ['s', 'sim', 'y', 'yes'], true);
    }

    /**
     * Converte o texto digitado para UTF-8.
     * No Windows o console pode entregar bytes da página de código OEM; em outros sistemas um
     * texto inválido é devolvido como veio e a validação recusa com mensagem própria.
     */
    public static function paraUtf8(string $s): string
    {
        if (!mb_check_encoding($s, 'UTF-8')) {
            if (self::ehWindows() && function_exists('sapi_windows_cp_conv') && function_exists('sapi_windows_cp_get')) {
                $c = @sapi_windows_cp_conv(sapi_windows_cp_get('oem'), 65001, $s);
                if (is_string($c) && mb_check_encoding($c, 'UTF-8')) $s = $c;
            } elseif (self::ehWindows()) {
                $s = mb_convert_encoding($s, 'UTF-8', 'CP850');
            }
        }
        if (class_exists(\Normalizer::class) && mb_check_encoding($s, 'UTF-8')) {
            $n = \Normalizer::normalize($s, \Normalizer::FORM_C);
            if (is_string($n)) $s = $n;
        }
        return $s;
    }

    /** Lê uma linha e remove apenas a quebra de linha final. null = fim da entrada. */
    private static function lerLinha(): ?string
    {
        $v = fgets(STDIN);
        if ($v === false) return null;
        return self::paraUtf8(rtrim($v, "\r\n"));
    }

    private static function ocultoUnix(string $rotulo): string
    {
        fwrite(STDOUT, $rotulo . ': ');
        $estado = trim((string)shell_exec('stty -g 2>/dev/null'));
        if ($estado === '') throw new \RuntimeException('Não foi possível desligar o eco deste terminal (stty indisponível).');
        $restaurar = static function () use ($estado): void { shell_exec('stty ' . escapeshellarg($estado) . ' 2>/dev/null'); };
        register_shutdown_function($restaurar);
        if (function_exists('pcntl_signal')) {          // Ctrl+C no meio da digitação não deixa o terminal "mudo"
            pcntl_async_signals(true);
            pcntl_signal(SIGINT, static function () use ($restaurar): void { $restaurar(); fwrite(STDERR, PHP_EOL . 'Cancelado. Nada foi gravado.' . PHP_EOL); exit(130); }, false); // false: interrompe a leitura bloqueada
        }
        shell_exec('stty -echo 2>/dev/null');
        try {
            // Espera em fatias de 250 ms: uma leitura bloqueante impediria o PHP de atender o Ctrl+C.
            do { $r = [STDIN]; $w = $x = null; } while (@stream_select($r, $w, $x, 0, 250000) === 0);
            $v = self::lerLinha();
        } finally {
            $restaurar();
            fwrite(STDOUT, PHP_EOL);
        }
        if ($v === null) throw new CanceladoNoTerminal();
        return $v;
    }

    /**
     * Comando do PowerShell que lê a senha de forma oculta e a devolve em Base64 (bytes UTF-8).
     * Público para ser verificado pelos testes sem Windows (tests/TesteAssistentesSemBanco.php).
     * A senha nunca aparece na linha de comando: só o script (codificado em UTF-16LE/Base64).
     */
    public static function comandoPowerShell(string $rotulo, string $exe = 'powershell.exe'): string
    {
        $prompt = str_replace("'", "''", $rotulo);
        $script = "\$ErrorActionPreference='Stop';"
            . "\$s=Read-Host -AsSecureString -Prompt '$prompt';"
            . "\$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR(\$s);"
            . "try{\$p=[Runtime.InteropServices.Marshal]::PtrToStringBSTR(\$b)}finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR(\$b)};"
            . "[Console]::Out.Write('FPIM-OK:'+[Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes(\$p)))";
        return $exe . ' -NoProfile -NoLogo -EncodedCommand ' . base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
    }

    private static function ocultoWindows(string $rotulo): string
    {
        foreach (['powershell.exe', 'pwsh.exe'] as $exe) {
            $saida = shell_exec(self::comandoPowerShell($rotulo, $exe));
            if (is_string($saida) && str_starts_with(trim($saida), 'FPIM-OK:')) {
                $v = base64_decode(substr(trim($saida), 8), true);
                if ($v === false) break;
                return $v;
            }
        }
        // Ctrl+C dentro do PowerShell também cai aqui; tratar como cancelamento é o mais seguro.
        throw new \RuntimeException('O PowerShell não devolveu a senha (cancelado ou indisponível).');
    }
}
