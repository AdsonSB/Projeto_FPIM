<?php
declare(strict_types=1);
namespace App\Core;

/** Validação no servidor. Acumula erros por campo. */
final class Validator
{
    public array $erros = [];

    public function obrigatorio(string $campo, ?string $v, string $rotulo): self
    {
        if ($v === null || trim($v) === '') $this->erros[$campo] = "$rotulo é obrigatório.";
        return $this;
    }

    public function tamanho(string $campo, ?string $v, int $min, int $max, string $rotulo): self
    {
        $n = mb_strlen((string)$v);
        if (!isset($this->erros[$campo]) && ($n < $min || $n > $max)) $this->erros[$campo] = "$rotulo deve ter entre $min e $max caracteres.";
        return $this;
    }

    public function regex(string $campo, ?string $v, string $padrao, string $msg): self
    {
        if (!isset($this->erros[$campo]) && !preg_match($padrao, (string)$v)) $this->erros[$campo] = $msg;
        return $this;
    }

    public function email(string $campo, ?string $v): self
    {
        if (!isset($this->erros[$campo]) && !filter_var($v, FILTER_VALIDATE_EMAIL)) $this->erros[$campo] = 'Informe um e-mail válido.';
        return $this;
    }

    public function emLista(string $campo, mixed $v, array $lista, string $rotulo): self
    {
        if (!isset($this->erros[$campo]) && !in_array($v, $lista, true)) $this->erros[$campo] = "$rotulo inválido.";
        return $this;
    }

    /**
     * Delega para a política única (App\Services\PoliticaSenha), a mesma usada pelo
     * terminal e pela carga DEMO, para que web e CLI nunca divirjam.
     *
     * @param string|null $usuario nome de usuário da conta (regra "não conter o usuário")
     */
    public function senha(string $campo, ?string $v, ?string $confirmacao, ?string $usuario = null, ?string $perfil = null): self
    {
        $v = (string)$v;
        $problema = \App\Services\PoliticaSenha::problema($v, $usuario, $perfil);
        if ($problema !== null) $this->erros[$campo] = $problema;
        elseif ($confirmacao !== null && !\App\Services\PoliticaSenha::confere($v, (string)$confirmacao)) {
            $this->erros[$campo . '_confirmacao'] = 'A confirmação não confere com a senha.';
        }
        return $this;
    }

    public function erro(string $campo, string $msg): self { $this->erros[$campo] = $msg; return $this; }

    public function ok(): bool { return !$this->erros; }
}
