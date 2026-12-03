-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM | Migração 005: período letivo canônico "AAAA/S" (ex.: 2026/2)
-- Motivo: a carga DEMO antiga gravava "2026.2" e os formulários validam "2026/2".
-- 1) converte registros no formato antigo sem perder dados (UPDATE IGNORE não sobrescreve
--    uma matrícula que já exista no formato novo para o mesmo cadete/disciplina);
-- 2) o migrador CONFERE que não sobrou nenhum registro fora do padrão antes do passo 3;
-- 3) passa a exigir o formato no próprio banco (CHECK) e cria índice para os filtros do dashboard.
UPDATE IGNORE matriculas_disciplinas SET periodo_letivo = REPLACE(periodo_letivo, '.', '/') WHERE periodo_letivo REGEXP '^20[0-9]{2}[.][12]$';
-- @verificar SELECT COUNT(*) FROM matriculas_disciplinas WHERE periodo_letivo NOT REGEXP '^20[0-9]{2}/[12]$'
ALTER TABLE matriculas_disciplinas ADD CONSTRAINT ck_periodo_formato CHECK (periodo_letivo REGEXP '^20[0-9]{2}/[12]$');
CREATE INDEX ix_matriculas_periodo ON matriculas_disciplinas (periodo_letivo);
