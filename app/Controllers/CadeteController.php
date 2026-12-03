<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Paginacao, Request, Validator};
use App\Models\{Auditoria, Escola, Usuario};
use App\Policies\Permissoes;
use App\Services\CadastroUsuario;

/**
 * CRUD 1 — Cadetes. Somente diretoria e administração (matriz de permissões).
 * Toda consulta/alteração por ID passa por alvo(), que só aceita contas de perfil "cadete":
 * um ID de professor/admin nesta rota responde 404 (sem revelar que existe).
 */
final class CadeteController extends Controller
{
    private function gestor(): array
    {
        return Auth::exigir(...Permissoes::perfis('cadetes.gerir'));
    }

    private function alvo(): array
    {
        return Usuario::buscarComPerfil(Request::id(), ['cadete']) ?? $this->naoEncontrado('Cadete não encontrado');
    }

    /** SELECT com LIKE, filtros por situação e Escola, ordenação em lista branca e LIMIT/OFFSET. */
    public function index(): void
    {
        $u = $this->gestor();
        $f = [
            'perfis'   => ['cadete'],
            'q'        => Request::texto('q', 80),
            'campo'    => Request::opcao('campo', ['todos', 'nome', 'email', 'usuario', 'matricula'], 'todos'),
            'situacao' => Request::opcao('situacao', Usuario::SITUACOES),
            'escola'   => Request::inteiro('escola', 0, 0, 255),
            'ordem'    => Request::opcao('ordem', array_keys(Usuario::ORDENS), 'nome'),
            'dir'      => Request::opcao('dir', ['asc', 'desc'], 'asc'),
        ];
        // Apenas no CRUD de cadetes: cinco por página demonstram LIMIT/OFFSET com dez alunos.
        $pg = Paginacao::daRequisicao([5, 10, 20, 50], 5);
        $r = Usuario::listar($f, $pg);
        $this->render('cadetes/index', ['titulo' => 'Cadetes', 'u' => $u, 'f' => $f, 'pg' => $pg, 'itens' => $r['itens'], 'escolas' => Escola::todas()]);
    }

    public function ver(): void
    {
        $u = $this->gestor();
        $c = $this->alvo();
        $this->render('cadetes/ver', ['titulo' => $c['nome_completo'], 'u' => $u, 'c' => $c,
            'historico' => Permissoes::pode('auditoria.ler', $u) ? Auditoria::doAlvo('usuario', (int)$c['id']) : []]);
    }

    public function novoForm(): void
    {
        $u = $this->gestor();
        $this->render('cadetes/form', ['titulo' => 'Cadastrar cadete', 'u' => $u, 'd' => CadastroUsuario::dados(['situacao' => 'ativo']),
            'erros' => [], 'escolas' => Escola::todas(), 'novo' => true]);
    }

    /** INSERT: perfil é sempre forçado para "cadete" (staff tem CRUD próprio). */
    public function criar(): void
    {
        $u = $this->gestor();
        $d = CadastroUsuario::dados($_POST);
        $d['perfil'] = 'cadete';
        $v = CadastroUsuario::validar($d, true, null, true);
        if (!$v->ok()) {
            $this->render('cadetes/form', ['titulo' => 'Cadastrar cadete', 'u' => $u, 'd' => $d, 'erros' => $v->erros, 'escolas' => Escola::todas(), 'novo' => true], 422);
            return;
        }
        $id = Usuario::criar($d);
        Auditoria::registrar((int)$u['id'], 'criou', 'usuario', $id, ['perfil' => 'cadete', 'situacao' => $d['situacao']]);
        $this->voltar('cadetes.ver', 'sucesso', 'Cadete cadastrado com sucesso.', ['id' => $id]);
    }

    public function editarForm(): void
    {
        $u = $this->gestor();
        $c = $this->alvo();
        $this->render('cadetes/form', ['titulo' => 'Editar cadete', 'u' => $u, 'd' => $c + ['senha' => '', 'senha_confirmacao' => ''],
            'erros' => [], 'escolas' => Escola::todas(), 'novo' => false]);
    }

