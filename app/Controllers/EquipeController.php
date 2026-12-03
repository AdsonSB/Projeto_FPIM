<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Paginacao, Request};
use App\Models\{Auditoria, Escola, Usuario, VinculoFuncional};
use App\Policies\Permissoes;
use App\Services\{CadastroUsuario, GestaoEquipe};

/**
 * CRUD 3 — Equipe institucional (docentes, diretoria, administração, funcionários).
 * Diretoria gere professores e funcionários; contas de diretoria/admin só pelo administrador.
 * Cadetes nunca passam por aqui (404).
 */
final class EquipeController extends Controller
{
    private function gestor(): array
    {
        return Auth::exigir(...Permissoes::perfis('equipe.listar'));
    }

    private function alvo(): array
    {
        return Usuario::buscarComPerfil(Request::id(), Usuario::PERFIS_EQUIPE) ?? $this->naoEncontrado('Integrante não encontrado');
    }

    private function exigirEdicao(array $ator, array $alvo): void
    {
        if (!Permissoes::editaEquipe($ator['perfil'], $alvo['perfil'])) $this->negar('Permissão insuficiente');
    }

    /** Perfis que o ator pode atribuir no formulário. */
    private function perfisAtribuiveis(array $ator): array
    {
        return array_values(array_filter(Usuario::PERFIS_EQUIPE, fn($p) => Permissoes::editaEquipe($ator['perfil'], $p)));
    }

    public function index(): void
    {
        $u = $this->gestor();
        $perfil = Request::opcao('perfil', Usuario::PERFIS_EQUIPE);
        $f = [
            'perfis'   => $perfil !== '' ? [$perfil] : Usuario::PERFIS_EQUIPE,
            'perfil'   => $perfil,
            'q'        => Request::texto('q', 80),
            'campo'    => 'todos',
            'situacao' => Request::opcao('situacao', Usuario::SITUACOES),
            'ordem'    => Request::opcao('ordem', ['nome', 'perfil', 'cadastro', 'situacao'], 'nome'),
            'dir'      => Request::opcao('dir', ['asc', 'desc'], 'asc'),
        ];
        $pg = Paginacao::daRequisicao();
        $r = Usuario::listar($f, $pg);
        $this->render('equipe/index', ['titulo' => 'Equipe institucional', 'u' => $u, 'f' => $f, 'pg' => $pg, 'itens' => $r['itens'],
            'vinculos' => VinculoFuncional::porUsuarios(array_column($r['itens'], 'id'))]);
    }

    public function form(): void
    {
        $u = $this->gestor();
        $alvo = Request::id() ? $this->alvo() : null;
        if ($alvo) $this->exigirEdicao($u, $alvo);
        $vinc = $alvo ? VinculoFuncional::buscar((int)$alvo['id']) : null;
        $d = $alvo ? $alvo + ['senha' => '', 'senha_confirmacao' => ''] : CadastroUsuario::dados(['perfil' => 'professor', 'situacao' => 'ativo']);
        $d += ['cargo' => $vinc['cargo'] ?? '', 'setor' => $vinc['setor'] ?? '', 'categoria' => $vinc['categoria'] ?? GestaoEquipe::categoriaPadrao($d['perfil'])];
        $this->render('equipe/form', ['titulo' => $alvo ? 'Editar integrante' : 'Cadastrar integrante', 'u' => $u, 'd' => $d, 'erros' => [],
            'escolas' => Escola::todas(), 'novo' => !$alvo, 'perfis' => $this->perfisAtribuiveis($u)]);
    }

    /** INSERT/UPDATE de usuário + vínculo funcional na MESMA transação (GestaoEquipe). */
    public function salvar(): void
    {
        $u = $this->gestor();
        $alvo = Request::id() ? $this->alvo() : null;
        if ($alvo) $this->exigirEdicao($u, $alvo);
        $d = CadastroUsuario::dados($_POST) + [
            'cargo' => Request::texto('cargo', 100), 'setor' => Request::texto('setor', 100), 'categoria' => Request::texto('categoria', 20),
        ];
        $v = GestaoEquipe::validar($u, $alvo, $d);
        if (!$v->ok()) {
            $this->render('equipe/form', ['titulo' => 'Equipe FPIM', 'u' => $u, 'd' => ['id' => $alvo['id'] ?? 0] + $d, 'erros' => $v->erros,
                'escolas' => Escola::todas(), 'novo' => !$alvo, 'perfis' => $this->perfisAtribuiveis($u)], 422);
            return;
        }
        $id = GestaoEquipe::salvar($alvo, $d);
        Auditoria::registrar((int)$u['id'], $alvo ? 'editou_equipe' : 'criou_equipe', 'usuario', $id, ['perfil' => $d['perfil'], 'cargo' => $d['cargo']]);
        $this->voltar('equipe', 'sucesso', 'Integrante da equipe salvo com sucesso.');
    }

    public function excluirForm(): void
    {
        $u = $this->gestor();
        $alvo = $this->alvo();
        $this->exigirEdicao($u, $alvo);
        $this->render('equipe/excluir', ['titulo' => 'Excluir integrante', 'c' => $alvo, 'erro' => null]);
    }

    /** DELETE físico: conta inativa/pendente, confirmação digitada, nunca a própria conta, nunca o último admin. */
    public function excluir(): void
    {
        $u = $this->gestor();
        $alvo = $this->alvo();
        $this->exigirEdicao($u, $alvo);
        $erro = null;
        if ((int)$alvo['id'] === (int)$u['id']) $erro = 'Não é permitido excluir a própria conta.';
        elseif (!in_array($alvo['situacao'], ['pendente', 'inativo'], true)) $erro = 'Desative a conta antes de excluí-la.';
        elseif (!hash_equals($alvo['usuario'], mb_strtolower(Request::texto('confirmacao', 60)))) $erro = 'Digite exatamente o nome de usuário para confirmar.';
        else {
            try {
                Usuario::excluir((int)$alvo['id']);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23503') throw $e;
                $erro = 'Conta vinculada a registros acadêmicos (ex.: diário). Utilize a desativação.';
            }
        }
        if ($erro) { $this->render('equipe/excluir', ['titulo' => 'Excluir integrante', 'c' => $alvo, 'erro' => $erro], 422); return; }
        Auditoria::registrar((int)$u['id'], 'excluiu_equipe', 'usuario', (int)$alvo['id'], ['usuario' => $alvo['usuario'], 'perfil' => $alvo['perfil']]);
        $this->voltar('equipe', 'sucesso', 'Integrante excluído definitivamente.');
    }
}
