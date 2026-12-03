-- Garante UTF-8 mesmo quando importado pelo cliente mysql (cuja codificação padrão pode ser latin1).
SET NAMES utf8mb4;
-- FPIM | Migração 004: quadro de funcionários e rastreio da carga DEMO
-- Pré-requisito: migration 003 aplicada. Faça BACKUP antes; não execute esquema original novamente.
-- Perfil 'funcionario' não tem privilégios de administração, direção ou docência.
ALTER TABLE usuarios MODIFY COLUMN perfil ENUM('cadete','professor','diretoria','admin','funcionario') NOT NULL DEFAULT 'cadete';

-- Cargo e setor são atributos profissionais; não modificam as permissões do perfil.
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

-- Permite identificar somente contas criadas pelo script e impedir apropriação de contas reais.
CREATE TABLE IF NOT EXISTS registros_demo (
  chave VARCHAR(60) PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL UNIQUE,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_demo_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
