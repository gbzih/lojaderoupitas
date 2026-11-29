<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/Estoque.php';

class Entrada
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Lista o histórico de entradas com seus fornecedores
    public function listarTodas(): array
    {
        $sql = "
            SELECT
                e.id_entrada,
                e.id_produto,
                e.id_fornecedor,
                e.quantidade,
                e.data_entrada,
                p.nome AS produto_nome,
                c.nome AS categoria_nome,

                COALESCE(
                    f.nome,
                    'Não informado'
                ) AS fornecedor_nome

            FROM entrada e

            INNER JOIN produto p
                ON p.id_produto = e.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            LEFT JOIN fornecedor f
                ON f.id_fornecedor = e.id_fornecedor

            ORDER BY
                e.data_entrada DESC,
                e.id_entrada DESC
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista produtos disponíveis para entrada
    public function listarProdutos(): array
    {
        $sql = "
            SELECT
                p.id_produto,
                p.nome,
                COALESCE(e.quantidade, 0) AS estoque

            FROM produto p

            LEFT JOIN estoque e
                ON e.id_produto = p.id_produto

            WHERE p.ativo = 1

            ORDER BY p.nome ASC
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista fornecedores ativos para o formulário
    public function listarFornecedores(): array
    {
        $sql = "
            SELECT
                id_fornecedor,
                nome,
                cnpj

            FROM fornecedor

            WHERE ativo = 1

            ORDER BY nome ASC
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Registra uma entrada vinculada ao fornecedor
    // e atualiza automaticamente o estoque
    public function registrar(
        int $idProduto,
        int $quantidade,
        int $idFornecedor
    ): void {

        if (
            $idProduto <= 0 ||
            $idFornecedor <= 0 ||
            $quantidade <= 0 ||
            $quantidade > 2147483647
        ) {
            throw new RuntimeException(
                'Dados inválidos para entrada.'
            );
        }

        $estoqueModel = new Estoque();

        $estoqueModel->movimentar(
            $idProduto,
            'entrada',
            $quantidade,
            $idFornecedor
        );
    }

    // Total de registros de entrada
    public function totalEntradas(): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM entrada
        ";

        return (int) $this->conn
            ->query($sql)
            ->fetchColumn();
    }

    // Total de unidades recebidas
    public function totalUnidades(): int
    {
        $sql = "
            SELECT COALESCE(SUM(quantidade), 0)
            FROM entrada
        ";

        return (int) $this->conn
            ->query($sql)
            ->fetchColumn();
    }
}