<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Auditoria;
use App\Models\Usuario;
use App\Models\Academico;
use App\Models\Agenda;
use App\Models\Projeto;
use App\Models\VinculoFuncional;
use App\Models\Curso;
use App\Services\CadastroUsuario;

/**
 * "Meu painel" (?r=painel): página inicial personalizada por perfil, e "Meus dados" (?r=perfil).
 * Não confundir com o Dashboard Acadêmico (?r=dashboard, DashboardController), que é o relatório
 * gerencial de notas da diretoria/administração.
 * Cada perfil vê apenas o que é seu: cadete → suas matrículas e preferências; docente → contagem das
 * próprias turmas; diretoria/admin → atalhos de gestão. A troca de senha exige a senha atual.
 */
final class PainelController
{
    /** Painel conforme o perfil autenticado (decidido no servidor). */
    public function index(): void
    {
        $u = Auth::exigir();
        // Painéis separados por perfil: não se confia em parâmetros vindos da tela.
        match ($u['perfil']) {
            'admin' => View::render('painel/admin', [
                'titulo'=>'Administração geral','u'=>$u,
                'cadetes'=>Usuario::contarPorSituacao('cadete'),
                'professores'=>Usuario::contarPorSituacao('professor'),
                'diretores'=>Usuario::contarPorSituacao('diretoria'),
                'funcionarios'=>Usuario::contarPorSituacao('funcionario')
            ]),
            'diretoria' => View::render('painel/diretoria', [
                'titulo'=>'Painel da diretoria','u'=>$u,
                'cadetes'=>Usuario::contarPorSituacao('cadete'),
                'professores'=>Usuario::contarPorSituacao('professor'),
            ]),
            'funcionario' => View::render('painel/funcionario', [
                'titulo'=>'Portal funcional','u'=>$u,
                'vinculo'=>VinculoFuncional::buscar((int)$u['id']),
                'agenda'=>Agenda::proximos(5)
            ]),
            'professor' => View::render('painel/professor', [
                'titulo'=>'Painel docente','u'=>$u,
                'turmas'=>Academico::contarDoDocente((int)$u['id'])
            ]),
            default => View::render('painel/cadete', [
                'titulo'=>'Meu Campus Digital','u'=>$u,
                'resumo'=>Academico::resumoDoCadete((int)$u['id']),
                'ranking'=>Academico::posicao((int)$u['id']),
                'disciplinas'=>Academico::disciplinasDoCadete((int)$u['id']),
                'agenda'=>Agenda::proximos(4),
                'projetos'=>Projeto::abertos(4),
                'preferencia'=>Curso::preferenciaDoCadete((int)$u['id']),
            ]),
        };
    }

    /** Dados que o próprio usuário pode alterar: nome, e-mail e senha (exige a senha atual). */
    public function perfilForm(): void
    {
        $u = Auth::exigir();
        View::render('painel/perfil', ['titulo' => 'Meus dados', 'u' => $u, 'd' => $u, 'erros' => []]);
    }

    public function perfil(): void
    {
        $u = Auth::exigir();
        $in = CadastroUsuario::dados($_POST);
        $d = ['nome_completo' => $in['nome_completo'], 'usuario' => $u['usuario'], 'email' => $in['email'], 'senha' => $in['senha'],
              'senha_confirmacao' => $in['senha_confirmacao'], 'perfil' => $u['perfil'], 'situacao' => $u['situacao'], 'escola_id' => $u['escola_id']];
        $v = CadastroUsuario::validar($d, false, (int)$u['id'], $u['perfil'] !== 'cadete');
        $atual = (string)($_POST['senha_atual'] ?? '');
        if (!password_verify($atual, (string)Usuario::senhaHash((int)$u['id']))) $v->erro('senha_atual', 'Senha atual incorreta.');
        if (!$v->ok()) {
            View::render('painel/perfil', ['titulo' => 'Meus dados', 'u' => $u, 'd' => $d, 'erros' => $v->erros], 422);
            return;
        }
        $mud = ['nome_completo' => $d['nome_completo'], 'email' => $d['email']];
        if ($d['senha'] !== '') $mud['senha'] = $d['senha'];
        Usuario::atualizar((int)$u['id'], $mud);
        Auditoria::registrar((int)$u['id'], 'editou_proprio_perfil', 'usuario', (int)$u['id'], ['senha_alterada' => $d['senha'] !== '']);
        if ($d['senha'] !== '') \App\Core\Session::regenerar();
        flash('sucesso', 'Dados atualizados.');
        redirecionar('perfil');
    }
}
