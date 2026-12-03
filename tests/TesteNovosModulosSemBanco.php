<?php
/**
 * Testes de lógica pura, sem dependência de MySQL.
 * Uso: php tests/TesteNovosModulosSemBanco.php
 * Os testes PDO/integrados exigem MySQL 8 e a migration 003.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\OrientacaoVocacional;
use App\Policies\Permissoes;

$ok = 0;
$testar = static function (bool $expressao, string $descricao) use (&$ok): void {
    if (!$expressao) { fwrite(STDERR, "FALHA: $descricao\n"); exit(1); }
    $ok++;
    echo "OK: $descricao\n";
};

$testar(count(OrientacaoVocacional::QUESTOES) === 6, 'Quiz possui exatamente seis perguntas');
foreach (OrientacaoVocacional::QUESTOES as $i => $q) {
    $testar(count($q['opcoes'])===4, 'Pergunta '.($i+1).' tem quatro opções');
}
foreach (['a','b','c','d'] as $chave) {
    $respostas=array_fill_keys(['q1','q2','q3','q4','q5','q6'],$chave);
    $p=OrientacaoVocacional::pontuar($respostas);
    $testar(count($p)===8 && array_sum($p)>0 && max($p)>0, 'Pontuação consistente para opções '.$chave);
}
try { OrientacaoVocacional::pontuar(['q1'=>'a']); $falhou=false; }
catch (InvalidArgumentException $e) { $falhou=true; }
$testar($falhou,'Quiz rejeita respostas incompletas');
try { OrientacaoVocacional::pontuar(array_fill_keys(['q1','q2','q3','q4','q5','q6'],'z')); $falhou=false; }
catch (InvalidArgumentException $e) { $falhou=true; }
$testar($falhou,'Quiz rejeita alternativas adulteradas');
$testar(!Permissoes::administra('cadete') && !Permissoes::administra('professor'),'Cadete e docente não administram');
$testar(Permissoes::administra('admin') && Permissoes::administra('diretoria'),'Administração e diretoria têm gestão');
$testar(!Permissoes::editaEquipe('diretoria','admin'),'Diretoria não edita administrador');
$testar(!Permissoes::editaEquipe('diretoria','diretoria'),'Diretoria não eleva próprios poderes');
$testar(Permissoes::editaEquipe('diretoria','professor'),'Diretoria gerencia docentes');
$testar(!Permissoes::lancaNotas('cadete'),'Cadete não lança notas');
$testar(!Permissoes::administra('funcionario'), 'Funcionário não administra o sistema');
$testar(!Permissoes::lancaNotas('funcionario'), 'Funcionário não lança notas');
$testar(!Permissoes::editaEquipe('funcionario','professor'), 'Funcionário não altera docentes');
$testar(Permissoes::editaEquipe('diretoria','funcionario'), 'Diretoria pode gerir quadro funcional');
$testar(!Permissoes::editaEquipe('diretoria','admin'), 'Diretoria não altera administradores');
$testar(Permissoes::lancaNotas('professor'),'Docente pode lançar notas de turmas atribuídas');
echo "TOTAL: $ok testes de regras puras aprovados.\n";
