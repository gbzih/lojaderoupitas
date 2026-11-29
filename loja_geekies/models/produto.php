<?php

require_once __DIR__ . '/../config/db.php';

class Produto
{
    private PDO $conn;

    // Define qual preço deverá ser utilizado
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

    // Lista produtos com categoria, estoque e promoção
    public function listarComCategoria(
        bool $somenteAtivos = false
    ): array {

        $sql = "
            SELECT
                p.id_produto,
                p.id_categoria,
                p.nome,
                p.descricao,
                p.preco,
                p.preco_promocional,
                p.em_oferta,
                p.ativo,

                " . self::PRECO_FINAL_SQL . " AS preco_final,

                c.nome AS categoria_nome,
                COALESCE(e.quantidade, 0) AS estoque,
                COALESCE(e.minimo, 5) AS minimo

            FROM produto p

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            LEFT JOIN estoque e
                ON e.id_produto = p.id_produto
        ";

        if ($somenteAtivos) {

            $sql .= "
                WHERE p.ativo = 1
            ";
        }

        // Organiza os produtos por ID em ordem crescente
        $sql .= "
            ORDER BY p.id_produto ASC
        ";

        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca um produto pelo ID
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                p.id_produto,
                p.id_categoria,
                p.nome,
                p.descricao,
                p.preco,
                p.preco_promocional,
                p.em_oferta,
                p.ativo,

                " . self::PRECO_FINAL_SQL . " AS preco_final,

                c.nome AS categoria_nome,
                COALESCE(e.quantidade, 0) AS estoque,
                COALESCE(e.minimo, 5) AS minimo

            FROM produto p

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            LEFT JOIN estoque e
                ON e.id_produto = p.id_produto

            WHERE p.id_produto = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // Lista somente produtos ativos em promoção
    public function listarEmOferta(): array
    {
        $sql = "
            SELECT
                p.id_produto,
                p.id_categoria,
                p.nome,
                p.descricao,
                p.preco,
                p.preco_promocional,
                p.em_oferta,
                p.ativo,

                " . self::PRECO_FINAL_SQL . " AS preco_final,

                c.nome AS categoria_nome,
                COALESCE(e.quantidade, 0) AS estoque,
                COALESCE(e.minimo, 5) AS minimo

            FROM produto p

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            LEFT JOIN estoque e
                ON e.id_produto = p.id_produto

            WHERE p.ativo = 1

                AND p.em_oferta = 1

                AND p.preco_promocional IS NOT NULL

                AND p.preco_promocional > 0

                AND p.preco_promocional < p.preco

            ORDER BY p.id_produto ASC
        ";

        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Verifica se a categoria existe
    public function categoriaExiste(int $id): bool
    {
        $stmt = $this->conn->prepare("
            SELECT id_categoria

            FROM categoria

            WHERE id_categoria = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetchColumn() !== false;
    }

    // Cadastra produto, promoção e estoque inicial
    public function inserir(
        int $categoriaId,
        string $nome,
        ?string $descricao,
        float $preco,
        int $estoque = 0,
        int $minimo = 5,
        ?float $precoPromocional = null,
        bool $emOferta = false
    ): int {

        // Valida os preços antes do cadastro
        $this->validarPromocao(
            $preco,
            $precoPromocional,
            $emOferta
        );

        try {

            $this->conn->beginTransaction();

            // Insere o produto
            $stmt = $this->conn->prepare("
                INSERT INTO produto (
                    id_categoria,
                    nome,
                    descricao,
                    preco,
                    preco_promocional,
                    em_oferta,
                    ativo
                )

                VALUES (
                    :id_categoria,
                    :nome,
                    :descricao,
                    :preco,
                    :preco_promocional,
                    :em_oferta,
                    1
                )
            ");

            $stmt->execute([
                ':id_categoria' => $categoriaId,
                ':nome' => $nome,
                ':descricao' => $descricao,
                ':preco' => $preco,
                ':preco_promocional' => $precoPromocional,
                ':em_oferta' => $emOferta ? 1 : 0
            ]);

            // Recupera o ID do produto cadastrado
            $produtoId = (int) $this->conn->lastInsertId();

            // Cria o estoque do produto
            $stmtEstoque = $this->conn->prepare("
                INSERT INTO estoque (
                    id_produto,
                    quantidade,
                    minimo
                )

                VALUES (
                    :id_produto,
                    :quantidade,
                    :minimo
                )
            ");

            $stmtEstoque->execute([
                ':id_produto' => $produtoId,
                ':quantidade' => $estoque,
                ':minimo' => $minimo
            ]);

            $this->conn->commit();

            return $produtoId;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // Atualiza os dados cadastrais e a promoção do produto
    public function atualizar(
        int $id,
        int $categoriaId,
        string $nome,
        ?string $descricao,
        float $preco,
        ?float $precoPromocional = null,
        ?bool $emOferta = null
    ): void {

        // Preserva a promoção caso o método seja chamado
        // sem os novos parâmetros
        if ($emOferta === null) {

            $produtoAtual = $this->buscarPorId($id);

            if (!$produtoAtual) {

                throw new RuntimeException(
                    'Produto não encontrado.'
                );
            }

            $emOferta =
                (int) $produtoAtual['em_oferta'] === 1;

            $precoPromocional =
                $produtoAtual['preco_promocional'] !== null
                    ? (float) $produtoAtual['preco_promocional']
                    : null;
        }

        // Valida os preços antes da atualização
        $this->validarPromocao(
            $preco,
            $precoPromocional,
            $emOferta
        );

        $stmt = $this->conn->prepare("
            UPDATE produto

            SET
                id_categoria = :id_categoria,
                nome = :nome,
                descricao = :descricao,
                preco = :preco,
                preco_promocional = :preco_promocional,
                em_oferta = :em_oferta

            WHERE id_produto = :id
        ");

        $stmt->execute([
            ':id' => $id,
            ':id_categoria' => $categoriaId,
            ':nome' => $nome,
            ':descricao' => $descricao,
            ':preco' => $preco,
            ':preco_promocional' => $precoPromocional,
            ':em_oferta' => $emOferta ? 1 : 0
        ]);
    }

    // Ativa ou inativa um produto
    public function setAtivo(
        int $id,
        bool $ativo
    ): void {

        $stmt = $this->conn->prepare("
            UPDATE produto

            SET ativo = :ativo

            WHERE id_produto = :id
        ");

        $stmt->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':ativo',
            $ativo ? 1 : 0,
            PDO::PARAM_INT
        );

        $stmt->execute();
    }

    // Exclui o produto e seu estoque
    public function deletar(int $id): bool
    {
        try {

            $this->conn->beginTransaction();

            // Exclui o registro de estoque
            $stmtEstoque = $this->conn->prepare("
                DELETE FROM estoque

                WHERE id_produto = :id
            ");

            $stmtEstoque->execute([
                ':id' => $id
            ]);

            // Exclui o produto
            $stmtProduto = $this->conn->prepare("
                DELETE FROM produto

                WHERE id_produto = :id
            ");

            $stmtProduto->execute([
                ':id' => $id
            ]);

            // Verifica se o produto foi realmente excluído
            if ($stmtProduto->rowCount() === 0) {

                $this->conn->rollBack();

                return false;
            }

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // Valida o preço original e o preço promocional
    private function validarPromocao(
        float $preco,
        ?float $precoPromocional,
        bool $emOferta
    ): void {

        // Valida o preço original
        if (
            !is_finite($preco) ||
            $preco < 0 ||
            $preco > 99999999.99
        ) {

            throw new RuntimeException(
                'Preço original inválido.'
            );
        }

        // Uma promoção ativa exige um preço promocional
        if ($emOferta && $precoPromocional === null) {

            throw new RuntimeException(
                'Informe o preço promocional para ativar a oferta.'
            );
        }

        // Valida o preço promocional quando informado
        if ($precoPromocional !== null) {

            if (
                !is_finite($precoPromocional) ||
                $precoPromocional <= 0 ||
                $precoPromocional > 99999999.99
            ) {

                throw new RuntimeException(
                    'Preço promocional inválido.'
                );
            }

            if (
                round($precoPromocional, 2) >=
                round($preco, 2)
            ) {

                throw new RuntimeException(
                    'O preço promocional deve ser menor que o preço original.'
                );
            }
        }
    }
}