    /** UPDATE pelo ID: busca → valida → atualiza somente colunas permitidas. */
    public function atualizar(): void
    {
        $u = $this->gestor();
        $c = $this->alvo();
        $d = CadastroUsuario::dados($_POST);
        $d['perfil'] = 'cadete';
        $v = CadastroUsuario::validar($d, false, (int)$c['id'], true);
        if (!$v->ok()) {
            $this->render('cadetes/form', ['titulo' => 'Editar cadete', 'u' => $u, 'd' => ['id' => $c['id'], 'matricula' => $c['matricula']] + $d,
                'erros' => $v->erros, 'escolas' => Escola::todas(), 'novo' => false], 422);
            return;
        }
        $mud = ['nome_completo' => $d['nome_completo'], 'usuario' => $d['usuario'], 'email' => $d['email'], 'situacao' => $d['situacao'],
            'escola_id' => $d['escola_id'], 'desativado_em' => $d['situacao'] === 'inativo' ? ($c['desativado_em'] ?? date('Y-m-d H:i:s')) : null];
        if ($d['senha'] !== '') $mud['senha'] = $d['senha'];
        Usuario::atualizar((int)$c['id'], $mud);
        $alterados = array_keys(array_filter($mud, fn($val, $k) => !in_array($k, ['senha', 'desativado_em'], true) && (string)$val !== (string)($c[$k] ?? ''), ARRAY_FILTER_USE_BOTH));
        Auditoria::registrar((int)$u['id'], 'editou', 'usuario', (int)$c['id'], ['campos' => $alterados, 'senha_redefinida' => $d['senha'] !== '']);
        $this->voltar('cadetes.ver', 'sucesso', 'Alterações salvas.', ['id' => $c['id']]);
    }

    /** Ativar (aprovar pré-cadastro), suspender ou desativar. Desativar é a forma padrão de "remover". */
    public function situacao(): void
    {
        $u = $this->gestor();
        $c = $this->alvo();
        $nova = Request::opcao('situacao', Usuario::SITUACOES);
        if ($nova === '') $this->voltar('cadetes.ver', 'erro', 'Situação inválida.', ['id' => $c['id']]);
        Usuario::atualizar((int)$c['id'], ['situacao' => $nova, 'desativado_em' => $nova === 'inativo' ? date('Y-m-d H:i:s') : null]);
        Auditoria::registrar((int)$u['id'], 'situacao', 'usuario', (int)$c['id'], ['de' => $c['situacao'], 'para' => $nova]);
        $this->voltar('cadetes.ver', 'sucesso', 'Situação alterada para “' . $nova . '”.', ['id' => $c['id']]);
    }

    public function excluirForm(): void
    {
        $u = $this->gestor();
        $this->render('cadetes/excluir', ['titulo' => 'Excluir definitivamente', 'u' => $u, 'c' => $this->alvo(), 'erro' => null]);
    }

    /**
     * DELETE físico controlado: só cadastros pendentes ou inativos, confirmação digitando o usuário,
     * e o banco recusa (FK RESTRICT) se houver matrículas/inscrições — o histórico acadêmico nunca é apagado.
     */
    public function excluir(): void
    {
        $u = $this->gestor();
        $c = $this->alvo();
        $erro = null;
        if (!in_array($c['situacao'], ['pendente', 'inativo'], true)) $erro = 'Desative o cadastro antes de excluí-lo definitivamente.';
        elseif (!hash_equals($c['usuario'], mb_strtolower(Request::texto('confirmacao', 60)))) $erro = 'Digite exatamente o nome de usuário para confirmar.';
        else {
            try {
                Usuario::excluir((int)$c['id']);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23503') throw $e;
                $erro = 'Há registros acadêmicos vinculados a este cadete (matrículas ou projetos); ele só pode ser desativado.';
            }
        }
        if ($erro) { $this->render('cadetes/excluir', ['titulo' => 'Excluir definitivamente', 'u' => $u, 'c' => $c, 'erro' => $erro], 422); return; }
        Auditoria::registrar((int)$u['id'], 'excluiu', 'usuario', (int)$c['id'], ['usuario' => $c['usuario'], 'matricula' => $c['matricula']]);
        $this->voltar('cadetes', 'sucesso', 'Cadastro excluído definitivamente.');
    }
}
