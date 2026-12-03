-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM | Disciplinas iniciais para o exercício acadêmico.
-- Requer migration 003 e seed 004. Não gera automaticamente notas nem frequências.
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'PIL-M01','Fundamentos de Navegação Espacial',1,1 FROM cursos c WHERE c.codigo='PIL-101'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'PIL-M02','Cartografia de Portais',1,1 FROM cursos c WHERE c.codigo='PIL-102'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ENG-M01','Princípios de Propulsão',1,1 FROM cursos c WHERE c.codigo='ENG-201'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ENG-M02','Manutenção de Estruturas de Naves',1,1 FROM cursos c WHERE c.codigo='ENG-202'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'COM-M01','Algoritmos para Sistemas de Bordo',1,1 FROM cursos c WHERE c.codigo='COM-301'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'COM-M02','Fundamentos de Redes Seguras',1,1 FROM cursos c WHERE c.codigo='COM-302'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CIE-M01','Fundamentos de Física Multiversal',1,1 FROM cursos c WHERE c.codigo='CIE-401'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CIE-M02','Metodologia da Pesquisa',1,1 FROM cursos c WHERE c.codigo='CIE-402'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CUL-M01','Introdução à Diplomacia',1,1 FROM cursos c WHERE c.codigo='CUL-501'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CUL-M02','Comunicação Entre Civilizações',1,1 FROM cursos c WHERE c.codigo='CUL-502'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ARQ-M01','Projetos de Habitats Espaciais',1,1 FROM cursos c WHERE c.codigo='ARQ-601'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ARQ-M02','Ecossistemas Adaptativos',1,1 FROM cursos c WHERE c.codigo='ARQ-602'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'EXP-M01','Cartografia Planetária',1,1 FROM cursos c WHERE c.codigo='EXP-701'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'EXP-M02','Fundamentos de Astrobiologia',1,1 FROM cursos c WHERE c.codigo='EXP-702'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'LOG-M01','Logística de Missões',1,1 FROM cursos c WHERE c.codigo='LOG-801'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'LOG-M02','Economia e Recursos Intergalácticos',1,1 FROM cursos c WHERE c.codigo='LOG-802'
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
