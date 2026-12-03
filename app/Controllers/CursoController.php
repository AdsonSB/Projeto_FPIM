<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Paginacao, Request, Validator};
use App\Models\{Auditoria, Curso, Escola};
use App\Policies\Permissoes;

/**
 * CRUD 2 — Cursos Superiores.
 * Visitante/cadete: catálogo público (somente cursos ativos). Diretoria/admin: gestão completa.
 */
final class CursoController extends Controller
{
    /** SELECT: busca LIKE, filtros (escola, status), ordenação e paginação. */
    public function index(): void
    {
        $u = Auth::usuario();
        $gestor = Permissoes::pode('cursos.gerir', $u);
        $f = [
            'q'      => Request::texto('q', 80),
            'escola' => Request::inteiro('escola', 0, 0, 255),
            'status' => $gestor ? Request::opcao('status', ['ativo', 'inativo']) : '',
            'ordem'  => Request::opcao('ordem', array_keys(Curso::ORDENS), 'nome'),
        ];
        $pg = Paginacao::daRequisicao([10, 20, 50], 10);
        $r = Curso::listar($f, $pg, !$gestor);
        $this->render('cursos/index', ['titulo' => 'Cursos Superiores', 'cursos' => $r['itens'], 'f' => $f, 'pg' => $pg,
            'escolas' => Escola::todas(), 'gestor' => $gestor]);
    }

    /** Detalhe público de um curso ativo (gestão vê também inativos). */
    public function ver(): void
    {
        $c = Curso::buscar(Request::id());
        if (!$c || (!$c['ativo'] && !Permissoes::pode('cursos.gerir', Auth::usuario()))) $this->naoEncontrado('Curso não encontrado');
        $this->render('cursos/ver', ['titulo' => $c['nome'], 'c' => $c, 'gestor' => Permissoes::pode('cursos.gerir', Auth::usuario())]);
    }

    public function form(): void
    {
        Auth::exigir(...Permissoes::perfis('cursos.gerir'));
        $id = Request::id();
        $d = $id ? Curso::buscar($id) : ['ativo' => 1, 'semestres' => 6];
        if (!$d) $this->naoEncontrado('Curso não encontrado');
        $this->render('cursos/form', ['titulo' => $id ? 'Editar curso' : 'Novo curso', 'd' => $d, 'escolas' => Escola::todas(), 'erros' => []]);
    }

    /** INSERT (sem id) ou UPDATE (com id), com validação completa no servidor. */
    public function salvar(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('cursos.gerir'));
        $id = Request::id();
        $antes = $id ? Curso::buscar($id) : null;
        if ($id && !$antes) $this->naoEncontrado('Curso não encontrado');
        $d = [
            'codigo'    => mb_strtoupper(Request::texto('codigo', 40)),
            'nome'      => preg_replace('/\s+/u', ' ', Request::texto('nome', 200)),
            'descricao' => Request::texto('descricao', 4000),
            'escola_id' => Request::inteiro('escola_id', 0, 0, 255),
            'semestres' => Request::inteiro('semestres', 0, 0, 99),
            'ativo'     => Request::texto('ativo') === '1' ? 1 : 0,
        ];
        $v = new Validator();
        $v->regex('codigo', $d['codigo'], '/^[A-Z0-9]{2,6}-[A-Z0-9]{2,12}$/', 'Código no formato SIGLA-NÚMERO (ex.: PIL-101).');
        $v->obrigatorio('nome', $d['nome'], 'Nome')->tamanho('nome', $d['nome'], 5, 120, 'Nome');
        $v->tamanho('descricao', $d['descricao'], 20, 3000, 'Descrição');
        if (!Escola::existe($d['escola_id'])) $v->erro('escola_id', 'Selecione uma das oito Escolas Superiores.');
        if ($d['semestres'] < 1 || $d['semestres'] > 12) $v->erro('semestres', 'Informe de 1 a 12 semestres.');
        if (!isset($v->erros['codigo']) && Curso::codigoExiste($d['codigo'], $id ?: null)) $v->erro('codigo', 'Já existe um curso com este código.');
        if (!$v->ok()) {
            $this->render('cursos/form', ['titulo' => $id ? 'Editar curso' : 'Novo curso', 'd' => ['id' => $id] + $d, 'escolas' => Escola::todas(), 'erros' => $v->erros], 422);
            return;
        }
        try {
            if ($id) Curso::atualizar($id, $d); else $id = Curso::inserir($d);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;   // corrida: código criado por outra pessoa no mesmo instante
            $this->render('cursos/form', ['titulo' => 'Curso', 'd' => ['id' => $id] + $d, 'escolas' => Escola::todas(),
                'erros' => ['codigo' => 'Já existe um curso com este código.']], 422);
            return;
        }
        Auditoria::registrar((int)$u['id'], $antes ? 'editou_curso' : 'criou_curso', 'curso', $id, ['codigo' => $d['codigo']]);
        $this->voltar('cursos.ver', 'sucesso', $antes ? 'Curso atualizado.' : 'Curso cadastrado.', ['id' => $id]);
    }

    /** Página de confirmação da exclusão (o DELETE só ocorre por POST). */
    public function excluirForm(): void
    {
        Auth::exigir(...Permissoes::perfis('cursos.gerir'));
        $c = Curso::buscar(Request::id()) ?? $this->naoEncontrado('Curso não encontrado');
        $this->render('cursos/excluir', ['titulo' => 'Excluir curso', 'c' => $c, 'erro' => null]);
    }

    /** DELETE físico confirmado pelo código do curso; bloqueado pelo banco se houver vínculos. */
    public function excluir(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('cursos.gerir'));
        $c = Curso::buscar(Request::id()) ?? $this->naoEncontrado('Curso não encontrado');
        $erro = null;
        if (!hash_equals($c['codigo'], mb_strtoupper(Request::texto('confirmacao', 40)))) $erro = 'Digite exatamente o código do curso para confirmar.';
        else {
            try {
                Curso::excluir((int)$c['id']);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23503') throw $e;
                $erro = 'Este curso tem disciplinas ou candidatos vinculados. Para preservar o histórico, edite-o e marque como inativo.';
            }
        }
        if ($erro) { $this->render('cursos/excluir', ['titulo' => 'Excluir curso', 'c' => $c, 'erro' => $erro], 422); return; }
        Auditoria::registrar((int)$u['id'], 'excluiu_curso', 'curso', (int)$c['id'], ['codigo' => $c['codigo'], 'nome' => $c['nome']]);
        $this->voltar('cursos', 'sucesso', 'Curso “' . $c['nome'] . '” excluído definitivamente.');
    }
}
