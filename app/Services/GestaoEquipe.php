<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Model, Validator};
use App\Models\{Usuario, VinculoFuncional};
use App\Policies\Permissoes;

/**
 * Regras de negócio da equipe: validação de perfil/cargo/categoria e gravação
 * de usuário + vínculo funcional numa única transação (rollback integral em falha).
 */
final class GestaoEquipe
{
    /** Docentes e direção têm categoria fixa; o cliente não pode forjá-la. */
    public static function categoriaPadrao(string $perfil): string
    {
        return match ($perfil) { 'professor' => 'docente', 'diretoria' => 'gestao', default => 'administrativo' };
    }

    public static function validar(array $ator, ?array $alvo, array &$d): Validator
    {
        if (in_array($d['perfil'], ['professor', 'diretoria', 'admin'], true)) $d['categoria'] = self::categoriaPadrao($d['perfil']);
        $v = CadastroUsuario::validar($d, !$alvo, $alvo ? (int)$alvo['id'] : null, true);
        if (!in_array($d['perfil'], Usuario::PERFIS_EQUIPE, true)) $v->erro('perfil', 'Cadetes são gerenciados no módulo Cadetes.');
        elseif (!Permissoes::editaEquipe($ator['perfil'], $d['perfil'])) $v->erro('perfil', 'Você não pode atribuir este perfil.');
        if (mb_strlen($d['cargo']) < 3) $v->erro('cargo', 'Informe o cargo institucional.');
        if (mb_strlen($d['setor']) < 3) $v->erro('setor', 'Informe o setor.');
        if (!in_array($d['categoria'], VinculoFuncional::CATEGORIAS, true)) $v->erro('categoria', 'Categoria funcional inválida.');
        if ($alvo) {
            $deixaDeSer = $d['perfil'] !== $alvo['perfil'] || $d['situacao'] !== 'ativo';
            if ((int)$alvo['id'] === (int)$ator['id'] && $deixaDeSer) $v->erro('situacao', 'Você não pode rebaixar ou desativar a própria conta.');
            elseif ($alvo['perfil'] === 'admin' && $alvo['situacao'] === 'ativo' && ($d['perfil'] !== 'admin' || $d['situacao'] !== 'ativo') && Usuario::contarAdminsAtivos() <= 1)
                $v->erro('situacao', 'A instituição deve manter ao menos um administrador ativo.');
        }
        return $v;
    }

    /** @return int ID do integrante */
    public static function salvar(?array $alvo, array $d): int
    {
        return Model::transacao(function () use ($alvo, $d): int {
            if ($alvo === null) {
                $id = Usuario::criar($d);
            } else {
                $id = (int)$alvo['id'];
                $mud = ['nome_completo' => $d['nome_completo'], 'usuario' => $d['usuario'], 'email' => $d['email'], 'escola_id' => $d['escola_id'],
                    'perfil' => $d['perfil'], 'situacao' => $d['situacao'], 'desativado_em' => $d['situacao'] === 'inativo' ? date('Y-m-d H:i:s') : null];
                if ($d['senha'] !== '') $mud['senha'] = $d['senha'];
                Usuario::atualizar($id, $mud);
            }
            VinculoFuncional::salvar($id, $d['cargo'], $d['setor'], $d['categoria']);
            return $id;
        });
    }
}
