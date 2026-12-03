<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Estado de paginação de uma listagem. Página e tamanho vêm da URL, mas são
 * sempre inteiros validados e limitados — nunca texto interpolado no SQL.
 */
final class Paginacao
{
    public int $total = 0;

    public function __construct(public int $pagina = 1, public readonly int $porPagina = 10)
    {
        $this->pagina = max(1, $pagina);
    }

    /** Lê ?pagina= e ?por= com validação (por ∈ lista permitida). */
    public static function daRequisicao(array $permitidos = [10, 20, 50], int $padrao = 10): self
    {
        $por = Request::inteiro('por', $padrao, 1, 500);
        if (!in_array($por, $permitidos, true)) $por = $padrao;
        return new self(Request::inteiro('pagina', 1, 1, 100000), $por);
    }

    /** Ajusta a página caso ultrapasse o total (ex.: ?pagina=999). */
    public function definirTotal(int $total): void
    {
        $this->total = $total;
        if ($this->pagina > $this->paginas()) $this->pagina = $this->paginas();
    }

    public function paginas(): int
    {
        return max(1, (int)ceil($this->total / $this->porPagina));
    }

    public function offset(): int
    {
        return ($this->pagina - 1) * $this->porPagina;
    }
}
