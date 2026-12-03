<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Validator;
use App\Models\Escola;
use App\Models\Usuario;

/**
 * Regras de cadastro e edição de contas.
 * - Colaboradores usam perfis próprios; funcionários não recebem privilégios administrativos.
 * - Cadete precisa de vínculo com uma das oito Escolas Superiores oficiais.
 * - Autocadastro público entra como cadete "pendente" (o ingresso exige aprovação — prova ≥ 80%, regra documentada);
 *   a administração ativa a conta. Só contas "ativas" fazem login.
 */
final class CadastroUsuario
{
    /** Regras de identidade compartilhadas pela web e pelos assistentes do terminal (bin/). */
    public const REGEX_NOME = "/^[\\pL][\\pL\\s'.-]+$/u";
    public const MSG_NOME = 'Use apenas letras, espaços, apóstrofo, ponto ou hífen no nome.';
    
public const REGEX_USUARIO =
    '/^[A-Za-z0-9][A-Za-z0-9._ -]{1,28}[A-Za-z0-9]$/';

public const MSG_USUARIO =
    'O nome de usuário deve ter entre 3 e 30 caracteres. '
    . 'São permitidas letras maiúsculas e minúsculas, '
    . 'números, espaços internos, ponto, hífen e sublinhado.';


    /** Normaliza a entrada bruta do formulário. */
    public static function dados(array $in): array
    {
        $t = static fn($k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        return [
            'nome_completo' => preg_replace('/\s+/u', ' ', $t('nome_completo')),
            'usuario'       => mb_strtolower($t('usuario')),
            'email'         => mb_strtolower($t('email')),
            'senha'         => is_string($in['senha'] ?? null) ? $in['senha'] : '',
            'senha_confirmacao' => is_string($in['senha_confirmacao'] ?? null) ? $in['senha_confirmacao'] : '',
            'perfil'        => $t('perfil') ?: 'cadete',
            'situacao'      => $t('situacao') ?: 'pendente',
            'escola_id'     => ctype_digit($t('escola_id')) ? (int)$t('escola_id') : null,
        ];
    }

    /** @param bool $novo  criação (senha obrigatória) ou edição (senha opcional) */
    public static function validar(array $d, bool $novo, ?int $id = null, bool $admin = false): Validator
    {
        $v = new Validator();
        $v->obrigatorio('nome_completo', $d['nome_completo'], 'Nome completo')
          ->tamanho('nome_completo', $d['nome_completo'], 5, 120, 'Nome completo')
          ->regex('nome_completo', $d['nome_completo'], self::REGEX_NOME, self::MSG_NOME)
          ->obrigatorio('usuario', $d['usuario'], 'Nome de usuário')
          ->regex('usuario', $d['usuario'], self::REGEX_USUARIO, self::MSG_USUARIO)
          ->obrigatorio('email', $d['email'], 'E-mail')->email('email', $d['email'])->tamanho('email', $d['email'], 5, 160, 'E-mail');
        if ($novo || $d['senha'] !== '') $v->senha('senha', $d['senha'], $d['senha_confirmacao'], $d['usuario'] ?: null, $d['perfil']);
        if ($admin) {
            $v->emLista('perfil', $d['perfil'], Usuario::PERFIS, 'Perfil')->emLista('situacao', $d['situacao'], Usuario::SITUACOES, 'Situação');
        }
        if ($d['perfil'] === 'cadete' || !$admin) {
            if (!$d['escola_id'] || !in_array($d['escola_id'], Escola::ids(), true)) $v->erro('escola_id', 'Escolha uma das oito Escolas Superiores.');
        } elseif ($d['escola_id'] && !in_array($d['escola_id'], Escola::ids(), true)) {
            $v->erro('escola_id', 'Escola Superior inválida.');
        }
        if (!isset($v->erros['usuario']) && Usuario::existe('usuario', $d['usuario'], $id)) $v->erro('usuario', 'Este nome de usuário já está em uso.');
        if (!isset($v->erros['email']) && Usuario::existe('email', $d['email'], $id)) $v->erro('email', 'Este e-mail já está cadastrado.');
        return $v;
    }
}
