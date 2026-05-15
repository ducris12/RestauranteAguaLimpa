SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE TABLE `administradores` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(100) NOT NULL DEFAULT 'Administrador',
  `email` varchar(150) NOT NULL,
  `senha_hash` varchar(255) NOT NULL COMMENT 'Use password_hash() do PHP',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_login` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `administradores` (`id`, `nome`, `email`, `senha_hash`, `ativo`, `ultimo_login`, `criado_em`, `atualizado_em`) VALUES
(1, 'Administrador', 'gerencia@agualimpa.com', '$2y$10$zPtIGfdJ1OOy0v6XwPtLsecPISOZW0NZ.6bRy.O2gv18vI48P1/gi', 1, '2026-05-14 21:07:39', '2026-05-14 11:59:34', '2026-05-14 21:07:39');

CREATE TABLE `categorias` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(50) NOT NULL COMMENT 'Ex: marmitas, bebidas',
  `nome` varchar(80) NOT NULL,
  `icone` varchar(10) DEFAULT '?',
  `ordem` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id`, `slug`, `nome`, `icone`, `ordem`, `ativo`) VALUES
(1, 'marmitas', 'Marmitas', '🍱', 1, 1),
(2, 'bebidas', 'Bebidas', '🥤', 2, 1);

CREATE TABLE `clientes` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(120) NOT NULL,
  `telefone` varchar(20) NOT NULL COMMENT 'Somente dígitos, 10 ou 11',
  `endereco` varchar(300) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `clientes` (`id`, `nome`, `telefone`, `endereco`, `criado_em`, `atualizado_em`) VALUES
(1, 'Cristopher Eduardo', '16997556053', 'Rua das acacias, Jardim Paraiso, 883', '2026-05-14 20:56:11', '2026-05-14 20:56:11'),
(2, 'Gabriel Mendes', '16988614069', 'Retirada no Local', '2026-05-14 22:02:58', '2026-05-14 22:10:26');

CREATE TABLE `item_proteinas` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_pedido_id` int(10) UNSIGNED NOT NULL,
  `proteina_id` int(10) UNSIGNED DEFAULT NULL,
  `nome_proteina` varchar(80) NOT NULL COMMENT 'Snapshot do nome'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `item_proteinas` (`id`, `item_pedido_id`, `proteina_id`, `nome_proteina`) VALUES
(1, 1, 1, 'Frango Grelhado'),
(2, 1, 4, 'Bife Acebolado'),
(3, 1, 5, 'Iscas de Carne');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;