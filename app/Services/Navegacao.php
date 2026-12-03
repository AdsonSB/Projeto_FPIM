<?php
declare(strict_types=1);
namespace App\Services;

use App\Policies\Permissoes;

/**
 * Modelo DECLARATIVO da navegação do site.
 *
 * Substitui a montagem anterior, que injetava o item "Dashboard" no HTML do menu com
 * preg_replace e espalhava in_array($perfil, ...) pelo layout. Agora cada item declara a
 * permissão que o torna visível; quem decide é Policies\Permissoes (a mesma regra que os
 * controllers usam para AUTORIZAR). Esconder o link é só conveniência: o acesso continua
 * protegido no servidor pelo controller.
 *
 * As views só iteram os itens; não há regra de acesso dentro do HTML.
 */
final class Navegacao
{
    /**
     * Itens do menu "Campus Digital" (barra abaixo do topo nas páginas internas).
     * 'pode' => ação da matriz RBAC; lista de ações = basta uma; null = qualquer conta ativa.
     * 'ativo' => prefixo de rota que marca o item como página atual.
     */
    private const CAMPUS = [
        ['rotulo' => 'Meu painel',          'rota' => 'painel',     'pode' => null,                                   'ativo' => 'painel'],
        ['rotulo' => 'Dashboard Acadêmico', 'rota' => 'dashboard',  'pode' => 'dashboard.notas',                      'ativo' => 'dashboard', 'icone' => 'i-layers', 'classe' => 'painel-nav-dash'],
        ['rotulo' => 'Cadetes',             'rota' => 'cadetes',    'pode' => 'cadetes.gerir',                        'ativo' => 'cadetes'],
        ['rotulo' => 'Equipe',              'rota' => 'equipe',     'pode' => 'equipe.listar',                        'ativo' => 'equipe'],
        ['rotulo' => 'Cursos',              'rota' => 'cursos',     'pode' => 'cursos.gerir',                         'ativo' => 'cursos'],
        ['rotulo' => 'Diário acadêmico',    'rota' => 'academico',  'pode' => 'academico.ver',                        'ativo' => 'academico'],
        ['rotulo' => 'Calendário',          'rota' => 'agenda',     'pode' => null,                                   'ativo' => 'agenda'],
        ['rotulo' => 'Projetos',            'rota' => 'projetos',   'pode' => ['projetos.gerir', 'projetos.inscrever'], 'ativo' => 'projetos'],
        ['rotulo' => 'A FPIM',              'rota' => 'institucional', 'pode' => null,                                'ativo' => 'institucional'],
        ['rotulo' => 'Meus dados',          'rota' => 'perfil',     'pode' => null,                                   'ativo' => 'perfil'],
    ];

    /** Itens extras da barra SUPERIOR (topo do site, inclusive na homepage). */
    private const TOPO = [
        ['rotulo' => 'Dashboard Acadêmico', 'curto' => 'Dashboard', 'rota' => 'dashboard', 'pode' => 'dashboard.notas', 'ativo' => 'dashboard', 'icone' => 'i-layers', 'classe' => 'menu-dash'],
    ];

    /**
     * @param array<string,mixed>|null $usuario usuário da sessão (Auth::usuario())
     * @return list<array{rotulo:string, url:string, atual:bool, icone:?string, classe:string, curto:?string}>
     */
    public static function campus(?array $usuario, string $rotaAtual): array
    {
        return self::filtrar(self::CAMPUS, $usuario, $rotaAtual);
    }

    /** @return list<array{rotulo:string, url:string, atual:bool, icone:?string, classe:string, curto:?string}> */
    public static function topo(?array $usuario, string $rotaAtual): array
    {
        return self::filtrar(self::TOPO, $usuario, $rotaAtual);
    }

    private static function filtrar(array $itens, ?array $usuario, string $rotaAtual): array
    {
        if (!$usuario || ($usuario['situacao'] ?? '') !== 'ativo') return [];
        $out = [];
        foreach ($itens as $i) {
            $acoes = $i['pode'] === null ? [] : (array)$i['pode'];
            if ($acoes && !array_filter($acoes, fn(string $a) => Permissoes::pode($a, $usuario))) continue;
            $out[] = [
                'rotulo' => $i['rotulo'],
                'url'    => url($i['rota']),
                'atual'  => $rotaAtual !== '' && ($rotaAtual === $i['ativo'] || str_starts_with($rotaAtual, $i['ativo'] . '.')),
                'icone'  => $i['icone'] ?? null,
                'classe' => $i['classe'] ?? '',
                'curto'  => $i['curto'] ?? null,
            ];
        }
        return $out;
    }
}
