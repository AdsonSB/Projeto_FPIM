<?php
declare(strict_types=1);
namespace App\Core;

/** O operador cancelou (:sair, Ctrl+C, Ctrl+Z/Ctrl+D). Nada deve ser gravado. */
final class CanceladoNoTerminal extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Operação cancelada pelo operador.');
    }
}
