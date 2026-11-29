<?php

require_once __DIR__ . '/../config/db.php';

class Venda
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Origem das vendas efetivamente aprovadas
    private function vendasValidas(): string
    {
        return "
            (
                SELECT
                    ip.id_item_pedido AS id_venda,
                    ip.id_produto,
                    ip.quantidade,

                    (ip.quantidade * ip.preco_unitario)
                        AS valor_total,

                    pg.data_pagamento AS data_venda

                FROM item_pedido ip

                INNER JOIN pedido pe
                    ON pe.id_pedido = ip.id_pedido

                INNER JOIN (
                    SELECT
                        id_pedido,
                        MAX(data_pagamento) AS data_pagamento

                    FROM pagamento

                    WHERE status_pagamento = 'aprovado'

                    GROUP BY id_pedido
                ) pg
                    ON pg.id_pedido = pe.id_pedido

                WHERE pe.status IN (
                    'pago',
                    'enviado',
                    'entregue'
                )
            )
        ";
    }

    // Lista todas as vendas válidas
    public function listarTodas(): array
    {
        $vendas = $this->vendasValidas();

        $sql = "
            SELECT
                v.id_venda,
                v.id_produto,
                v.quantidade,
                v.valor_total,
                v.data_venda,
                p.nome AS produto_nome,
                c.nome AS categoria_nome

            FROM {$vendas} v

            INNER JOIN produto p
                ON p.id_produto = v.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            ORDER BY
                v.data_venda DESC,
                v.id_venda DESC
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca um item de venda pelo ID apresentado na listagem
    public function buscarPorId(int $idVenda): ?array
    {
        $vendas = $this->vendasValidas();

        $stmt = $this->conn->prepare("
            SELECT
                v.id_venda,
                v.id_produto,
                v.quantidade,
                v.valor_total,
                v.data_venda,
                p.nome AS produto_nome,
                c.nome AS categoria_nome

            FROM {$vendas} v

            INNER JOIN produto p
                ON p.id_produto = v.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            WHERE v.id_venda = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $idVenda
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // Lista vendas realizadas em determinado período
    public function listarPorPeriodo(
        string $inicio,
        string $fim
    ): array {

        $vendas = $this->vendasValidas();

        $stmt = $this->conn->prepare("
            SELECT
                v.id_venda,
                v.id_produto,
                v.quantidade,
                v.valor_total,
                v.data_venda,
                p.nome AS produto_nome,
                c.nome AS categoria_nome

            FROM {$vendas} v

            INNER JOIN produto p
                ON p.id_produto = v.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            WHERE v.data_venda >= :inicio

                AND v.data_venda <
                    DATE_ADD(:fim, INTERVAL 1 DAY)

            ORDER BY
                v.data_venda DESC,
                v.id_venda DESC
        ");

        $stmt->execute([
            ':inicio' => $inicio,
            ':fim' => $fim
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Total de registros de venda válidos
    public function totalVendas(): int
    {
        $vendas = $this->vendasValidas();

        return (int) $this->conn
            ->query("
                SELECT COUNT(*)
                FROM {$vendas} v
            ")
            ->fetchColumn();
    }

    // Total de unidades efetivamente vendidas
    public function totalUnidades(): int
    {
        $vendas = $this->vendasValidas();

        return (int) $this->conn
            ->query("
                SELECT COALESCE(SUM(v.quantidade), 0)
                FROM {$vendas} v
            ")
            ->fetchColumn();
    }

    // Faturamento total sem pedidos cancelados
    public function faturamentoTotal(): float
    {
        $vendas = $this->vendasValidas();

        return (float) $this->conn
            ->query("
                SELECT COALESCE(SUM(v.valor_total), 0)
                FROM {$vendas} v
            ")
            ->fetchColumn();
    }

    // Faturamento do dia atual
    public function faturamentoHoje(): float
    {
        $vendas = $this->vendasValidas();

        $sql = "
            SELECT COALESCE(SUM(v.valor_total), 0)

            FROM {$vendas} v

            WHERE v.data_venda >= CURDATE()

                AND v.data_venda <
                    DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        ";

        return (float) $this->conn
            ->query($sql)
            ->fetchColumn();
    }

    // Lista os cinco produtos mais vendidos
    public function produtosMaisVendidos(): array
    {
        $vendas = $this->vendasValidas();

        $sql = "
            SELECT
                p.id_produto,
                p.nome AS produto_nome,
                SUM(v.quantidade) AS total_vendido,
                SUM(v.valor_total) AS faturamento

            FROM {$vendas} v

            INNER JOIN produto p
                ON p.id_produto = v.id_produto

            GROUP BY
                p.id_produto,
                p.nome

            ORDER BY
                total_vendido DESC,
                p.id_produto ASC

            LIMIT 5
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Gera o relatório administrativo
    public function gerarRelatorio(int $dias = 30): array
    {
        // Períodos permitidos
        if (!in_array($dias, [7, 30, 90], true)) {
            $dias = 30;
        }

        $vendas = $this->vendasValidas();

        // Inclui o dia atual no período
        $intervalo = $dias - 1;

        $datas = $this->conn->query("
            SELECT
                DATE_SUB(
                    CURDATE(),
                    INTERVAL {$intervalo} DAY
                ) AS inicio,

                CURDATE() AS fim
        ")->fetch(PDO::FETCH_ASSOC);

        $inicio = $datas['inicio'];
        $fim = $datas['fim'];

        $parametros = [
            ':inicio' => $inicio,
            ':fim' => $fim
        ];

        // Resumo financeiro do período
        // Pedidos cancelados não são contabilizados
        $stmt = $this->conn->prepare("
            SELECT
                COALESCE(SUM(v.valor_total), 0)
                    AS faturamento,

                COALESCE(SUM(v.quantidade), 0)
                    AS unidades_vendidas

            FROM {$vendas} v

            WHERE v.data_venda >= :inicio

                AND v.data_venda <
                    DATE_ADD(:fim, INTERVAL 1 DAY)
        ");

        $stmt->execute($parametros);

        $resumoVendas = $stmt->fetch(PDO::FETCH_ASSOC);

        // Total de pedidos realizados no período
        // Inclui pedidos pendentes e cancelados
        $stmt = $this->conn->prepare("
            SELECT COUNT(*)

            FROM pedido

            WHERE data_pedido >= :inicio

                AND data_pedido <
                    DATE_ADD(:fim, INTERVAL 1 DAY)
        ");

        $stmt->execute($parametros);

        $totalPedidos = (int) $stmt->fetchColumn();

        // Total geral de clientes cadastrados
        $totalClientes = (int) $this->conn
            ->query("
                SELECT COUNT(*)
                FROM cliente
            ")
            ->fetchColumn();

        // Total geral de produtos cadastrados
        $totalProdutos = (int) $this->conn
            ->query("
                SELECT COUNT(*)
                FROM produto
            ")
            ->fetchColumn();

        // Produtos mais vendidos no período
        $stmt = $this->conn->prepare("
            SELECT
                p.id_produto,
                p.nome AS produto_nome,

                SUM(v.quantidade)
                    AS total_vendido,

                SUM(v.valor_total)
                    AS faturamento

            FROM {$vendas} v

            INNER JOIN produto p
                ON p.id_produto = v.id_produto

            WHERE v.data_venda >= :inicio

                AND v.data_venda <
                    DATE_ADD(:fim, INTERVAL 1 DAY)

            GROUP BY
                p.id_produto,
                p.nome

            ORDER BY
                total_vendido DESC,
                p.id_produto ASC

            LIMIT 5
        ");

        $stmt->execute($parametros);

        $maisVendidos = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        // Situação dos pedidos realizados no período
        $statusPedidos = [
            'pendente' => 0,
            'pago' => 0,
            'enviado' => 0,
            'entregue' => 0,
            'cancelado' => 0
        ];

        $stmt = $this->conn->prepare("
            SELECT
                status,
                COUNT(*) AS total

            FROM pedido

            WHERE data_pedido >= :inicio

                AND data_pedido <
                    DATE_ADD(:fim, INTERVAL 1 DAY)

            GROUP BY status
        ");

        $stmt->execute($parametros);

        foreach (
            $stmt->fetchAll(PDO::FETCH_ASSOC) as $pedido
        ) {

            $status = $pedido['status'];

            $statusPedidos[$status] =
                (int) $pedido['total'];
        }

        // Resumo da situação atual do estoque
        $resumoEstoque = $this->conn->query("
            SELECT
                COUNT(*) AS produtos_ativos,

                COALESCE(
                    SUM(
                        CASE
                            WHEN COALESCE(e.quantidade, 0) > 0

                            AND COALESCE(e.quantidade, 0)
                                <= COALESCE(e.minimo, 5)

                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS estoque_baixo,

                COALESCE(
                    SUM(
                        CASE
                            WHEN COALESCE(e.quantidade, 0) = 0
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS sem_estoque

            FROM produto p

            LEFT JOIN (
                SELECT
                    id_produto,
                    SUM(quantidade) AS quantidade,
                    MAX(minimo) AS minimo

                FROM estoque

                GROUP BY id_produto
            ) e
                ON e.id_produto = p.id_produto

            WHERE p.ativo = 1

        ")->fetch(PDO::FETCH_ASSOC);

        // Retorna todas as informações do relatório
        return [

            'dias' => $dias,

            'inicio' => $inicio,

            'fim' => $fim,

            'faturamento' =>
                (float) $resumoVendas['faturamento'],

            'unidades_vendidas' =>
                (int) $resumoVendas['unidades_vendidas'],

            'total_pedidos' => $totalPedidos,

            'total_clientes' => $totalClientes,

            'total_produtos' => $totalProdutos,

            'mais_vendidos' => $maisVendidos,

            'status_pedidos' => $statusPedidos,

            'estoque' => $resumoEstoque
        ];
    }
}