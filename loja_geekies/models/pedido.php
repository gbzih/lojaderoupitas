<?php

require_once __DIR__ . '/../config/db.php';

class Pedido
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // ==================================================
    // LISTAGEM ADMINISTRATIVA
    // ==================================================

    public function listarTodos(
        string $status = ''
    ): array {

        $sql = "
            SELECT
                p.id_pedido,
                p.id_cliente,
                p.data_pedido,
                p.status,
                p.valor_total,
                u.nome AS cliente_nome,
                u.email AS cliente_email,
                pg.forma_pagamento,
                pg.status_pagamento

            FROM pedido p

            INNER JOIN cliente c
                ON c.id_cliente = p.id_cliente

            INNER JOIN usuario u
                ON u.id_usuario = c.id_usuario

            LEFT JOIN pagamento pg
                ON pg.id_pagamento = (
                    SELECT pg2.id_pagamento

                    FROM pagamento pg2

                    WHERE pg2.id_pedido = p.id_pedido

                    ORDER BY
                        CASE
                            WHEN pg2.status_pagamento = 'aprovado'
                                THEN 1
                            WHEN pg2.status_pagamento = 'pendente'
                                THEN 2
                            ELSE 3
                        END,
                        pg2.id_pagamento DESC

                    LIMIT 1
                )
        ";

        $parametros = [];

        if ($status !== '') {

            $sql .= " WHERE p.status = :status ";

            $parametros[':status'] = $status;
        }

        $sql .= "
            ORDER BY
                p.data_pedido DESC,
                p.id_pedido DESC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca um pedido específico

    public function buscarPorId(int $idPedido): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                p.id_pedido,
                p.id_cliente,
                p.data_pedido,
                p.status,
                p.valor_total,
                u.nome AS cliente_nome,
                u.email AS cliente_email,
                c.telefone

            FROM pedido p

            INNER JOIN cliente c
                ON c.id_cliente = p.id_cliente

            INNER JOIN usuario u
                ON u.id_usuario = c.id_usuario

            WHERE p.id_pedido = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $idPedido
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // Lista os produtos do pedido

    public function listarItens(int $idPedido): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                i.id_item_pedido,
                i.id_pedido,
                i.id_produto,
                i.quantidade,
                i.preco_unitario,
                p.nome AS produto_nome,

                (i.quantidade * i.preco_unitario)
                    AS subtotal

            FROM item_pedido i

            INNER JOIN produto p
                ON p.id_produto = i.id_produto

            WHERE i.id_pedido = :id

            ORDER BY i.id_item_pedido ASC
        ");

        $stmt->execute([
            ':id' => $idPedido
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista os pagamentos do pedido

    public function listarPagamentos(int $idPedido): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                id_pagamento,
                id_pedido,
                forma_pagamento,
                valor,
                status_pagamento,
                data_pagamento

            FROM pagamento

            WHERE id_pedido = :id

            ORDER BY id_pagamento DESC
        ");

        $stmt->execute([
            ':id' => $idPedido
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==================================================
    // PEDIDOS DO CLIENTE
    // ==================================================

    public function listarPorCliente(int $idCliente): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                id_pedido,
                id_cliente,
                data_pedido,
                status,
                valor_total

            FROM pedido

            WHERE id_cliente = :id_cliente

            ORDER BY
                data_pedido DESC,
                id_pedido DESC
        ");

        $stmt->execute([
            ':id_cliente' => $idCliente
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca um pedido pertencente ao cliente

    public function buscarPorCliente(
        int $idPedido,
        int $idCliente
    ): ?array {

        $stmt = $this->conn->prepare("
            SELECT
                id_pedido,
                id_cliente,
                data_pedido,
                status,
                valor_total

            FROM pedido

            WHERE id_pedido = :id_pedido

                AND id_cliente = :id_cliente

            LIMIT 1
        ");

        $stmt->execute([
            ':id_pedido' => $idPedido,
            ':id_cliente' => $idCliente
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // ==================================================
    // ENDEREÇO DE ENTREGA
    // ==================================================

    public function buscarEndereco(int $idPedido): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                id_endereco,
                id_pedido,
                endereco,
                cidade,
                cep

            FROM endereco_entrega

            WHERE id_pedido = :id_pedido

            LIMIT 1
        ");

        $stmt->execute([
            ':id_pedido' => $idPedido
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // ==================================================
    // FINALIZAÇÃO DA COMPRA
    // ==================================================

    public function criarPedido(
        int $idCliente,
        string $endereco,
        string $cidade,
        string $cep,
        string $formaPagamento,
        ?int $idProduto = null,
        int $quantidade = 1,
        ?array $itensEsperados = null
    ): int {

        $endereco = trim($endereco);
        $cidade = trim($cidade);
        $cep = trim($cep);
        $formaPagamento = strtolower(
            trim($formaPagamento)
        );

        // Validação dos dados de entrega

        if (
            $endereco === '' ||
            mb_strlen($endereco) > 255
        ) {

            throw new RuntimeException(
                'Informe um endereço válido.'
            );
        }

        if (
            $cidade === '' ||
            mb_strlen($cidade) > 100
        ) {

            throw new RuntimeException(
                'Informe uma cidade válida.'
            );
        }

        if (!preg_match('/^\d{5}-?\d{3}$/D', $cep)) {

            throw new RuntimeException(
                'Informe um CEP válido.'
            );
        }

        $cep = str_replace('-', '', $cep);

        $cep = substr($cep, 0, 5)
            . '-'
            . substr($cep, 5);

        // Validação do pagamento

        $formasPermitidas = [
            'pix',
            'cartao',
            'boleto'
        ];

        if (
            !in_array(
                $formaPagamento,
                $formasPermitidas,
                true
            )
        ) {

            throw new RuntimeException(
                'Selecione uma forma de pagamento válida.'
            );
        }

        if (
            $idCliente <= 0 ||
            ($idProduto !== null && $idProduto <= 0) ||
            $quantidade <= 0
        ) {

            throw new RuntimeException(
                'Dados da compra inválidos.'
            );
        }

        try {

            $this->conn->beginTransaction();

            // Bloqueia o cliente durante a operação

            $stmt = $this->conn->prepare("
                SELECT id_cliente

                FROM cliente

                WHERE id_cliente = :id_cliente

                FOR UPDATE
            ");

            $stmt->execute([
                ':id_cliente' => $idCliente
            ]);

            if (!$stmt->fetchColumn()) {

                throw new RuntimeException(
                    'Cliente não encontrado.'
                );
            }

            $itens = [];
            $idCarrinho = null;

            // ==========================================
            // COMPRA DIRETA
            // ==========================================

            if ($idProduto !== null) {

                $itens[] = [
                    'id_produto' => $idProduto,
                    'quantidade' => $quantidade
                ];

            } else {

                // ======================================
                // COMPRA PELO CARRINHO
                // ======================================

                $stmt = $this->conn->prepare("
                    SELECT id_carrinho

                    FROM carrinho

                    WHERE id_cliente = :id_cliente

                    ORDER BY id_carrinho ASC

                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id_cliente' => $idCliente
                ]);

                $carrinhos = $stmt->fetchAll(
                    PDO::FETCH_ASSOC
                );

                if (count($carrinhos) > 1) {

                    throw new RuntimeException(
                        'Foram encontrados carrinhos duplicados.'
                    );
                }

                if (empty($carrinhos)) {

                    throw new RuntimeException(
                        'Seu carrinho está vazio.'
                    );
                }

                $idCarrinho = (int)
                    $carrinhos[0]['id_carrinho'];

                $stmt = $this->conn->prepare("
                    SELECT
                        id_produto,
                        quantidade

                    FROM item_carrinho

                    WHERE id_carrinho = :id_carrinho

                    ORDER BY id_produto ASC

                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id_carrinho' => $idCarrinho
                ]);

                $itens = $stmt->fetchAll(
                    PDO::FETCH_ASSOC
                );
            }

            if (empty($itens)) {

                throw new RuntimeException(
                    'Não existem produtos para finalizar a compra.'
                );
            }

            // Agrupa as quantidades por produto

            $quantidades = [];

            foreach ($itens as $item) {

                $produtoId = (int) $item['id_produto'];
                $qtd = (int) $item['quantidade'];

                if ($produtoId <= 0 || $qtd <= 0) {

                    throw new RuntimeException(
                        'O pedido possui itens inválidos.'
                    );
                }

                $quantidades[$produtoId] =
                    ($quantidades[$produtoId] ?? 0)
                    + $qtd;

                if ($quantidades[$produtoId] > 2147483647) {

                    throw new RuntimeException(
                        'Quantidade de produtos inválida.'
                    );
                }
            }

            ksort($quantidades);

            $itensPedido = [];
            $valorTotalCentavos = 0;

            // ==========================================
            // VALIDAÇÃO DOS PRODUTOS E ESTOQUE
            // ==========================================

            foreach ($quantidades as $produtoId => $qtd) {

                $stmt = $this->conn->prepare("
                    SELECT
                        id_produto,
                        nome,
                        ativo,

                        CASE
                            WHEN em_oferta = 1
                                AND preco_promocional IS NOT NULL
                                AND preco_promocional > 0
                                AND preco_promocional < preco

                            THEN preco_promocional

                            ELSE preco

                        END AS preco_final

                    FROM produto

                    WHERE id_produto = :id_produto

                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id_produto' => $produtoId
                ]);

                $produto = $stmt->fetch(
                    PDO::FETCH_ASSOC
                );

                if (
                    !$produto ||
                    (int) $produto['ativo'] !== 1
                ) {

                    throw new RuntimeException(
                        'Um dos produtos não está mais disponível.'
                    );
                }

                $stmt = $this->conn->prepare("
                    SELECT quantidade

                    FROM estoque

                    WHERE id_produto = :id_produto

                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id_produto' => $produtoId
                ]);

                $estoques = $stmt->fetchAll(
                    PDO::FETCH_ASSOC
                );

                if (count($estoques) !== 1) {

                    throw new RuntimeException(
                        'Estoque indisponível para: '
                        . $produto['nome']
                    );
                }

                $estoqueDisponivel = (int)
                    $estoques[0]['quantidade'];

                if ($estoqueDisponivel < $qtd) {

                    throw new RuntimeException(
                        'Estoque insuficiente para: '
                        . $produto['nome']
                    );
                }

                // Valores monetários em centavos

                $precoCentavos = $this->valorEmCentavos(
                    (string) $produto['preco_final']
                );

                // Limite do DECIMAL(10,2)

                $limite = 9999999999;

                if (
                    $precoCentavos > 0 &&
                    $qtd > intdiv(
                        $limite - $valorTotalCentavos,
                        $precoCentavos
                    )
                ) {

                    throw new RuntimeException(
                        'O valor do pedido excede o limite permitido.'
                    );
                }

                $subtotalCentavos = $precoCentavos * $qtd;

                $valorTotalCentavos += $subtotalCentavos;

                $itensPedido[] = [
                    'id_produto' => $produtoId,
                    'quantidade' => $qtd,
                    'preco_unitario' =>
                        $this->formatarCentavos($precoCentavos)
                ];
            }

            // Confere os itens apresentados no checkout

            if ($itensEsperados !== null) {

                $esperados = $this->normalizarItens(
                    $itensEsperados
                );

                $atuais = $this->normalizarItens(
                    $itensPedido
                );

                if ($esperados !== $atuais) {

                    throw new RuntimeException(
                        'Os itens ou preços foram alterados. '
                        . 'Confira novamente seu pedido.'
                    );
                }
            }

            $valorTotal = $this->formatarCentavos(
                $valorTotalCentavos
            );

            // ==========================================
            // REGISTRA O PEDIDO
            // ==========================================

            $stmt = $this->conn->prepare("
                INSERT INTO pedido (
                    id_cliente,
                    data_pedido,
                    status,
                    valor_total
                )

                VALUES (
                    :id_cliente,
                    CURDATE(),
                    'pendente',
                    :valor_total
                )
            ");

            $stmt->execute([
                ':id_cliente' => $idCliente,
                ':valor_total' => $valorTotal
            ]);

            $idPedido = (int)
                $this->conn->lastInsertId();

            // ==========================================
            // REGISTRA OS ITENS DO PEDIDO
            // ==========================================

            $stmtItem = $this->conn->prepare("
                INSERT INTO item_pedido (
                    id_pedido,
                    id_produto,
                    quantidade,
                    preco_unitario
                )

                VALUES (
                    :id_pedido,
                    :id_produto,
                    :quantidade,
                    :preco_unitario
                )
            ");

            foreach ($itensPedido as $item) {

                $stmtItem->execute([
                    ':id_pedido' => $idPedido,
                    ':id_produto' => $item['id_produto'],
                    ':quantidade' => $item['quantidade'],
                    ':preco_unitario' =>
                        $item['preco_unitario']
                ]);
            }

            // ==========================================
            // REGISTRA O ENDEREÇO
            // ==========================================

            $stmt = $this->conn->prepare("
                INSERT INTO endereco_entrega (
                    id_pedido,
                    endereco,
                    cidade,
                    cep
                )

                VALUES (
                    :id_pedido,
                    :endereco,
                    :cidade,
                    :cep
                )
            ");

            $stmt->execute([
                ':id_pedido' => $idPedido,
                ':endereco' => $endereco,
                ':cidade' => $cidade,
                ':cep' => $cep
            ]);

            // ==========================================
            // REGISTRA O PAGAMENTO PENDENTE
            // ==========================================

            $stmt = $this->conn->prepare("
                INSERT INTO pagamento (
                    id_pedido,
                    forma_pagamento,
                    valor,
                    status_pagamento,
                    data_pagamento
                )

                VALUES (
                    :id_pedido,
                    :forma_pagamento,
                    :valor,
                    'pendente',
                    NULL
                )
            ");

            $stmt->execute([
                ':id_pedido' => $idPedido,
                ':forma_pagamento' => $formaPagamento,
                ':valor' => $valorTotal
            ]);

            // ==========================================
            // LIMPA O CARRINHO
            // ==========================================

            // Somente quando a compra veio do carrinho.
            // A compra direta não altera seus itens.

            if ($idCarrinho !== null) {

                $stmt = $this->conn->prepare("
                    DELETE FROM item_carrinho

                    WHERE id_carrinho = :id_carrinho
                ");

                $stmt->execute([
                    ':id_carrinho' => $idCarrinho
                ]);
            }

            // Confirma todas as operações

            $this->conn->commit();

            return $idPedido;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // ==================================================
    // INDICADORES ADMINISTRATIVOS
    // ==================================================

    public function totalPedidos(): int
    {
        return (int) $this->conn
            ->query("SELECT COUNT(*) FROM pedido")
            ->fetchColumn();
    }

    public function totalPorStatus(string $status): int
    {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*)

            FROM pedido

            WHERE status = :status
        ");

        $stmt->execute([
            ':status' => $status
        ]);

        return (int) $stmt->fetchColumn();
    }

    // ==================================================
    // ATUALIZAÇÃO DE STATUS
    // ==================================================

    public function atualizarStatus(
        int $idPedido,
        string $novoStatus
    ): void {

        $transicoes = [
            'pendente' => ['cancelado'],
            'pago' => ['enviado'],
            'enviado' => ['entregue'],
            'entregue' => [],
            'cancelado' => []
        ];

        try {

            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare("
                SELECT
                    id_pedido,
                    status

                FROM pedido

                WHERE id_pedido = :id

                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $idPedido
            ]);

            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {

                throw new RuntimeException(
                    'Pedido não encontrado.'
                );
            }

            $statusAtual = $pedido['status'];

            if (
                !isset($transicoes[$statusAtual]) ||
                !in_array(
                    $novoStatus,
                    $transicoes[$statusAtual],
                    true
                )
            ) {

                throw new RuntimeException(
                    'Alteração de status não permitida.'
                );
            }

            // Tratamento do cancelamento

            if ($novoStatus === 'cancelado') {

                $stmt = $this->conn->prepare("
                    SELECT
                        id_pagamento,
                        status_pagamento

                    FROM pagamento

                    WHERE id_pedido = :id

                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id' => $idPedido
                ]);

                $pagamentos = $stmt->fetchAll(
                    PDO::FETCH_ASSOC
                );

                foreach ($pagamentos as $pagamento) {

                    if (
                        !in_array(
                            $pagamento['status_pagamento'],
                            [
                                'pendente',
                                'cancelado',
                                'recusado'
                            ],
                            true
                        )
                    ) {

                        throw new RuntimeException(
                            'O pedido possui um pagamento que impede o cancelamento.'
                        );
                    }
                }

                // Cancela pagamentos pendentes

                $stmt = $this->conn->prepare("
                    UPDATE pagamento

                    SET status_pagamento = 'cancelado'

                    WHERE id_pedido = :id

                        AND status_pagamento = 'pendente'
                ");

                $stmt->execute([
                    ':id' => $idPedido
                ]);
            }

            // Atualiza o pedido

            $stmt = $this->conn->prepare("
                UPDATE pedido

                SET status = :status

                WHERE id_pedido = :id
            ");

            $stmt->execute([
                ':status' => $novoStatus,
                ':id' => $idPedido
            ]);

            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }
    // ==================================================
    // CANCELAMENTO DE PEDIDO PELO CLIENTE
    // ==================================================

    public function cancelarPorCliente(
        int $idPedido,
        int $idCliente
    ): void {

        try {

            $this->conn->beginTransaction();

            // Verifica se o pedido pertence ao cliente
            $stmt = $this->conn->prepare("
                SELECT id_pedido, id_cliente, status
                FROM pedido
                WHERE id_pedido = :id
                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $idPedido
            ]);

            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$pedido ||
                (int) $pedido['id_cliente'] !== $idCliente
            ) {
                throw new RuntimeException(
                    'Pedido não encontrado.'
                );
            }

            // Somente pedidos pagos podem ser cancelados
            if ($pedido['status'] !== 'pago') {

                throw new RuntimeException(
                    'Este pedido não permite cancelamento.'
                );
            }

            // Verifica os pagamentos do pedido
            $stmt = $this->conn->prepare("
                SELECT id_pagamento, status_pagamento
                FROM pagamento
                WHERE id_pedido = :id
                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $idPedido
            ]);

            $pagamentos = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $aprovados = 0;

            foreach ($pagamentos as $pagamento) {

                if (
                    $pagamento['status_pagamento']
                    === 'aprovado'
                ) {
                    $aprovados++;
                }
            }

            if ($aprovados !== 1) {

                throw new RuntimeException(
                    'Pagamento aprovado indisponível ou inconsistente.'
                );
            }

            // Busca os produtos comprados
            $stmt = $this->conn->prepare("
                SELECT id_produto, quantidade
                FROM item_pedido
                WHERE id_pedido = :id
                ORDER BY id_produto ASC
                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $idPedido
            ]);

            $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($itens)) {

                throw new RuntimeException(
                    'O pedido não possui produtos.'
                );
            }

            // Agrupa as quantidades por produto
            $quantidades = [];

            foreach ($itens as $item) {

                $idProduto = (int) $item['id_produto'];

                $quantidade = (int) $item['quantidade'];

                if ($idProduto <= 0 || $quantidade <= 0) {

                    throw new RuntimeException(
                        'O pedido possui itens inválidos.'
                    );
                }

                $quantidades[$idProduto] =
                    ($quantidades[$idProduto] ?? 0)
                    + $quantidade;
            }

            ksort($quantidades);

            // Devolve os produtos ao estoque
            foreach (
                $quantidades as $idProduto => $quantidade
            ) {

                $stmt = $this->conn->prepare("
                    SELECT id_produto
                    FROM produto
                    WHERE id_produto = :id
                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id' => $idProduto
                ]);

                if (!$stmt->fetchColumn()) {

                    throw new RuntimeException(
                        'Produto não encontrado.'
                    );
                }

                $stmt = $this->conn->prepare("
                    SELECT id_estoque
                    FROM estoque
                    WHERE id_produto = :id
                    FOR UPDATE
                ");

                $stmt->execute([
                    ':id' => $idProduto
                ]);

                $estoques = $stmt->fetchAll(
                    PDO::FETCH_ASSOC
                );

                if (count($estoques) !== 1) {

                    throw new RuntimeException(
                        'Registro de estoque inconsistente.'
                    );
                }

                $stmt = $this->conn->prepare("
                    UPDATE estoque
                    SET quantidade = quantidade + :quantidade
                    WHERE id_estoque = :id
                ");

                $stmt->execute([
                    ':quantidade' => $quantidade,
                    ':id' => $estoques[0]['id_estoque']
                ]);

                if ($stmt->rowCount() !== 1) {

                    throw new RuntimeException(
                        'Não foi possível devolver o produto ao estoque.'
                    );
                }
            }

            // Realiza o estorno simulado
            $stmt = $this->conn->prepare("
                UPDATE pagamento
                SET status_pagamento = 'cancelado'
                WHERE id_pedido = :id
                AND status_pagamento IN (
                    'aprovado',
                    'pendente'
                )
            ");

            $stmt->execute([
                ':id' => $idPedido
            ]);

            // Cancela o pedido
            $stmt = $this->conn->prepare("
                UPDATE pedido
                SET status = 'cancelado'
                WHERE id_pedido = :id
                AND id_cliente = :cliente
                AND status = 'pago'
            ");

            $stmt->execute([
                ':id' => $idPedido,
                ':cliente' => $idCliente
            ]);

            if ($stmt->rowCount() !== 1) {

                throw new RuntimeException(
                    'Não foi possível cancelar o pedido.'
                );
            }

            // Confirma todas as alterações
            $this->conn->commit();

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }
    // ==================================================
    // MÉTODOS AUXILIARES
    // ==================================================

    private function valorEmCentavos(string $valor): int
    {
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $valor)) {

            throw new RuntimeException(
                'Valor monetário inválido.'
            );
        }

        $partes = explode('.', $valor, 2);

        $reais = (int) $partes[0];

        $centavos = (int) str_pad(
            $partes[1] ?? '0',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return ($reais * 100) + $centavos;
    }

    private function formatarCentavos(int $valor): string
    {
        return intdiv($valor, 100)
            . '.'
            . str_pad(
                (string) ($valor % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    private function normalizarItens(array $itens): array
    {
        $resultado = [];

        foreach ($itens as $item) {

            $id = (int) $item['id_produto'];

            if (isset($resultado[$id])) {

                throw new RuntimeException(
                    'Existem produtos duplicados na confirmação.'
                );
            }

            $resultado[$id] = [
                'quantidade' => (int) $item['quantidade'],

                'preco_unitario' => $this->valorEmCentavos(
                    (string) $item['preco_unitario']
                )
            ];
        }

        ksort($resultado);

        return $resultado;
    }
}