<?php

require_once __DIR__ . '/../config/db.php';

class Dashboard
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Retorna o total de produtos ativos
    public function totalProdutos(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM produto

            WHERE ativo = 1
        ";

        $stmt = $this->conn->query($sql);

        return (int) $stmt->fetchColumn();
    }

    // Retorna o total de produtos com estoque baixo
    public function totalEstoqueBaixo(): int
    {
        $sql = "
            SELECT COUNT(DISTINCT p.id_produto)

            FROM estoque e

            INNER JOIN produto p
                ON p.id_produto = e.id_produto

            WHERE e.quantidade <= e.minimo

                AND p.ativo = 1
        ";

        $stmt = $this->conn->query($sql);

        return (int) $stmt->fetchColumn();
    }

    // Retorna o total de entradas registradas no mês atual
    public function totalEntradasMes(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM entrada

            WHERE MONTH(data_entrada) = MONTH(CURDATE())

                AND YEAR(data_entrada) = YEAR(CURDATE())
        ";

        $stmt = $this->conn->query($sql);

        return (int) $stmt->fetchColumn();
    }

    // Retorna o total de vendas registradas no mês atual
    public function totalVendasMes(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM venda

            WHERE MONTH(data_venda) = MONTH(CURDATE())

                AND YEAR(data_venda) = YEAR(CURDATE())
        ";

        $stmt = $this->conn->query($sql);

        return (int) $stmt->fetchColumn();
    }
}