-- Desafio TI · estrutura do banco
-- MySQL 8+ ou MariaDB 10.6+ · utf8mb4 / utf8mb4_unicode_ci
-- Importar ANTES do seed.sql (ex.: mysql -u usuario -p desafio_ti < database/schema.sql)

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS limite_inscricao;
DROP TABLE IF EXISTS ajustes_pontos;
DROP TABLE IF EXISTS respostas;
DROP TABLE IF EXISTS rodadas;
DROP TABLE IF EXISTS perguntas;
DROP TABLE IF EXISTS participantes;
DROP TABLE IF EXISTS equipes;
DROP TABLE IF EXISTS escolas;
DROP TABLE IF EXISTS jogo;

SET FOREIGN_KEY_CHECKS = 1;

-- Registro único (id = 1) com o estado do jogo.
CREATE TABLE jogo (
  id TINYINT PRIMARY KEY DEFAULT 1,
  estado ENUM('configuracao','inscricoes','aguardando','pergunta_aberta','pergunta_fechada','revelada','placar','fim') NOT NULL DEFAULT 'configuracao',
  pergunta_atual_id INT NULL,
  pergunta_ordem INT NOT NULL DEFAULT 0,
  aberta_em DATETIME(3) NULL,
  prazo_resposta DATETIME(3) NULL,
  num_equipes TINYINT NOT NULL DEFAULT 8,
  modo_plaquinhas TINYINT(1) NOT NULL DEFAULT 0,    -- plano B (item 14)
  versao INT UNSIGNED NOT NULL DEFAULT 1,           -- muda a cada alteração relevante
  atualizado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE escolas (
  id TINYINT PRIMARY KEY,
  sigla CHAR(1) NOT NULL UNIQUE,   -- B ou M
  nome VARCHAR(120) NOT NULL,
  cidade VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero TINYINT NOT NULL UNIQUE,
  nome VARCHAR(40) NOT NULL,
  cor CHAR(7) NOT NULL,            -- ex.: #F28C28
  pontos_manuais INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE participantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token CHAR(32) NOT NULL UNIQUE,  -- bin2hex(random_bytes(16))
  nome VARCHAR(40) NOT NULL,
  escola_id TINYINT NOT NULL,
  equipe_id INT NOT NULL,
  criado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  ultimo_acesso DATETIME(3) NULL,
  KEY idx_equipe (equipe_id),
  KEY idx_escola_nome (escola_id, nome),
  FOREIGN KEY (escola_id) REFERENCES escolas(id),
  FOREIGN KEY (equipe_id) REFERENCES equipes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perguntas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ordem INT NOT NULL,
  categoria VARCHAR(60) NOT NULL,
  enunciado VARCHAR(300) NOT NULL,
  imagem VARCHAR(200) NULL,
  alt_a VARCHAR(150) NOT NULL,
  alt_b VARCHAR(150) NOT NULL,
  alt_c VARCHAR(150) NOT NULL,
  alt_d VARCHAR(150) NOT NULL,
  correta CHAR(1) NOT NULL,        -- A, B, C ou D
  explicacao VARCHAR(400) NOT NULL,
  tempo_segundos SMALLINT NOT NULL DEFAULT 30,
  ativa TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_ordem (ativa, ordem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada pergunta já aberta no jogo. revelada_em preenchido = conta no placar.
CREATE TABLE rodadas (
  pergunta_id INT PRIMARY KEY,
  aberta_em DATETIME(3) NOT NULL,
  prazo_resposta DATETIME(3) NOT NULL,
  revelada_em DATETIME(3) NULL,
  FOREIGN KEY (pergunta_id) REFERENCES perguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE respostas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  participante_id INT NOT NULL,
  pergunta_id INT NOT NULL,
  alternativa CHAR(1) NOT NULL,
  correta TINYINT(1) NOT NULL,
  tempo_ms INT NOT NULL,           -- tempo desde a abertura da pergunta
  pontos INT NOT NULL,
  respondida_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uma_resposta (participante_id, pergunta_id),
  KEY idx_pergunta (pergunta_id, alternativa),
  FOREIGN KEY (participante_id) REFERENCES participantes(id) ON DELETE CASCADE,
  FOREIGN KEY (pergunta_id) REFERENCES perguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ajustes_pontos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipe_id INT NOT NULL,
  pontos INT NOT NULL,
  motivo VARCHAR(120) NULL,
  criado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  FOREIGN KEY (equipe_id) REFERENCES equipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Limite de inscrições por IP (guarda só o hash do IP, apagado com os dados dos alunos).
CREATE TABLE limite_inscricao (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_hash CHAR(64) NOT NULL,
  criado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY idx_ip (ip_hash, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
