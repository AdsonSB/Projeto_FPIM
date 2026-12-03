<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Request};
use App\Models\{Auditoria, Projeto};
use App\Policies\Permissoes;

/** Projetos estudantis: cadetes se inscrevem (vagas protegidas); diretoria/admin publicam. */
final class ProjetoController extends Controller
{
    public function index(): void
    {
        $u = Auth::exigir();
        $gestor = Permissoes::pode('projetos.gerir', $u);
        $cadete = $u['perfil'] === 'cadete';
        $this->render('projetos/index', ['titulo' => 'Projetos FPIM', 'itens' => $gestor ? Projeto::paraGestao() : Projeto::abertos(50),
            'inscritos' => $cadete ? Projeto::inscritosDoCadete((int)$u['id']) : [], 'gestor' => $gestor, 'cadete' => $cadete]);
    }

    /** O cadete só inscreve a si mesmo: o ID do participante vem da sessão, nunca do formulário. */
    public function inscrever(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('projetos.inscrever'));
        $id = Request::id();
        $erro = Projeto::inscrever($id, (int)$u['id']);
        if ($erro) $this->voltar('projetos', 'erro', $erro);
        Auditoria::registrar((int)$u['id'], 'inscreveu_projeto', 'projeto', $id);
        $this->voltar('projetos', 'sucesso', 'Inscrição realizada com sucesso.');
    }

    public function form(): void
    {
        Auth::exigir(...Permissoes::perfis('projetos.gerir'));
        $id = Request::id();
        $d = $id ? (Projeto::buscar($id) ?? $this->naoEncontrado('Projeto não encontrado')) : ['vagas' => 10, 'ativo' => 1];
        $this->render('projetos/form', ['titulo' => $id ? 'Editar projeto' : 'Novo projeto', 'd' => $d, 'erros' => []]);
    }

    public function salvar(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('projetos.gerir'));
        $id = Request::id();
        if ($id && !Projeto::buscar($id)) $this->naoEncontrado('Projeto não encontrado');
        $d = ['titulo' => Request::texto('titulo', 200), 'descricao' => Request::texto('descricao', 4000), 'vagas' => Request::inteiro('vagas', 0, 1, 500),
              'inscricoes_ate' => Request::texto('inscricoes_ate', 10), 'ativo' => Request::texto('ativo') === '1' ? 1 : 0];
        $erros = [];
        if (mb_strlen($d['titulo']) < 5 || mb_strlen($d['titulo']) > 150) $erros['titulo'] = 'Título deve ter 5 a 150 caracteres.';
        if (mb_strlen($d['descricao']) < 20 || mb_strlen($d['descricao']) > 3000) $erros['descricao'] = 'Descrição deve ter 20 a 3000 caracteres.';
        if ($d['vagas'] < 1) $erros['vagas'] = 'Vagas de 1 a 500.';
        elseif ($id && $d['vagas'] < Projeto::totalInscritos($id)) $erros['vagas'] = 'Não é possível reduzir vagas abaixo do total de inscritos.';
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d['inscricoes_ate']);
        if (!$dt || $dt->format('Y-m-d') !== $d['inscricoes_ate']) $erros['inscricoes_ate'] = 'Data inválida.';
        if ($erros) { $this->render('projetos/form', ['titulo' => 'Projeto', 'd' => ['id' => $id] + $d, 'erros' => $erros], 422); return; }
        if ($id) Projeto::atualizar($id, $d); else $id = Projeto::inserir($d, (int)$u['id']);
        Auditoria::registrar((int)$u['id'], 'salvou_projeto', 'projeto', $id);
        $this->voltar('projetos', 'sucesso', 'Projeto salvo.');
    }

    public function excluir(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('projetos.gerir'));
        $p = Projeto::buscar(Request::id()) ?? $this->naoEncontrado('Projeto não encontrado');
        if (!hash_equals('EXCLUIR', Request::texto('confirmacao', 10))) $this->voltar('projetos', 'erro', 'Confirme digitando EXCLUIR.');
        try {
            Projeto::excluir((int)$p['id']);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23503') throw $e;
            $this->voltar('projetos', 'erro', 'Projeto com inscrições não pode ser excluído; desative-o para preservar o histórico.');
        }
        Auditoria::registrar((int)$u['id'], 'excluiu_projeto', 'projeto', (int)$p['id'], ['titulo' => $p['titulo']]);
        $this->voltar('projetos', 'sucesso', 'Projeto excluído.');
    }
}
