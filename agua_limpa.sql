-- BANCO FINAL - Restaurante Água Limpa
-- Use somente este arquivo SQL.
-- No phpMyAdmin: selecione/crie o banco agua_limpa e importe este arquivo uma única vez.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

START TRANSACTION;

-- ------------------------------------------------------------
-- Administradores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `administradores` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL DEFAULT 'Administrador',
  `email` varchar(150) NOT NULL,
  `senha_hash` varchar(255) NOT NULL COMMENT 'Use password_hash() do PHP',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_login` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_administradores_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `administradores` (`id`, `nome`, `email`, `senha_hash`, `ativo`) VALUES
(1, 'Administrador', 'gerencia@agualimpa.com', '$2y$10$zPtIGfdJ1OOy0v6XwPtLsecPISOZW0NZ.6bRy.O2gv18vI48P1/gi', 1)
ON DUPLICATE KEY UPDATE nome=VALUES(nome), email=VALUES(email), ativo=VALUES(ativo);

-- ------------------------------------------------------------
-- Categorias
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL COMMENT 'Ex: marmitas, bebidas',
  `nome` varchar(80) NOT NULL,
  `icone` varchar(10) DEFAULT '?',
  `ordem` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categorias_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id`, `slug`, `nome`, `icone`, `ordem`, `ativo`) VALUES
(1, 'marmitas', 'Marmitas', '🍱', 1, 1),
(2, 'bebidas', 'Bebidas', '🥤', 2, 1)
ON DUPLICATE KEY UPDATE nome=VALUES(nome), icone=VALUES(icone), ordem=VALUES(ordem), ativo=VALUES(ativo);

