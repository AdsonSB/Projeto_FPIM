-- FPIM — instalação completa para banco NOVO (phpMyAdmin). Gerado por bin/gerar_sql_completo.php.
-- NÃO importe sobre um banco com dados: use php bin/migrar.php.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `fpim` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fpim`;

-- ===== 001_esquema (database/001_esquema.sql)
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS escolas (
  id        TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  slug      VARCHAR(30)  NOT NULL UNIQUE,
  nome      VARCHAR(80)  NOT NULL UNIQUE,
  grupo     VARCHAR(30)  NOT NULL,
  ordem     TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS usuarios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  matricula      VARCHAR(16)  NULL UNIQUE,                 -- FPIM-AAAA-NNNNN (cadetes)
  nome_completo  VARCHAR(120) NOT NULL,
  usuario        VARCHAR(30)  NOT NULL UNIQUE,             -- collation _ci: unicidade sem diferenciar maiúsculas
  email          VARCHAR(160) NOT NULL UNIQUE,
  senha_hash     VARCHAR(255) NOT NULL,                    -- password_hash()
  perfil         ENUM('cadete','professor','admin') NOT NULL DEFAULT 'cadete',
  situacao       ENUM('pendente','ativo','suspenso','inativo') NOT NULL DEFAULT 'pendente',
  escola_id      TINYINT UNSIGNED NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  ultimo_login   DATETIME NULL,
  desativado_em  DATETIME NULL,
  CONSTRAINT fk_usuarios_escola FOREIGN KEY (escola_id) REFERENCES escolas(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX ix_usuarios_nome (nome_completo),
  INDEX ix_usuarios_perfil_situacao (perfil, situacao),
  INDEX ix_usuarios_escola (escola_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS login_tentativas (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave      VARCHAR(190) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  sucesso    TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_lt_chave (chave, criado_em),
  INDEX ix_lt_ip (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS auditoria (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ator_id    INT UNSIGNED NULL,
  acao       VARCHAR(40)  NOT NULL,
  alvo_tipo  VARCHAR(30)  NOT NULL,
  alvo_id    INT UNSIGNED NULL,
  detalhes   TEXT NULL,
  ip         VARCHAR(45)  NULL,
  criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_aud_alvo (alvo_tipo, alvo_id),
  INDEX ix_aud_ator (ator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== 002_escolas (database/002_escolas.sql)
SET NAMES utf8mb4;
INSERT IGNORE INTO escolas (id, slug, nome, grupo, ordem) VALUES
 (1,'pilotagem','Pilotagem e Navegação Multiversal','Operações',1),
 (2,'engenharia','Engenharia e Tecnologia de Naves','Ciência e tecnologia',2),
 (3,'computacao','Computação e Inteligência Quântica','Ciência e tecnologia',3),
 (4,'ciencias','Ciências Fundamentais do Multiverso','Ciência e tecnologia',4),
 (5,'culturas','Culturas e Civilizações','Sociedade',5),
 (6,'arquitetura','Arquitetura e Infraestrutura Espacial','Ciência e tecnologia',6),
 (7,'exploracao','Exploração e Ciências Planetárias','Operações',7),
 (8,'logistica','Logística e Economia Intergaláctica','Sociedade',8);

-- ===== 003_campus_multiverso (database/migrations/003_campus_multiverso.sql)
SET NAMES utf8mb4;
ALTER TABLE usuarios MODIFY COLUMN perfil ENUM('cadete','professor','diretoria','admin') NOT NULL DEFAULT 'cadete';
CREATE TABLE IF NOT EXISTS cursos (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 escola_id TINYINT UNSIGNED NOT NULL,
 codigo VARCHAR(24) NOT NULL UNIQUE,
 nome VARCHAR(120) NOT NULL,
 descricao TEXT NOT NULL,
 semestres TINYINT UNSIGNED NOT NULL DEFAULT 4,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (escola_id) REFERENCES escolas(id) ON DELETE RESTRICT ON UPDATE CASCADE,
 INDEX ix_cursos_escola (escola_id,ativo), INDEX ix_cursos_nome(nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS preferencias_curso (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 usuario_id INT UNSIGNED NOT NULL UNIQUE,
 curso_id INT UNSIGNED NOT NULL,
 origem ENUM('escolha','questionario') NOT NULL DEFAULT 'escolha',
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
 FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS disciplinas (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 curso_id INT UNSIGNED NOT NULL,
 codigo VARCHAR(24) NOT NULL UNIQUE,
 nome VARCHAR(120) NOT NULL,
 periodo TINYINT UNSIGNED NOT NULL DEFAULT 1,
 ativa TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE RESTRICT,
 INDEX ix_disciplinas_curso(curso_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS matriculas_disciplinas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cadete_id INT UNSIGNED NOT NULL,
 disciplina_id INT UNSIGNED NOT NULL,
 docente_id INT UNSIGNED NULL,
 periodo_letivo VARCHAR(16) NOT NULL,
 nota DECIMAL(4,2) NULL CHECK (nota IS NULL OR (nota >= 0 AND nota <= 10)),
 faltas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 aulas_dadas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 CONSTRAINT ck_frequencia_coerente CHECK (faltas <= aulas_dadas),
 atualizado_em DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_matricula_ciclo(cadete_id,disciplina_id,periodo_letivo),
 FOREIGN KEY (cadete_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
 FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE RESTRICT,
 FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE SET NULL,
 INDEX ix_docente_periodo(docente_id,periodo_letivo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS agenda_academica (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(150) NOT NULL,
 descricao TEXT NULL,
 tipo ENUM('aula','prova','evento','prazo') NOT NULL,
 inicio DATETIME NOT NULL,
 fim DATETIME NULL,
 criado_por INT UNSIGNED NULL,
 FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
 INDEX ix_agenda_inicio(inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS projetos (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(150) NOT NULL,
 descricao TEXT NOT NULL,
 vagas SMALLINT UNSIGNED NOT NULL DEFAULT 10,
 inscricoes_ate DATE NOT NULL,
 ativo TINYINT(1) NOT NULL DEFAULT 1,
 criado_por INT UNSIGNED NULL,
 FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
 INDEX ix_projetos_ativos(ativo,inscricoes_ate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS inscricoes_projetos (
 projeto_id INT UNSIGNED NOT NULL,
 cadete_id INT UNSIGNED NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (projeto_id,cadete_id),
 FOREIGN KEY (projeto_id) REFERENCES projetos(id) ON DELETE RESTRICT,
 FOREIGN KEY (cadete_id) REFERENCES usuarios(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== 004_quadro_institucional (database/migrations/004_quadro_institucional.sql)
SET NAMES utf8mb4;
ALTER TABLE usuarios MODIFY COLUMN perfil ENUM('cadete','professor','diretoria','admin','funcionario') NOT NULL DEFAULT 'cadete';
CREATE TABLE IF NOT EXISTS vinculos_funcionais (
  usuario_id INT UNSIGNED NOT NULL PRIMARY KEY,
  cargo VARCHAR(100) NOT NULL,
  setor VARCHAR(100) NOT NULL,
  categoria ENUM('docente','gestao','administrativo','tecnico','servicos') NOT NULL,
  admissao DATE NOT NULL,
  atualizado_em DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_vinculo_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  INDEX ix_vinculos_setor(setor), INDEX ix_vinculos_cargo(cargo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS registros_demo (
  chave VARCHAR(60) PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL UNIQUE,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_demo_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== 005_periodo_letivo_canonico (database/migrations/005_periodo_letivo_canonico.sql)
SET NAMES utf8mb4;
UPDATE IGNORE matriculas_disciplinas SET periodo_letivo = REPLACE(periodo_letivo, '.', '/') WHERE periodo_letivo REGEXP '^20[0-9]{2}[.][12]$';
ALTER TABLE matriculas_disciplinas ADD CONSTRAINT ck_periodo_formato CHECK (periodo_letivo REGEXP '^20[0-9]{2}/[12]$');
CREATE INDEX ix_matriculas_periodo ON matriculas_disciplinas (periodo_letivo);

-- ===== seed_004_cursos_iniciais (database/seeds/004_cursos_iniciais.sql)
SET NAMES utf8mb4;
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

-- ===== seed_005_disciplinas (database/seeds/005_disciplinas_iniciais.sql)
SET NAMES utf8mb4;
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

CREATE TABLE IF NOT EXISTS schema_migrations (versao VARCHAR(60) NOT NULL PRIMARY KEY, modo ENUM('aplicada','detectada') NOT NULL, checksum CHAR(64) NOT NULL, aplicada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('001_esquema','aplicada','2c9c7a5e6b738d0d3dfa39e72b7955ae1dc5a354d99a9b9d0e7fd417babf65da');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('002_escolas','aplicada','14976c2b4e0df1992e4b7ec9e7c505340fffb711438f1d9e600d0e576a787d2b');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('003_campus_multiverso','aplicada','77d76e01274fb247a528e39e1cfd5a1195b1e4a25aac70a70475f31f79074b56');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('004_quadro_institucional','aplicada','0be019b708b1fe2b0cd3ce0bdb16a78b74fd31b471ba1990c7cecc19ba18686d');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('005_periodo_letivo_canonico','aplicada','ea64babe8ae297fbb42f91d040a3dea97aa2a2c32b7f1dd5144300714396c9e1');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('seed_004_cursos_iniciais','aplicada','3287ca6a966ab81a08149b6453ea0192cff9f9014f697a0c744b829cce241f18');
INSERT IGNORE INTO schema_migrations (versao, modo, checksum) VALUES ('seed_005_disciplinas','aplicada','78aaa8ffc5dd35e2e23986329c6df03373c18c92fae7f655e1545ab4917c0669');
