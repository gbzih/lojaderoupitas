<?php

require_once __DIR__ . '/../config/db.php';

class Fornecedor
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Lista todos os fornecedores
    // Permite pesquisar por nome, CNPJ, e-mail ou telefone
    public function listarTodos(string $busca = ''): array
    {
        $sql = "
            SELECT
                f.id_fornecedor,
                f.nome,
                f.cnpj,
                f.email,
                f.telefone,
                f.ativo

            FROM fornecedor f
        ";

        $parametros = [];

        if ($busca !== '') {

            $sql .= "
                WHERE f.nome LIKE :nome

                    OR f.cnpj LIKE :cnpj

                    OR f.email LIKE :email

                    OR f.telefone LIKE :telefone
            ";

            $cnpjBusca = preg_replace(
                '/[.\/\-\s]/',
                '',
                $busca
            );

            $parametros = [
                ':nome' => '%' . $busca . '%',
                ':cnpj' => '%' . $cnpjBusca . '%',
                ':email' => '%' . $busca . '%',
                ':telefone' => '%' . $busca . '%'
            ];
        }

        $sql .= "
            ORDER BY f.id_fornecedor ASC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista somente fornecedores ativos
    // Utilizado no registro de entradas
    public function listarAtivos(): array
    {
        $sql = "
            SELECT
                id_fornecedor,
                nome,
                cnpj,
                email,
                telefone,
                ativo

            FROM fornecedor

            WHERE ativo = 1

            ORDER BY nome ASC
        ";

        return $this->conn
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca um fornecedor pelo ID
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                id_fornecedor,
                nome,
                cnpj,
                email,
                telefone,
                ativo

            FROM fornecedor

            WHERE id_fornecedor = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // Verifica se o CNPJ já está cadastrado
    public function cnpjExiste(
        string $cnpj,
        int $idIgnorar = 0
    ): bool {

        $stmt = $this->conn->prepare("
            SELECT 1

            FROM fornecedor

            WHERE cnpj = :cnpj

                AND id_fornecedor <> :id

            LIMIT 1
        ");

        $stmt->execute([
            ':cnpj' => $cnpj,
            ':id' => $idIgnorar
        ]);

        return $stmt->fetchColumn() !== false;
    }

    // Cadastra um novo fornecedor
    public function inserir(
        string $nome,
        string $cnpj,
        ?string $email,
        ?string $telefone
    ): int {

        $stmt = $this->conn->prepare("
            INSERT INTO fornecedor (
                nome,
                cnpj,
                email,
                telefone,
                ativo
            )

            VALUES (
                :nome,
                :cnpj,
                :email,
                :telefone,
                1
            )
        ");

        $stmt->execute([
            ':nome' => $nome,
            ':cnpj' => $cnpj,
            ':email' => $email,
            ':telefone' => $telefone
        ]);

        return (int) $this->conn->lastInsertId();
    }

    // Atualiza os dados de um fornecedor
    public function atualizar(
        int $id,
        string $nome,
        string $cnpj,
        ?string $email,
        ?string $telefone
    ): void {

        $stmt = $this->conn->prepare("
            UPDATE fornecedor

            SET
                nome = :nome,
                cnpj = :cnpj,
                email = :email,
                telefone = :telefone

            WHERE id_fornecedor = :id
        ");

        $stmt->execute([
            ':nome' => $nome,
            ':cnpj' => $cnpj,
            ':email' => $email,
            ':telefone' => $telefone,
            ':id' => $id
        ]);
    }

    // Ativa ou inativa um fornecedor
    public function setAtivo(
        int $id,
        bool $ativo
    ): void {

        $stmt = $this->conn->prepare("
            UPDATE fornecedor

            SET ativo = :ativo

            WHERE id_fornecedor = :id
        ");

        $stmt->execute([
            ':ativo' => $ativo ? 1 : 0,
            ':id' => $id
        ]);
    }

    // Verifica se o fornecedor possui entradas vinculadas
    public function possuiEntradas(int $id): bool
    {
        $stmt = $this->conn->prepare("
            SELECT 1

            FROM entrada

            WHERE id_fornecedor = :id

            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetchColumn() !== false;
    }

    // Exclui um fornecedor sem entradas vinculadas
    public function deletar(int $id): bool
    {
        try {

            $this->conn->beginTransaction();

            // Bloqueia o fornecedor durante a exclusão
            $stmt = $this->conn->prepare("
                SELECT id_fornecedor

                FROM fornecedor

                WHERE id_fornecedor = :id

                FOR UPDATE
            ");

            $stmt->execute([
                ':id' => $id
            ]);

            if ($stmt->fetchColumn() === false) {

                throw new RuntimeException(
                    'Fornecedor não encontrado.'
                );
            }

            // Preserva o histórico de fornecimento
            if ($this->possuiEntradas($id)) {

                throw new RuntimeException(
                    'Este fornecedor possui entradas vinculadas. Utilize a opção Inativar.'
                );
            }

            $stmt = $this->conn->prepare("
                DELETE FROM fornecedor

                WHERE id_fornecedor = :id
            ");

            $stmt->execute([
                ':id' => $id
            ]);

            $excluido = $stmt->rowCount() > 0;

            $this->conn->commit();

            return $excluido;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // Lista o histórico de fornecimento
    public function listarHistorico(int $id): array
    {
        $stmt = $this->conn->prepare("
            SELECT
                e.id_entrada,
                e.id_produto,
                e.id_fornecedor,
                e.quantidade,
                e.data_entrada,
                p.nome AS produto_nome,
                c.nome AS categoria_nome

            FROM entrada e

            INNER JOIN produto p
                ON p.id_produto = e.id_produto

            INNER JOIN categoria c
                ON c.id_categoria = p.id_categoria

            WHERE e.id_fornecedor = :id

            ORDER BY
                e.data_entrada DESC,
                e.id_entrada DESC
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Total de fornecedores cadastrados
    public function totalFornecedores(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM fornecedor
        ";

        return (int) $this->conn
            ->query($sql)
            ->fetchColumn();
    }

    // Total de fornecedores ativos
    public function totalAtivos(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM fornecedor

            WHERE ativo = 1
        ";

        return (int) $this->conn
            ->query($sql)
            ->fetchColumn();
    }

    // Total de fornecedores inativos
    public function totalInativos(): int
    {
        $sql = "
            SELECT COUNT(*)

            FROM fornecedor

            WHERE ativo = 0
        ";

        return (int) $this->conn
            ->query($sql)
            ->fetchColumn();
    }
}