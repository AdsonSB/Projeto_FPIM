<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\View;
use App\Models\{Curso,Escola};
use App\Services\OrientacaoVocacional;

/** Quiz público com pontuação auditável e indicação de cursos do catálogo real. */
final class OrientacaoController
{
    public function index(): void
    {
        View::render('orientacao/form',['titulo'=>'Descubra sua rota acadêmica','questoes'=>OrientacaoVocacional::QUESTOES,'erros'=>[]]);
    }
    public function resultado(): void
    {
        try { $pontos=OrientacaoVocacional::pontuar($_POST); }
        catch (\InvalidArgumentException $e) {
            View::render('orientacao/form',['titulo'=>'Descubra sua rota acadêmica','questoes'=>OrientacaoVocacional::QUESTOES,'erros'=>[$e->getMessage()]],422); return;
        }
        $lista=[]; $cursos=Curso::ativos(); $escolas=Escola::todas();
        $nomes=array_column($escolas,'nome','id');
        foreach ($pontos as $id=>$nota) {
            foreach ($cursos as $curso) {
                if ((int)$curso['escola_id']===(int)$id) {
                    $lista[]=['curso'=>$curso,'escola'=>$nomes[$id]??$curso['escola_nome'],'pontos'=>$nota];
                    break; // uma opção por escola, até três escolas diferentes
                }
            }
            if (count($lista)>=3) break;
        }
        // A origem só vale nesta sessão; o resultado não aprova ingresso.
        \App\Core\Session::iniciar();
        $_SESSION['orientacao_cursos']=array_column(array_column($lista,'curso'),'id');
        $_SESSION['orientacao_em']=time();
        View::render('orientacao/resultado',['titulo'=>'Sua rota no multiverso','lista'=>$lista,'pontos'=>$pontos]);
    }
}
