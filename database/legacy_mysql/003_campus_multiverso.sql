-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM | Migração 003: Campus Digital multiversal (MySQL 8.0)
-- APLIQUE SOMENTE APÓS backup do banco existente. NÃO executar 001 novamente.
-- Este arquivo altera o ENUM de perfis sem remover contas existentes.
-- Execute uma única vez em banco que ainda não recebeu esta migração.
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

-- O cadete pode indicar uma especialização preferida; pré-cadastro não equivale à matrícula efetiva.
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

-- Notas e frequência REAIS serão lançadas por um docente autorizado ou pela secretaria.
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
