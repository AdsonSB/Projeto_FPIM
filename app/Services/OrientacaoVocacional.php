<?php
declare(strict_types=1);
namespace App\Services;

/**
 * Orientação exploratória com seis questões: NÃO é avaliação psicológica,
 * prova de admissão, nem decisão automatizada de aprovação.
 * Cada alternativa soma pontos a duas das oito Escolas Superiores.
 */
final class OrientacaoVocacional
{
    public const QUESTOES = [
      ['titulo'=>'O que mais desperta sua curiosidade?', 'opcoes'=>[
        'a'=>['Pilotar uma nave em uma rota desconhecida',[1=>3,7=>1]],
        'b'=>['Descobrir como construir tecnologias impossíveis',[2=>3,3=>1]],
        'c'=>['Investigar as leis de diferentes universos',[4=>3,7=>1]],
        'd'=>['Conhecer povos e negociar novas alianças',[5=>3,8=>1]],
      ]],
      ['titulo'=>'Você recebe uma missão crítica. Qual tarefa escolhe?', 'opcoes'=>[
        'a'=>['Traçar o caminho mais seguro entre portais',[1=>3,8=>1]],
        'b'=>['Consertar o motor antes da partida',[2=>3,6=>1]],
        'c'=>['Programar o sistema inteligente de bordo',[3=>3,4=>1]],
        'd'=>['Planejar abrigo e suporte à tripulação',[6=>3,8=>1]],
      ]],
      ['titulo'=>'Qual atividade você mais gostaria de realizar?', 'opcoes'=>[
        'a'=>['Explorar um planeta e mapear seus ecossistemas',[7=>3,4=>1]],
        'b'=>['Estudar anomalias em laboratório',[4=>3,3=>1]],
        'c'=>['Organizar recursos de uma frota',[8=>3,6=>1]],
        'd'=>['Aprender idiomas de outras civilizações',[5=>3,1=>1]],
      ]],
      ['titulo'=>'Em equipe, qual papel combina com você?', 'opcoes'=>[
        'a'=>['Comandante que toma decisões rápidas',[1=>2,8=>2]],
        'b'=>['Engenheiro que cria soluções práticas',[2=>2,6=>2]],
        'c'=>['Analista que encontra padrões nos dados',[3=>2,4=>2]],
        'd'=>['Mediador que integra pessoas diferentes',[5=>2,7=>2]],
      ]],
      ['titulo'=>'Que ferramenta gostaria de dominar?', 'opcoes'=>[
        'a'=>['Simulador de voo e mapas estelares',[1=>3,7=>1]],
        'b'=>['Robôs, sensores e redes inteligentes',[3=>3,2=>1]],
        'c'=>['Laboratório de física e biologia',[4=>2,7=>2]],
        'd'=>['Projetos de construção e infraestrutura',[6=>3,8=>1]],
      ]],
      ['titulo'=>'Que legado gostaria de deixar na FPIM?', 'opcoes'=>[
        'a'=>['Abrir rotas para novos mundos',[7=>2,1=>2]],
        'b'=>['Desenvolver naves e habitats melhores',[2=>2,6=>2]],
        'c'=>['Criar tecnologia e novos conhecimentos',[3=>2,4=>2]],
        'd'=>['Unir civilizações com cooperação e logística',[5=>2,8=>2]],
      ]],
    ];

    /** @return array<int,int> Pontos por escola ordenados, maior pontuação primeiro. */
    public static function pontuar(array $respostas): array
    {
        $pontos=array_fill_keys(range(1,8),0);
        foreach (self::QUESTOES as $i=>$questao) {
            $entrada=$respostas['q'.($i+1)]??null;
            $chave=is_string($entrada)?$entrada:'';
            if (!isset($questao['opcoes'][$chave])) throw new \InvalidArgumentException('Responda às seis perguntas para receber uma orientação.');
            foreach ($questao['opcoes'][$chave][1] as $escola=>$pontosGanhos) $pontos[$escola]+=$pontosGanhos;
        }
        arsort($pontos,SORT_NUMERIC);
        return $pontos;
    }
}
