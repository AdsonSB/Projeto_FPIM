-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM — Etapa 01: esquema inicial (MySQL 8 / MariaDB 10.4+, utf8mb4)
-- Idempotente: pode ser executado mais de uma vez.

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

-- Tentativas de login (limite de força bruta por conta e por IP)
CREATE TABLE IF NOT EXISTS login_tentativas (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chave      VARCHAR(190) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  sucesso    TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_lt_chave (chave, criado_em),
  INDEX ix_lt_ip (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trilha de auditoria das operações administrativas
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