-- ------------------------------------------------------------
-- Clientes com suporte a conta/login
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clientes` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `telefone` varchar(20) NOT NULL COMMENT 'Somente dígitos, 10 ou 11',
  `endereco` varchar(300) DEFAULT NULL,
  `senha_hash` varchar(255) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_clientes_telefone` (`telefone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Produtos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `produtos` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_id` int(10) UNSIGNED DEFAULT NULL,
  `slug` varchar(80) NOT NULL,
  `nome` varchar(120) NOT NULL,
  `descricao` text DEFAULT NULL,
  `tipo` enum('marmita','bebida') NOT NULL,
  `preco` decimal(10,2) DEFAULT NULL,
  `img` varchar(500) DEFAULT NULL,
  `ordem` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_produtos_slug` (`slug`),
  KEY `idx_produtos_categoria` (`categoria_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `produtos` (`categoria_id`, `slug`, `nome`, `descricao`, `tipo`, `preco`, `ordem`, `ativo`) VALUES
(1,'pequena','Marmita Pequena','Arroz, feijão, farofa e 1 proteína à sua escolha.','marmita',19.00,1,1),
(1,'media','Marmita Média','Arroz, feijão, farofa e 2 proteínas à sua escolha.','marmita',22.00,2,1),
(1,'grande','Marmita Grande','Arroz, feijão, farofa e 3 proteínas à sua escolha.','marmita',38.00,3,1),
(1,'familia','Marmita Família','Arroz, feijão, farofa, salada e até 4 proteínas à sua escolha.','marmita',38.00,4,1),
(2,'suco-laranja','Suco de Laranja','Suco natural espremido na hora.','bebida',10.00,10,1),
(2,'suco-maracuja','Suco de Maracujá','Suco natural de maracujá.','bebida',8.00,11,1),
(2,'agua','Água Mineral','Água mineral 500 ml.','bebida',4.00,12,1),
(2,'refrigerante','Refrigerante Lata','Lata 350 ml gelada. Escolha o sabor.','bebida',6.00,13,1)
ON DUPLICATE KEY UPDATE nome=VALUES(nome), descricao=VALUES(descricao), tipo=VALUES(tipo), preco=VALUES(preco), ordem=VALUES(ordem), ativo=VALUES(ativo);

-- ------------------------------------------------------------
-- Proteínas editáveis no ADM
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `proteinas` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_proteinas_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `proteinas` (`nome`, `ativo`) VALUES
('Frango Grelhado',1),('Frango Frito',1),('Carne Moída',1),('Bife Acebolado',1),
('Iscas de Carne',1),('Peixe Grelhado',1),('Ovo Estrelado',1),('Linguiça',1);

-- ------------------------------------------------------------
-- Tamanhos das marmitas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tamanhos` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(40) NOT NULL,
  `preco` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_proteinas` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `inclui_salada` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tamanho_produto_nome` (`produto_id`,`nome`),
  KEY `idx_tamanhos_produto` (`produto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tamanhos` (`produto_id`, `nome`, `preco`, `max_proteinas`, `inclui_salada`)
SELECT p.id, 'Pequena', 19.00, 1, 0 FROM produtos p WHERE p.slug='pequena'
ON DUPLICATE KEY UPDATE preco=VALUES(preco), max_proteinas=VALUES(max_proteinas), inclui_salada=VALUES(inclui_salada);
INSERT INTO `tamanhos` (`produto_id`, `nome`, `preco`, `max_proteinas`, `inclui_salada`)
SELECT p.id, 'Média', 22.00, 2, 0 FROM produtos p WHERE p.slug='media'
ON DUPLICATE KEY UPDATE preco=VALUES(preco), max_proteinas=VALUES(max_proteinas), inclui_salada=VALUES(inclui_salada);
INSERT INTO `tamanhos` (`produto_id`, `nome`, `preco`, `max_proteinas`, `inclui_salada`)
SELECT p.id, 'Grande', 38.00, 3, 0 FROM produtos p WHERE p.slug='grande'
ON DUPLICATE KEY UPDATE preco=VALUES(preco), max_proteinas=VALUES(max_proteinas), inclui_salada=VALUES(inclui_salada);
INSERT INTO `tamanhos` (`produto_id`, `nome`, `preco`, `max_proteinas`, `inclui_salada`)
SELECT p.id, 'Família', 38.00, 4, 1 FROM produtos p WHERE p.slug='familia'
ON DUPLICATE KEY UPDATE preco=VALUES(preco), max_proteinas=VALUES(max_proteinas), inclui_salada=VALUES(inclui_salada);

-- ------------------------------------------------------------
-- Pedidos e itens
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pedidos` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `metodo_entrega` enum('retirada','entrega') NOT NULL DEFAULT 'retirada',
  `endereco_entrega` varchar(300) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `taxa_entrega` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('novo','em_preparo','pronto','saiu_entrega','entregue','cancelado') NOT NULL DEFAULT 'novo',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pedidos_cliente` (`cliente_id`),
  KEY `idx_pedidos_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `itens_pedido` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `nome_produto` varchar(120) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `tamanho` varchar(40) DEFAULT NULL,
  `sabor` varchar(80) DEFAULT NULL,
  `preco_unit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantidade` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `obs` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_itens_pedido` (`pedido_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_proteinas` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_pedido_id` int(10) UNSIGNED NOT NULL,
  `proteina_id` int(10) UNSIGNED DEFAULT NULL,
  `nome_proteina` varchar(80) NOT NULL COMMENT 'Snapshot do nome',
  PRIMARY KEY (`id`),
  KEY `idx_item_proteinas_item` (`item_pedido_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedido_status_log` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `status_novo` enum('novo','em_preparo','pronto','saiu_entrega','entregue','cancelado') NOT NULL,
  `adm_id` int(10) UNSIGNED DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status_log_pedido` (`pedido_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Configuração do restaurante
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `restaurante` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL DEFAULT 'Água Limpa',
  `taxa_entrega` decimal(10,2) NOT NULL DEFAULT 6.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `restaurante` (`id`, `nome`, `taxa_entrega`) VALUES (1, 'Água Limpa', 6.00)
ON DUPLICATE KEY UPDATE nome=VALUES(nome);

-- ------------------------------------------------------------
-- Ajustes em bancos que já tinham tabelas antigas
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS add_col_if_missing;
DELIMITER $$
CREATE PROCEDURE add_col_if_missing(IN p_table VARCHAR(64), IN p_col VARCHAR(64), IN p_def TEXT)
BEGIN
  IF EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table)
     AND NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col) THEN
    SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

CALL add_col_if_missing('clientes', 'senha_hash', 'VARCHAR(255) NULL AFTER `endereco`');
CALL add_col_if_missing('clientes', 'criado_em', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL add_col_if_missing('clientes', 'atualizado_em', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
CALL add_col_if_missing('produtos', 'categoria_id', 'INT(10) UNSIGNED NULL AFTER `id`');
CALL add_col_if_missing('produtos', 'img', 'VARCHAR(500) NULL');
CALL add_col_if_missing('produtos', 'ordem', 'INT(10) UNSIGNED NOT NULL DEFAULT 0');
CALL add_col_if_missing('produtos', 'ativo', 'TINYINT(1) NOT NULL DEFAULT 1');
CALL add_col_if_missing('produtos', 'atualizado_em', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

DROP PROCEDURE IF EXISTS add_col_if_missing;

-- ------------------------------------------------------------
-- View do painel administrativo
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `vw_resumo_hoje` AS
SELECT
  COUNT(*) AS total_pedidos,
  SUM(status = 'em_preparo') AS em_preparo,
  SUM(status = 'entregue') AS entregues,
  COALESCE(SUM(CASE WHEN status <> 'cancelado' THEN total ELSE 0 END),0) AS faturamento
FROM pedidos
WHERE DATE(criado_em) = CURDATE();

COMMIT;
