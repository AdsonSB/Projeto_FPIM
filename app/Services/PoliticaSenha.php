<?php
declare(strict_types=1);
namespace App\Services;

/**
 * Regra central de senha compartilhada por cadastro web, terminal e redefinição.
 *
 * DEMONSTRAÇÃO FPIM — perfis admin e diretoria:
 *   mínimo 8 caracteres, uma letra MAIÚSCULA e um dígito.
 *   Não exige caractere especial, letra minúscula ou ausência do nome de usuário.
 *
 * Demais perfis permanecem na política acadêmica original:
 *   mínimo configurável (padrão 10), pelo menos uma letra e um dígito,
 *   sem conter o nome de usuário.
 *
 * Senhas sempre são armazenadas com password_hash() no Model Usuario.
 * A menor exigência institucional é APENAS para testes locais; não é recomendada
 * para colocar contas privilegiadas reais em produção.
 */
final class PoliticaSenha
{
    public const MAXIMO = 128;
    private const PERFIS_DEMONSTRACAO = ['admin', 'diretoria'];

    public static function institucional(?string $perfil = null): bool
    {
        return in_array($perfil, self::PERFIS_DEMONSTRACAO, true);
    }

    public static function minimo(?string $perfil = null): int
    {
        if (self::institucional($perfil)) return 8;
        return max(10, (int)(config('seguranca.senha_min') ?? 10));
    }

    /** Mensagem para formulários conforme o perfil que está sendo cadastrado. */
    public static function resumo(?string $perfil = null): string
    {
        if (self::institucional($perfil)) {
            return 'Mínimo 8 caracteres, com 1 letra maiúscula e 1 número.';
        }
        return 'Mínimo ' . self::minimo($perfil) . ' caracteres, com letras e números.';
    }

    /** @return list<string> Instruções para os assistentes do terminal. */
    public static function requisitos(?string $perfil = null): array
    {
        if (self::institucional($perfil)) {
            return [
                'pelo menos 8 caracteres (no máximo ' . self::MAXIMO . ')',
                'pelo menos 1 letra MAIÚSCULA e 1 número',
                'não são exigidos símbolos ou letras minúsculas',
                'regra simplificada apenas para testes da administração e diretoria',
            ];
        }
        return [
            'pelo menos ' . self::minimo($perfil) . ' caracteres (no máximo ' . self::MAXIMO . ')',
            'pelo menos uma letra e pelo menos um número',
            'não pode conter o nome de usuário',
            'espaços e acentos são aceitos; frases longas são as mais seguras',
        ];
    }

    /**
     * Devolve o primeiro problema identificado ou null se a senha for válida.
     * $perfil precisa ser fornecido pelo servidor, nunca confiado do navegador
     * para trocar a regra de uma conta existente.
     */
    public static function problema(string $senha, ?string $usuario = null, ?string $perfil = null): ?string
    {
        if (!mb_check_encoding($senha, 'UTF-8')) {
            return 'Senha com codificação inválida. Digite novamente.';
        }
        $n = mb_strlen($senha);
        $min = self::minimo($perfil);
        if ($n < $min) return "A senha deve ter pelo menos $min caracteres (foram $n).";
        if ($n > self::MAXIMO) return 'A senha deve ter no máximo ' . self::MAXIMO . " caracteres (foram $n).";

        if (self::institucional($perfil)) {
            if (!preg_match('/\p{Lu}/u', $senha)) return 'A senha precisa de pelo menos uma letra MAIÚSCULA.';
            if (!preg_match('/[0-9]/', $senha)) return 'A senha precisa de pelo menos um número.';
            return null;
        }

        $letra = (bool)preg_match('/\pL/u', $senha);
        $digito = (bool)preg_match('/\d/u', $senha);
        if (!$letra && !$digito) return 'A senha deve combinar letras e números (não há letras nem números).';
        if (!$letra) return 'A senha deve combinar letras e números (falta pelo menos uma letra).';
        if (!$digito) return 'A senha deve combinar letras e números (falta pelo menos um número).';
        if ($usuario !== null && mb_strlen($usuario) >= 3 && mb_stripos($senha, $usuario) !== false) {
            return 'A senha não pode conter o nome de usuário.';
        }
        return null;
    }

    public static function confere(string $senha, string $confirmacao): bool
    {
        return hash_equals($senha, $confirmacao);
    }
}
