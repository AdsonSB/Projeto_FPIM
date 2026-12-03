-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- As oito Escolas Superiores oficiais da FPIM (briefing B3). Não acrescentar outras.
INSERT IGNORE INTO escolas (id, slug, nome, grupo, ordem) VALUES
 (1,'pilotagem','Pilotagem e Navegação Multiversal','Operações',1),
 (2,'engenharia','Engenharia e Tecnologia de Naves','Ciência e tecnologia',2),
 (3,'computacao','Computação e Inteligência Quântica','Ciência e tecnologia',3),
 (4,'ciencias','Ciências Fundamentais do Multiverso','Ciência e tecnologia',4),
 (5,'culturas','Culturas e Civilizações','Sociedade',5),
 (6,'arquitetura','Arquitetura e Infraestrutura Espacial','Ciência e tecnologia',6),
 (7,'exploracao','Exploração e Ciências Planetárias','Operações',7),
 (8,'logistica','Logística e Economia Intergaláctica','Sociedade',8);
