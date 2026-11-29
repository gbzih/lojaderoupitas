-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 29/11/2026 às 23:26
-- Versão do servidor: 10.11.16-MariaDB
-- Versão do PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `loja_geekies`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `administrador`
--

CREATE TABLE `administrador` (
  `id_administrador` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nivelAcesso` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `administrador`
--

INSERT INTO `administrador` (`id_administrador`, `id_usuario`, `nivelAcesso`) VALUES
(1, 1, 'admin');

-- --------------------------------------------------------

--
-- Estrutura para tabela `carrinho`
--

CREATE TABLE `carrinho` (
  `id_carrinho` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `data_criacao` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `carrinho`
--

INSERT INTO `carrinho` (`id_carrinho`, `id_cliente`, `data_criacao`) VALUES
(1, 1, '2026-11-28'),
(2, 2, '2026-11-29');

-- --------------------------------------------------------

--
-- Estrutura para tabela `categoria`
--

CREATE TABLE `categoria` (
  `id_categoria` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nome`) VALUES
(1, 'Livros'),
(2, 'Hqs'),
(3, 'Manga'),
(4, 'Light Novels');

-- --------------------------------------------------------

--
-- Estrutura para tabela `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `id_usuario`, `cpf`, `telefone`) VALUES
(1, 2, '09136021245', NULL),
(2, 3, '03082129595', '+18691280331');

-- --------------------------------------------------------

--
-- Estrutura para tabela `endereco_entrega`
--

CREATE TABLE `endereco_entrega` (
  `id_endereco` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `endereco` varchar(255) NOT NULL,
  `cidade` varchar(100) NOT NULL,
  `cep` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `endereco_entrega`
--

INSERT INTO `endereco_entrega` (`id_endereco`, `id_pedido`, `endereco`, `cidade`, `cep`) VALUES
(1, 1, 'Rua Monica N32', 'Nova Iguacu', '26298-620'),
(2, 2, 'Rua Monica N32', 'Camboriu', '26298-506'),
(3, 3, 'Rua Gustavo Cruz Apartamento lote 21', 'Nova Iorque', '26298-518'),
(4, 4, 'Rua liberdade', 'Luzes', '26298-524'),
(5, 5, 'Rua Maria Manoela', 'Jose Soares', '26210-120'),
(6, 6, 'United States, New York, Appartment 345', 'New York', '26221-140'),
(7, 7, 'United States, New York, Appartment 345', 'Mississipi', '26221-140'),
(8, 8, '5807 Millbrook Rd', 'Nashville', '26285-000');

-- --------------------------------------------------------

--
-- Estrutura para tabela `entrada`
--

CREATE TABLE `entrada` (
  `id_entrada` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `id_fornecedor` int(11) DEFAULT NULL,
  `quantidade` int(11) NOT NULL,
  `data_entrada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `entrada`
--

INSERT INTO `entrada` (`id_entrada`, `id_produto`, `id_fornecedor`, `quantidade`, `data_entrada`) VALUES
(1, 5, 1, 15, '2026-11-28 01:45:02'),
(2, 5, 1, 15, '2026-11-28 01:45:54'),
(3, 16, 1, 5, '2026-11-28 01:47:58');

-- --------------------------------------------------------

--
-- Estrutura para tabela `estoque`
--

