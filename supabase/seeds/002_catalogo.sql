-- FPIM / dados estáticos do catálogo oficial; idempotente. NÃO cria contas nem senhas.
BEGIN;
SET LOCAL search_path TO fpim, public;
INSERT INTO escolas (id, slug, nome, grupo, ordem) VALUES
 (1,'pilotagem','Pilotagem e Navegação Multiversal','Operações',1),
 (2,'engenharia','Engenharia e Tecnologia de Naves','Ciência e tecnologia',2),
 (3,'computacao','Computação e Inteligência Quântica','Ciência e tecnologia',3),
 (4,'ciencias','Ciências Fundamentais do Multiverso','Ciência e tecnologia',4),
 (5,'culturas','Culturas e Civilizações','Sociedade',5),
 (6,'arquitetura','Arquitetura e Infraestrutura Espacial','Ciência e tecnologia',6),
 (7,'exploracao','Exploração e Ciências Planetárias','Operações',7),
 (8,'logistica','Logística e Economia Intergaláctica','Sociedade',8) ON CONFLICT (id) DO NOTHING;

INSERT INTO cursos (escola_id,codigo,nome,descricao,semestres,ativo) VALUES
(1,'PIL-101','Pilotagem de Naves Interdimensionais','Rotas, manobras e procedimentos seguros em travessias multiversais.',6,1),
(1,'PIL-102','Navegação por Portais Multiversais','Cartografia de portais e planejamento de rotas entre realidades.',4,1),
(2,'ENG-201','Engenharia de Propulsão Quântica','Projeto, manutenção e eficiência de sistemas de propulsão.',8,1),
(2,'ENG-202','Mecânica de Naves de Longo Alcance','Diagnóstico e reparos de estruturas espaciais.',6,1),
(3,'COM-301','Inteligência Artificial de Bordo','Algoritmos para suporte de decisões e automação de naves.',6,1),
(3,'COM-302','Segurança Cibernética Multiversal','Proteção de redes, sistemas e comunicações entre mundos.',6,1),
(4,'CIE-401','Física de Realidades Paralelas','Fundamentos e hipóteses sobre estruturas de universos.',8,1),
(4,'CIE-402','Métodos de Pesquisa Multiversal','Experimentação, simulação e análise científica.',4,1),
(5,'CUL-501','Diplomacia Intercivilizacional','Mediação e cooperação entre culturas de diferentes mundos.',6,1),
(5,'CUL-502','Linguagens e Comunicação Interestelar','Sistemas de tradução e protocolos culturais.',4,1),
(6,'ARQ-601','Arquitetura de Estações Orbitais','Planejamento de habitações, hangares e infraestrutura.',8,1),
(6,'ARQ-602','Sustentabilidade Multiespécies','Ecossistemas adaptativos e soluções ambientais.',6,1),
(7,'EXP-701','Exploração e Cartografia Planetária','Missões científicas, reconhecimento e documentação.',6,1),
(7,'EXP-702','Astrobiologia Aplicada','Pesquisa responsável de habitats e formas de vida.',8,1),
(8,'LOG-801','Logística de Frotas Intergalácticas','Cadeias de suprimentos e coordenação de operações.',6,1),
(8,'LOG-802','Economia dos Sistemas Multiversais','Recursos, custos e trocas entre civilizações.',6,1)
ON CONFLICT (codigo) DO NOTHING;

INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'PIL-M01','Fundamentos de Navegação Espacial',1,1 FROM cursos c WHERE c.codigo='PIL-101'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'PIL-M02','Cartografia de Portais',1,1 FROM cursos c WHERE c.codigo='PIL-102'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ENG-M01','Princípios de Propulsão',1,1 FROM cursos c WHERE c.codigo='ENG-201'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ENG-M02','Manutenção de Estruturas de Naves',1,1 FROM cursos c WHERE c.codigo='ENG-202'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'COM-M01','Algoritmos para Sistemas de Bordo',1,1 FROM cursos c WHERE c.codigo='COM-301'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'COM-M02','Fundamentos de Redes Seguras',1,1 FROM cursos c WHERE c.codigo='COM-302'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CIE-M01','Fundamentos de Física Multiversal',1,1 FROM cursos c WHERE c.codigo='CIE-401'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CIE-M02','Metodologia da Pesquisa',1,1 FROM cursos c WHERE c.codigo='CIE-402'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CUL-M01','Introdução à Diplomacia',1,1 FROM cursos c WHERE c.codigo='CUL-501'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'CUL-M02','Comunicação Entre Civilizações',1,1 FROM cursos c WHERE c.codigo='CUL-502'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ARQ-M01','Projetos de Habitats Espaciais',1,1 FROM cursos c WHERE c.codigo='ARQ-601'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'ARQ-M02','Ecossistemas Adaptativos',1,1 FROM cursos c WHERE c.codigo='ARQ-602'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'EXP-M01','Cartografia Planetária',1,1 FROM cursos c WHERE c.codigo='EXP-701'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'EXP-M02','Fundamentos de Astrobiologia',1,1 FROM cursos c WHERE c.codigo='EXP-702'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'LOG-M01','Logística de Missões',1,1 FROM cursos c WHERE c.codigo='LOG-801'
ON CONFLICT (codigo) DO NOTHING;
INSERT INTO disciplinas (curso_id,codigo,nome,periodo,ativa)
SELECT c.id, 'LOG-M02','Economia e Recursos Intergalácticos',1,1 FROM cursos c WHERE c.codigo='LOG-802'
ON CONFLICT (codigo) DO NOTHING;

INSERT INTO schema_migrations(versao) VALUES ('002_catalogo') ON CONFLICT (versao) DO NOTHING;
COMMIT;
