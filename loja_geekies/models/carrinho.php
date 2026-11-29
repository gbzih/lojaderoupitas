<?php

require_once __DIR__ . '/../config/db.php';

class Carrinho
{
    private PDO $conn;

    // Define o preço final do produto
    private const PRECO_FINAL_SQL = "
        CASE
            WHEN p.em_oferta = 1
                AND p.preco_promocional IS NOT NULL
                AND p.preco_promocional > 0
                AND p.preco_promocional < p.preco
            THEN p.preco_promocional
            ELSE p.preco
        END
    ";

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // ==========================================
    // CARRINHO DO CLIENTE
    // ==========================================

    // Busca o carrinho existente
    public function buscarCarrinho(int $idCliente): ?array
    {
        $sql = "
            SELECT
                id_carrinho,
                id_cliente,
                data_criacao
            FROM carrinho
            WHERE id_cliente = :id_cliente
            ORDER BY id_carrinho ASC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        $carrinhos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($carrinhos) > 1) {

            throw new RuntimeException(
                'Foram encontrados carrinhos duplicados.'
            );
        }

        return $carrinhos[0] ?? null;
    }

    // Busca ou cria o carrinho
    // Utilizado dentro de uma transação
    private function obterOuCriarCarrinho(
        int $idCliente
    ): int
    {
        $carrinho = $this->buscarCarrinho($idCliente);

        if ($carrinho) {

            return (int) $carrinho['id_carrinho'];
        }

        $sql = "
            INSERT INTO carrinho (
                id_cliente,
                data_criacao
            )
            VALUES (
                :id_cliente,
                CURDATE()
            )
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        return (int) $this->conn->lastInsertId();
    }

    // Bloqueia o registro do cliente durante alterações
    private function bloquearCliente(
        int $idCliente
    ): void
    {
        $sql = "
            SELECT id_cliente
            FROM cliente
            WHERE id_cliente = :id_cliente
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        if (!$stmt->fetchColumn()) {

            throw new RuntimeException(
                'Cliente não encontrado.'
            );
        }
    }

    // ==========================================
    // LISTAGEM DOS PRODUTOS
    // ==========================================

    // Lista os itens pertencentes ao cliente
    public function listarItens(int $idCliente): array
    {
        $carrinho = $this->buscarCarrinho($idCliente);

        if (!$carrinho) {

            return [];
        }

        $sql = "
            SELECT
                ic.id_item_carrinho,
                ic.id_carrinho,
                ic.id_produto,
                ic.quantidade,

                p.nome,
                p.preco,
                p.preco_promocional,
                p.em_oferta,
                p.ativo,

                c.nome AS categoria_nome,

                COALESCE(e.estoque, 0) AS estoque,

                " . self::PRECO_FINAL_SQL . "
                    AS preco_final,

                (
                    ic.quantidade *
                    (" . self::PRECO_FINAL_SQL . ")
                ) AS subtotal

            FROM item_carrinho ic

            INNER JOIN produto p
                ON p.id_produto = ic.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            LEFT JOIN (
                SELECT
                    id_produto,
                    CASE
                        WHEN COUNT(*) = 1
                        THEN MAX(quantidade)
                        ELSE 0
                    END AS estoque
                FROM estoque
                GROUP BY id_produto
            ) e
                ON e.id_produto = p.id_produto

            WHERE ic.id_carrinho = :id_carrinho

            ORDER BY ic.id_item_carrinho ASC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_carrinho' =>
                (int) $carrinho['id_carrinho']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // ADICIONAR PRODUTOS
    // ==========================================

    public function adicionar(
        int $idCliente,
        int $idProduto,
        int $quantidade = 1
    ): void
    {
        if ($quantidade <= 0) {

            throw new RuntimeException(
                'Informe uma quantidade válida.'
            );
        }

        $this->conn->beginTransaction();

        try {

            $this->bloquearCliente($idCliente);

            // Verifica o produto e o estoque
            $estoque = $this->consultarEstoque(
                $idProduto
            );

            $idCarrinho = $this->obterOuCriarCarrinho(
                $idCliente
            );

            // Verifica se o produto já está no carrinho
            $sql = "
                SELECT
                    id_item_carrinho,
                    quantidade
                FROM item_carrinho
                WHERE id_carrinho = :id_carrinho
                    AND id_produto = :id_produto
                FOR UPDATE
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                ':id_carrinho' => $idCarrinho,
                ':id_produto' => $idProduto
            ]);

            $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($itens) > 1) {

                throw new RuntimeException(
                    'Foram encontrados itens duplicados.'
                );
            }

            $item = $itens[0] ?? null;

            $quantidadeAtual = $item
                ? (int) $item['quantidade']
                : 0;

            $novaQuantidade =
                $quantidadeAtual + $quantidade;

            // Impede quantidade superior ao estoque
            if ($novaQuantidade > $estoque) {

                throw new RuntimeException(
                    'Quantidade superior ao estoque disponível.'
                );
            }

            if ($item) {

                // Atualiza o produto existente
                $sql = "
                    UPDATE item_carrinho
                    SET quantidade = :quantidade
                    WHERE id_item_carrinho = :id_item
                ";

                $stmt = $this->conn->prepare($sql);

                $stmt->execute([
                    ':quantidade' => $novaQuantidade,
                    ':id_item' =>
                        (int) $item['id_item_carrinho']
                ]);

            } else {

                // Adiciona um novo produto
                $sql = "
                    INSERT INTO item_carrinho (
                        id_carrinho,
                        id_produto,
                        quantidade
                    )
                    VALUES (
                        :id_carrinho,
                        :id_produto,
                        :quantidade
                    )
                ";

                $stmt = $this->conn->prepare($sql);

                $stmt->execute([
                    ':id_carrinho' => $idCarrinho,
                    ':id_produto' => $idProduto,
                    ':quantidade' => $quantidade
                ]);
            }

            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // ATUALIZAR QUANTIDADE
    // ==========================================

    public function atualizarQuantidade(
        int $idCliente,
        int $idItem,
        int $quantidade
    ): void
    {
        if ($quantidade <= 0) {

            throw new RuntimeException(
                'Informe uma quantidade válida.'
            );
        }

        $this->conn->beginTransaction();

        try {

            $this->bloquearCliente($idCliente);

            $item = $this->buscarItem(
                $idCliente,
                $idItem
            );

            if (!$item) {

                throw new RuntimeException(
                    'Item não encontrado no seu carrinho.'
                );
            }

            $estoque = $this->consultarEstoque(
                (int) $item['id_produto']
            );

            if ($quantidade > $estoque) {

                throw new RuntimeException(
                    'Quantidade superior ao estoque disponível.'
                );
            }

            $sql = "
                UPDATE item_carrinho
                SET quantidade = :quantidade
                WHERE id_item_carrinho = :id_item
                    AND id_carrinho = :id_carrinho
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                ':quantidade' => $quantidade,
                ':id_item' => $idItem,
                ':id_carrinho' =>
                    (int) $item['id_carrinho']
            ]);

            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // REMOVER PRODUTOS
    // ==========================================

    public function remover(
        int $idCliente,
        int $idItem
    ): void
    {
        $this->conn->beginTransaction();

        try {

            $this->bloquearCliente($idCliente);

            $item = $this->buscarItem(
                $idCliente,
                $idItem
            );

            if (!$item) {

                throw new RuntimeException(
                    'Item não encontrado no seu carrinho.'
                );
            }

            $sql = "
                DELETE FROM item_carrinho
                WHERE id_item_carrinho = :id_item
                    AND id_carrinho = :id_carrinho
            ";

            $stmt = $this->conn->prepare($sql);

            $stmt->execute([
                ':id_item' => $idItem,
                ':id_carrinho' =>
                    (int) $item['id_carrinho']
            ]);

            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // LIMPAR CARRINHO
    // ==========================================

    public function limpar(int $idCliente): void
    {
        $this->conn->beginTransaction();

        try {

            $this->bloquearCliente($idCliente);

            $carrinho = $this->buscarCarrinho(
                $idCliente
            );

            if ($carrinho) {

                $sql = "
                    DELETE FROM item_carrinho
                    WHERE id_carrinho = :id_carrinho
                ";

                $stmt = $this->conn->prepare($sql);

                $stmt->execute([
                    ':id_carrinho' =>
                        (int) $carrinho['id_carrinho']
                ]);
            }

            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // CONTAGEM E VALORES
    // ==========================================

    // Retorna a quantidade total de unidades
    public function quantidadeTotal(
        int $idCliente
    ): int
    {
        $sql = "
            SELECT COALESCE(SUM(ic.quantidade), 0)

            FROM item_carrinho ic

            INNER JOIN carrinho ca
                ON ca.id_carrinho = ic.id_carrinho

            WHERE ca.id_cliente = :id_cliente
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        return (int) $stmt->fetchColumn();
    }

    // Retorna o valor total do carrinho
    public function valorTotal(
        int $idCliente
    ): float
    {
        $sql = "
            SELECT COALESCE(
                SUM(
                    ic.quantidade *
                    (" . self::PRECO_FINAL_SQL . ")
                ),
                0
            )

            FROM item_carrinho ic

            INNER JOIN carrinho ca
                ON ca.id_carrinho = ic.id_carrinho

            INNER JOIN produto p
                ON p.id_produto = ic.id_produto

            WHERE ca.id_cliente = :id_cliente
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        return (float) $stmt->fetchColumn();
    }

    // ==========================================
    // VALIDAÇÃO DO CARRINHO
    // ==========================================

    public function validarItens(
        int $idCliente
    ): array
    {
        $itens = $this->listarItens($idCliente);

        $avisos = [];

        if (empty($itens)) {

            $avisos[] = 'Seu carrinho está vazio.';

            return $avisos;
        }

        foreach ($itens as $item) {

            $nome = $item['nome'];

            $quantidade = (int) $item['quantidade'];

            $estoque = (int) $item['estoque'];

            if ((int) $item['ativo'] !== 1) {

                $avisos[] =
                    $nome . ' não está mais disponível.';

                continue;
            }

            if ($quantidade <= 0) {

                $avisos[] =
                    'Quantidade inválida para ' .
                    $nome . '.';

                continue;
            }

            if ($estoque <= 0) {

                $avisos[] =
                    $nome . ' está esgotado.';

                continue;
            }

            if ($quantidade > $estoque) {

                $avisos[] =
                    $nome .
                    ' possui apenas ' .
                    $estoque .
                    ' unidade(s) disponível(is).';
            }
        }

        return $avisos;
    }

    // ==========================================
    // MÉTODOS AUXILIARES
    // ==========================================

    // Busca um item pertencente ao cliente
    private function buscarItem(
        int $idCliente,
        int $idItem
    ): ?array
    {
        $sql = "
            SELECT
                ic.id_item_carrinho,
                ic.id_carrinho,
                ic.id_produto,
                ic.quantidade

            FROM item_carrinho ic

            INNER JOIN carrinho ca
                ON ca.id_carrinho = ic.id_carrinho

            WHERE ic.id_item_carrinho = :id_item
                AND ca.id_cliente = :id_cliente

            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_item' => $idItem,
            ':id_cliente' => $idCliente
        ]);

        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        return $item ?: null;
    }

    // Consulta o estoque e verifica o produto
    private function consultarEstoque(
        int $idProduto
    ): int
    {
        $sql = "
            SELECT
                id_produto,
                ativo
            FROM produto
            WHERE id_produto = :id_produto
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_produto' => $idProduto
        ]);

        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {

            throw new RuntimeException(
                'Produto não encontrado.'
            );
        }

        if ((int) $produto['ativo'] !== 1) {

            throw new RuntimeException(
                'Este produto não está disponível.'
            );
        }

        $sql = "
            SELECT quantidade
            FROM estoque
            WHERE id_produto = :id_produto
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id_produto' => $idProduto
        ]);

        $registros = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        if (count($registros) > 1) {

            throw new RuntimeException(
                'Foram encontrados registros de estoque duplicados.'
            );
        }

        $estoque = (int) (
            $registros[0]['quantidade'] ?? 0
        );

        if ($estoque <= 0) {

            throw new RuntimeException(
                'Este produto está esgotado.'
            );
        }

        return $estoque;
    }
}