CREATE TABLE `estoque` (
  `id_estoque` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL DEFAULT 0,
  `minimo` int(11) NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `estoque`
--

INSERT INTO `estoque` (`id_estoque`, `id_produto`, `quantidade`, `minimo`) VALUES
(1, 5, 45, 5),
(3, 18, 15, 5),
(4, 16, 9, 5),
(5, 15, 12, 5),
(6, 2, 64, 5),
(7, 8, 554, 5),
(8, 3, 42, 5),
(9, 6, 88, 5),
(10, 19, 92, 5),
(11, 17, 11, 5),
(12, 14, 3, 5),
(13, 4, 1, 5),
(14, 1, 3, 5),
(15, 12, 61, 5),
(16, 13, 41, 5),
(17, 9, 86, 5),
(18, 10, 1002, 5),
(19, 20, 218, 5),
(20, 11, 112, 5),
(21, 7, 427, 5);

-- --------------------------------------------------------

--
-- Estrutura para tabela `fornecedor`
--

CREATE TABLE `fornecedor` (
  `id_fornecedor` int(11) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `cnpj` varchar(14) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `fornecedor`
--

INSERT INTO `fornecedor` (`id_fornecedor`, `nome`, `cnpj`, `email`, `telefone`, `ativo`) VALUES
(1, 'Editora Poliamozito', '11222333000181', 'poliamozito@gmail.com', '(21) 12351-3131', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `item_carrinho`
--

CREATE TABLE `item_carrinho` (
  `id_item_carrinho` int(11) NOT NULL,
  `id_carrinho` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `item_pedido`
--

CREATE TABLE `item_pedido` (
  `id_item_pedido` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `item_pedido`
--

INSERT INTO `item_pedido` (`id_item_pedido`, `id_pedido`, `id_produto`, `quantidade`, `preco_unitario`) VALUES
(1, 1, 1, 1, 99.99),
(2, 2, 7, 1, 55.00),
(3, 3, 8, 1, 47.00),
(4, 4, 2, 1, 64.44),
(5, 5, 2, 1, 64.44),
(6, 6, 9, 1, 75.00),
(7, 7, 19, 1, 45.00),
(8, 8, 1, 2, 99.99);

-- --------------------------------------------------------

--
-- Estrutura para tabela `pagamento`
--

CREATE TABLE `pagamento` (
  `id_pagamento` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `forma_pagamento` varchar(50) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `status_pagamento` varchar(50) NOT NULL,
  `data_pagamento` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `pagamento`
--

INSERT INTO `pagamento` (`id_pagamento`, `id_pedido`, `forma_pagamento`, `valor`, `status_pagamento`, `data_pagamento`) VALUES
(1, 1, 'pix', 99.99, 'aprovado', '2026-11-28'),
(2, 2, 'cartao', 55.00, 'aprovado', '2026-11-28'),
(3, 3, 'boleto', 47.00, 'aprovado', '2026-11-28'),
(4, 4, 'cartao', 64.44, 'aprovado', '2026-11-28'),
(5, 5, 'boleto', 64.44, 'aprovado', '2026-11-29'),
(6, 6, 'cartao', 75.00, 'aprovado', '2026-11-29'),
(7, 7, 'pix', 45.00, 'cancelado', '2026-11-29'),
(8, 8, 'boleto', 199.98, 'cancelado', '2026-11-29');

-- --------------------------------------------------------

--
-- Estrutura para tabela `pedido`
--

CREATE TABLE `pedido` (
  `id_pedido` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `data_pedido` date NOT NULL,
  `status` varchar(50) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `pedido`
--

INSERT INTO `pedido` (`id_pedido`, `id_cliente`, `data_pedido`, `status`, `valor_total`) VALUES
(1, 1, '2026-11-28', 'pago', 99.99),
(2, 1, '2026-11-28', 'pago', 55.00),
(3, 1, '2026-11-28', 'pago', 47.00),
(4, 1, '2026-11-28', 'pago', 64.44),
(5, 1, '2026-11-29', 'pago', 64.44),
(6, 2, '2026-11-29', 'pago', 75.00),
(7, 2, '2026-11-29', 'cancelado', 45.00),
(8, 2, '2026-11-29', 'cancelado', 199.98);

-- --------------------------------------------------------

--
-- Estrutura para tabela `produto`
--

CREATE TABLE `produto` (
  `id_produto` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `descricao` text DEFAULT NULL,
  `preco` decimal(10,2) NOT NULL,
  `preco_promocional` decimal(10,2) DEFAULT NULL,
  `em_oferta` tinyint(1) NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `produto`
--

INSERT INTO `produto` (`id_produto`, `id_categoria`, `nome`, `descricao`, `preco`, `preco_promocional`, `em_oferta`, `ativo`) VALUES
(1, 1, 'O Nome do Vento', 'Edição em capa dura ou brochura com acabamento de alta qualidade, impressa em papel de excelente gramagem para uma leitura confortável e sem fadiga visual. Uma obra indispensável para os amantes da literatura e colecionadores, ideal para expandir a tua biblioteca com uma narrativa envolvente do início ao fim.', 99.99, NULL, 0, 1),
(2, 1, 'Duna', 'Edição em capa dura ou brochura com acabamento de alta qualidade, impressa em papel de excelente gramagem para uma leitura confortável e sem fadiga visual. Uma obra indispensável para os amantes da literatura e colecionadores, ideal para expandir a tua biblioteca com uma narrativa envolvente do início ao fim.', 89.00, 64.44, 1, 1),
(3, 1, 'Harry Potter', 'Edição em capa dura ou brochura com acabamento de alta qualidade, impressa em papel de excelente gramagem para uma leitura confortável e sem fadiga visual. Uma obra indispensável para os amantes da literatura e colecionadores, ideal para expandir a tua biblioteca com uma narrativa envolvente do início ao fim.', 27.00, NULL, 0, 1),
(4, 1, 'O Hobbit', 'Edição em capa dura ou brochura com acabamento de alta qualidade, impressa em papel de excelente gramagem para uma leitura confortável e sem fadiga visual. Uma obra indispensável para os amantes da literatura e colecionadores, ideal para expandir a tua biblioteca com uma narrativa envolvente do início ao fim.', 23.00, NULL, 0, 1),
(5, 2, 'Batman: O Cavaleiro das Trevas', 'Edição impressa com acabamento de alta qualidade, produzida em papel de excelente gramagem para valorizar cada detalhe das ilustrações e proporcionar uma experiência de leitura confortável. Com histórias envolventes, arte visual expressiva e narrativas dinâmicas, é uma peça indispensável para os apreciadores da nona arte e colecionadores. Ideal para enriquecer a tua coleção e explorar diferentes universos e personagens.', 49.00, NULL, 0, 1),
(6, 2, 'Homem-Aranha: A Última Caçada de Kraven', 'Edição impressa com acabamento de alta qualidade, produzida em papel de excelente gramagem para valorizar cada detalhe das ilustrações e proporcionar uma experiência de leitura confortável. Com histórias envolventes, arte visual expressiva e narrativas dinâmicas, é uma peça indispensável para os apreciadores da nona arte e colecionadores. Ideal para enriquecer a tua coleção e explorar diferentes universos e personagens.', 47.00, NULL, 0, 1),
(7, 2, 'Watchmen', 'Edição impressa com acabamento de alta qualidade, produzida em papel de excelente gramagem para valorizar cada detalhe das ilustrações e proporcionar uma experiência de leitura confortável. Com histórias envolventes, arte visual expressiva e narrativas dinâmicas, é uma peça indispensável para os apreciadores da nona arte e colecionadores. Ideal para enriquecer a tua coleção e explorar diferentes universos e personagens.', 55.00, NULL, 0, 1),
(8, 2, 'Guerra Civil', 'Edição impressa com acabamento de alta qualidade, produzida em papel de excelente gramagem para valorizar cada detalhe das ilustrações e proporcionar uma experiência de leitura confortável. Com histórias envolventes, arte visual expressiva e narrativas dinâmicas, é uma peça indispensável para os apreciadores da nona arte e colecionadores. Ideal para enriquecer a tua coleção e explorar diferentes universos e personagens.', 47.00, NULL, 0, 1),
(9, 2, 'Reino do Amanhã', 'Edição impressa com acabamento de alta qualidade, produzida em papel de excelente gramagem para valorizar cada detalhe das ilustrações e proporcionar uma experiência de leitura confortável. Com histórias envolventes, arte visual expressiva e narrativas dinâmicas, é uma peça indispensável para os apreciadores da nona arte e colecionadores. Ideal para enriquecer a tua coleção e explorar diferentes universos e personagens.', 75.00, NULL, 0, 1),
(10, 4, 'Solo Leveling', 'Obra literária ilustrada, apresentada em edição de capa dura ou brochura, com acabamento de alta qualidade e impressão em papel de excelente gramagem para proporcionar uma leitura confortável e agradável. Combina uma narrativa envolvente com ilustrações que complementam a experiência literária, sendo uma excelente escolha para fãs de literatura japonesa e colecionadores. Ideal para expandir a tua biblioteca com histórias cativantes e universos únicos.', 25.00, NULL, 0, 1),
(11, 4, 'Sword Art Online', 'Obra literária ilustrada, apresentada em edição de capa dura ou brochura, com acabamento de alta qualidade e impressão em papel de excelente gramagem para proporcionar uma leitura confortável e agradável. Combina uma narrativa envolvente com ilustrações que complementam a experiência literária, sendo uma excelente escolha para fãs de literatura japonesa e colecionadores. Ideal para expandir a tua biblioteca com histórias cativantes e universos únicos.', 35.00, NULL, 0, 1),
(12, 4, 'Overlord', 'Obra literária ilustrada, apresentada em edição de capa dura ou brochura, com acabamento de alta qualidade e impressão em papel de excelente gramagem para proporcionar uma leitura confortável e agradável. Combina uma narrativa envolvente com ilustrações que complementam a experiência literária, sendo uma excelente escolha para fãs de literatura japonesa e colecionadores. Ideal para expandir a tua biblioteca com histórias cativantes e universos únicos.', 75.00, NULL, 0, 1),
(13, 4, 'Re:Zero', 'Obra literária ilustrada, apresentada em edição de capa dura ou brochura, com acabamento de alta qualidade e impressão em papel de excelente gramagem para proporcionar uma leitura confortável e agradável. Combina uma narrativa envolvente com ilustrações que complementam a experiência literária, sendo uma excelente escolha para fãs de literatura japonesa e colecionadores. Ideal para expandir a tua biblioteca com histórias cativantes e universos únicos.', 90.00, NULL, 0, 1),
(14, 4, 'No Game No Life', 'Obra literária ilustrada, apresentada em edição de capa dura ou brochura, com acabamento de alta qualidade e impressão em papel de excelente gramagem para proporcionar uma leitura confortável e agradável. Combina uma narrativa envolvente com ilustrações que complementam a experiência literária, sendo uma excelente escolha para fãs de literatura japonesa e colecionadores. Ideal para expandir a tua biblioteca com histórias cativantes e universos únicos.', 53.00, NULL, 0, 1),
(15, 3, 'Chainsaw Man', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 75.00, NULL, 0, 1),
(16, 3, 'Dragon Ball Super', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 77.00, NULL, 0, 1),
(17, 3, 'Naruto', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 75.00, NULL, 0, 1),
(18, 3, 'Bleach', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 79.99, NULL, 0, 1),
(19, 3, 'My Hero Academia', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 45.00, NULL, 0, 1),
(20, 3, 'Spy x Family', 'Edição impressa com acabamento de qualidade, cuidadosamente produzida para proporcionar uma experiência de leitura agradável e valorizar a arte e a narrativa de cada obra. Reúne histórias ilustradas, personagens marcantes e universos distintos, sendo uma excelente opção para leitores de todas as idades e entusiastas da banda desenhada. Ideal para ampliar a tua coleção e desfrutar de grandes histórias em formato ilustrado.', 37.00, NULL, 0, 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nome`, `email`, `senha`) VALUES
(1, 'ADM', 'admin@gmail.com', '$2a$12$jb5WrA0HyT8iDbLGroHtxeo2yWjwIslQ1yvkvEbofLugNsSYXoAMi'),
(2, 'Guilherme Barbosa de Almeida Machado', 'gb@gmail.com', '$2y$12$Ce8PLLWnClyyvtiPDQUKLeiy2VEVL6uIx02k1snOlEZ/pJKcQo1f.'),
(3, 'Daney Carey', 'danitool@gmail.com', '$2y$12$kPCEybRu5gJpQBdOSoe1vueIhTcjOPpFG8IKeFYF.amPgusFBQSbC');

-- --------------------------------------------------------

--
-- Estrutura para tabela `venda`
--

CREATE TABLE `venda` (
  `id_venda` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `data_venda` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `venda`
--

INSERT INTO `venda` (`id_venda`, `id_produto`, `quantidade`, `valor_total`, `data_venda`) VALUES
(1, 1, 1, 99.99, '2026-11-28 16:13:29'),
(2, 7, 1, 55.00, '2026-11-28 16:52:12'),
(3, 8, 1, 47.00, '2026-11-28 16:58:44'),
(4, 2, 1, 64.44, '2026-11-28 18:01:55'),
(5, 2, 1, 64.44, '2026-11-29 13:17:00'),
(6, 9, 1, 75.00, '2026-11-29 17:26:09'),
(7, 19, 1, 45.00, '2026-11-29 18:01:13'),
(8, 1, 2, 199.98, '2026-11-29 18:29:53');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `administrador`
--
ALTER TABLE `administrador`
  ADD PRIMARY KEY (`id_administrador`),
  ADD UNIQUE KEY `id_usuario_2` (`id_usuario`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Índices de tabela `carrinho`
--
ALTER TABLE `carrinho`
  ADD PRIMARY KEY (`id_carrinho`),
  ADD KEY `id_cliente` (`id_cliente`);

--
-- Índices de tabela `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`id_categoria`);

--
-- Índices de tabela `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `cpf` (`cpf`),
  ADD UNIQUE KEY `id_usuario_2` (`id_usuario`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Índices de tabela `endereco_entrega`
--
ALTER TABLE `endereco_entrega`
  ADD PRIMARY KEY (`id_endereco`),
  ADD UNIQUE KEY `uk_endereco_pedido` (`id_pedido`);

--
-- Índices de tabela `entrada`
--
ALTER TABLE `entrada`
  ADD PRIMARY KEY (`id_entrada`),
  ADD KEY `id_produto` (`id_produto`),
  ADD KEY `fk_entrada_fornecedor` (`id_fornecedor`);

--
-- Índices de tabela `estoque`
--
ALTER TABLE `estoque`
  ADD PRIMARY KEY (`id_estoque`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `fornecedor`
--
ALTER TABLE `fornecedor`
  ADD PRIMARY KEY (`id_fornecedor`),
  ADD UNIQUE KEY `cnpj` (`cnpj`);

--
-- Índices de tabela `item_carrinho`
--
ALTER TABLE `item_carrinho`
  ADD PRIMARY KEY (`id_item_carrinho`),
  ADD KEY `id_carrinho` (`id_carrinho`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `item_pedido`
--
ALTER TABLE `item_pedido`
  ADD PRIMARY KEY (`id_item_pedido`),
  ADD KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `pagamento`
--
ALTER TABLE `pagamento`
  ADD PRIMARY KEY (`id_pagamento`),
  ADD KEY `id_pedido` (`id_pedido`);

--
-- Índices de tabela `pedido`
--
ALTER TABLE `pedido`
  ADD PRIMARY KEY (`id_pedido`),
  ADD KEY `id_cliente` (`id_cliente`);

--
-- Índices de tabela `produto`
--
ALTER TABLE `produto`
  ADD PRIMARY KEY (`id_produto`),
  ADD KEY `id_categoria` (`id_categoria`);

--
-- Índices de tabela `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices de tabela `venda`
--
ALTER TABLE `venda`
  ADD PRIMARY KEY (`id_venda`),
  ADD KEY `id_produto` (`id_produto`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `administrador`
--
ALTER TABLE `administrador`
  MODIFY `id_administrador` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `carrinho`
--
ALTER TABLE `carrinho`
  MODIFY `id_carrinho` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `categoria`
--
ALTER TABLE `categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `endereco_entrega`
--
ALTER TABLE `endereco_entrega`
  MODIFY `id_endereco` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `entrada`
--
ALTER TABLE `entrada`
  MODIFY `id_entrada` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `estoque`
--
ALTER TABLE `estoque`
  MODIFY `id_estoque` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de tabela `fornecedor`
--
ALTER TABLE `fornecedor`
  MODIFY `id_fornecedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `item_carrinho`
--
ALTER TABLE `item_carrinho`
  MODIFY `id_item_carrinho` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `item_pedido`
--
ALTER TABLE `item_pedido`
  MODIFY `id_item_pedido` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `pagamento`
--
ALTER TABLE `pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `pedido`
--
ALTER TABLE `pedido`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `produto`
--
ALTER TABLE `produto`
  MODIFY `id_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de tabela `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `venda`
--
ALTER TABLE `venda`
  MODIFY `id_venda` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `administrador`
--
ALTER TABLE `administrador`
  ADD CONSTRAINT `administrador_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Restrições para tabelas `carrinho`
--
ALTER TABLE `carrinho`
  ADD CONSTRAINT `carrinho_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`);

--
-- Restrições para tabelas `cliente`
--
ALTER TABLE `cliente`
  ADD CONSTRAINT `cliente_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Restrições para tabelas `endereco_entrega`
--
ALTER TABLE `endereco_entrega`
  ADD CONSTRAINT `fk_endereco_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `entrada`
--
ALTER TABLE `entrada`
  ADD CONSTRAINT `entrada_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`),
  ADD CONSTRAINT `fk_entrada_fornecedor` FOREIGN KEY (`id_fornecedor`) REFERENCES `fornecedor` (`id_fornecedor`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `estoque`
--
ALTER TABLE `estoque`
  ADD CONSTRAINT `estoque_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);

--
-- Restrições para tabelas `item_carrinho`
--
ALTER TABLE `item_carrinho`
  ADD CONSTRAINT `item_carrinho_ibfk_1` FOREIGN KEY (`id_carrinho`) REFERENCES `carrinho` (`id_carrinho`) ON DELETE CASCADE,
  ADD CONSTRAINT `item_carrinho_ibfk_2` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);

--
-- Restrições para tabelas `item_pedido`
--
ALTER TABLE `item_pedido`
  ADD CONSTRAINT `item_pedido_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE,
  ADD CONSTRAINT `item_pedido_ibfk_2` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);

--
-- Restrições para tabelas `pagamento`
--
ALTER TABLE `pagamento`
  ADD CONSTRAINT `pagamento_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`) ON DELETE CASCADE;

--
-- Restrições para tabelas `pedido`
--
ALTER TABLE `pedido`
  ADD CONSTRAINT `pedido_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`);

--
-- Restrições para tabelas `produto`
--
ALTER TABLE `produto`
  ADD CONSTRAINT `produto_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`);

--
-- Restrições para tabelas `venda`
--
ALTER TABLE `venda`
  ADD CONSTRAINT `venda_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
