# Relacionamentos planejados (próximas etapas)

Não aplicados ainda. Todas as FKs para `usuarios` usarão `ON DELETE RESTRICT`: a exclusão definitiva de um cadete com registros
acadêmicos é recusada pelo próprio banco (o painel já trata esse caso e orienta a desativar).

```
escolas 1─N disciplinas            (disciplina pertence a uma das 8 Escolas; ciclo fundamental marcado por flag)
disciplinas N─N disciplinas        (pre_requisitos: bloqueia só as atividades dependentes — regra documentada)
disciplinas 1─N turmas             (semestre/período, docente_id → usuarios(perfil=professor))
turmas 1─N matriculas N─1 usuarios (cadete)
matriculas 1─N avaliacoes          (tipo: teorica | pratica; nota 0–10; teoria e prática obrigatórias, não intercambiáveis)
matriculas 1─N frequencias         (aula, presente) → % por matrícula
matriculas 1─N recuperacoes        (até 2 tentativas; 4 meses de estudo antes da 2ª; após 2ª falha, repetição integral)
usuarios 1─N certificacoes / tcc
programa_excelencia_inscricoes     (voluntário; ranking só entre inscritos; Capitão de Frota / Vice-Capitão)
```
Aprovação na disciplina: média ≥ 8,0 **e** frequência ≥ 85%.
