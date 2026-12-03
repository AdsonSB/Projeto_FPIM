<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Request};
use App\Models\{Agenda, Auditoria};
use App\Policies\Permissoes;

/** Calendário acadêmico: todos os autenticados consultam; diretoria/admin publicam. */
final class AgendaController extends Controller
{
    public function index(): void
    {
        $u = Auth::exigir();
        $gestor = Permissoes::pode('agenda.gerir', $u);
        $this->render('agenda/index', ['titulo' => 'Calendário acadêmico', 'eventos' => $gestor ? Agenda::paraGestao() : Agenda::proximos(75), 'gestor' => $gestor]);
    }

    public function form(): void
    {
        Auth::exigir(...Permissoes::perfis('agenda.gerir'));
        $id = Request::id();
        $ev = $id ? (Agenda::buscar($id) ?? $this->naoEncontrado('Evento não encontrado')) : [];
        $this->render('agenda/form', ['titulo' => $id ? 'Editar data' : 'Publicar data', 'd' => $ev, 'erros' => []]);
    }

    public function salvar(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('agenda.gerir'));
        $id = Request::id();
        if ($id && !Agenda::buscar($id)) $this->naoEncontrado('Evento não encontrado');
        $d = ['titulo' => Request::texto('titulo', 200), 'descricao' => Request::texto('descricao', 2000), 'tipo' => Request::opcao('tipo', Agenda::TIPOS),
              'inicio' => Request::texto('inicio', 16), 'fim' => Request::texto('fim', 16)];
        $erro = [];
        if (mb_strlen($d['titulo']) < 5 || mb_strlen($d['titulo']) > 150) $erro['titulo'] = 'Título precisa ter 5 a 150 caracteres.';
        if ($d['tipo'] === '') $erro['tipo'] = 'Tipo inválido.';
        foreach (['inicio', 'fim'] as $k) {
            if ($k === 'fim' && $d[$k] === '') { $d[$k] = null; continue; }
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string)$d[$k]);
            if (!$dt || $dt->format('Y-m-d\TH:i') !== $d[$k]) { $erro[$k] = 'Data inválida.'; continue; }
            $d[$k] = $dt->format('Y-m-d H:i:s');
        }
        if (!$erro && $d['fim'] !== null && $d['fim'] < $d['inicio']) $erro['fim'] = 'Término anterior ao início.';
        if ($erro) { $this->render('agenda/form', ['titulo' => 'Agenda', 'd' => ['id' => $id] + $d, 'erros' => $erro], 422); return; }
        if ($id) Agenda::atualizar($id, $d); else $id = Agenda::inserir($d, (int)$u['id']);
        Auditoria::registrar((int)$u['id'], 'salvou_agenda', 'agenda', $id);
        $this->voltar('agenda', 'sucesso', 'Agenda atualizada.');
    }

    public function excluir(): void
    {
        $u = Auth::exigir(...Permissoes::perfis('agenda.gerir'));
        $ev = Agenda::buscar(Request::id()) ?? $this->naoEncontrado('Evento não encontrado');
        if (!hash_equals('EXCLUIR', Request::texto('confirmacao', 10))) $this->voltar('agenda', 'erro', 'Confirme a exclusão digitando EXCLUIR.');
        Agenda::excluir((int)$ev['id']);
        Auditoria::registrar((int)$u['id'], 'excluiu_agenda', 'agenda', (int)$ev['id'], ['titulo' => $ev['titulo']]);
        $this->voltar('agenda', 'sucesso', 'Data removida do calendário.');
    }
}
