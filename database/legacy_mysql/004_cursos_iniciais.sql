-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM | Catálogo curricular inicial proposto para demonstração do CRUD.
-- Os oito nomes das Escolas Superiores vêm do cadastro oficial 002_escolas.sql.
-- Cursos são sugestões editáveis pela diretoria/administração, não títulos oficialmente aprovados.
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
ON DUPLICATE KEY UPDATE codigo=VALUES(codigo);
