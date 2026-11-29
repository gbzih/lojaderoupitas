<?php

require_once __DIR__ . '/../models/Estoque.php';
require_once __DIR__ . '/AuthController.php';

class EstoqueController
{
    // Exibe a página administrativa de estoque
    public function index(): void
    {
        $this->onlyAdmin();

        $estoqueModel = new Estoque();

        $estoques = $estoqueModel->listarComProdutos();

        $editar = null;

        $id = $this->validarInteiro(
            $_GET['id'] ?? null,
            1
        );

        if ($id !== false) {

            $editar = $estoqueModel->buscarPorId($id);
        }

        // Recupera as mensagens da sessão
        $erro = $_SESSION['estoque_erro'] ?? null;

        $sucesso = $_SESSION['estoque_sucesso'] ?? null;

        unset(
            $_SESSION['estoque_erro'],
            $_SESSION['estoque_sucesso']
        );

        // Gera o token de segurança dos formulários
        if (empty($_SESSION['estoque_csrf'])) {

            $_SESSION['estoque_csrf'] =
                bin2hex(random_bytes(32));
        }

        $csrf = $_SESSION['estoque_csrf'];

        require_once __DIR__ . '/../views/estoques.php';
    }

    // Realiza uma correção manual da quantidade
    // e do estoque mínimo
    public function salvar(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        $this->validarCsrf();

        $idProduto = $this->validarInteiro(
            $_POST['id_produto'] ?? null,
            1
        );

        $quantidade = $this->validarInteiro(
            $_POST['quantidade'] ?? null
        );

        $minimo = $this->validarInteiro(
            $_POST['minimo'] ?? null
        );

        // Valida o produto
        if ($idProduto === false) {

            $this->erro(
                'Produto inválido.'
            );
        }

        // Valida a quantidade e o estoque mínimo
        if (
            $quantidade === false ||
            $minimo === false
        ) {

            $this->erro(
                'Informe valores válidos para a quantidade e o estoque mínimo.',
                $idProduto
            );
        }

        $estoqueModel = new Estoque();

        try {

            if (!$estoqueModel->buscarPorId($idProduto)) {

                $this->erro(
                    'Produto não encontrado.'
                );
            }

            // Correção manual de estoque
            // Não representa recebimento de mercadorias
            $estoqueModel->atualizar(
                $idProduto,
                $quantidade,
                $minimo
            );

        } catch (PDOException $e) {

            error_log(
                'Erro ao atualizar estoque: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível atualizar o estoque.',
                $idProduto
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage(),
                $idProduto
            );
        }

        $_SESSION['estoque_sucesso'] =
            'Estoque atualizado com sucesso!';

        $this->redirecionar();
    }

    // Realiza uma saída manual ou direciona
    // o recebimento para a página de entradas
    public function movimentar(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        $this->validarCsrf();

        $idProduto = $this->validarInteiro(
            $_POST['id_produto'] ?? null,
            1
        );

        $tipo = $_POST['tipo'] ?? '';

        // Valida o produto
        if ($idProduto === false) {

            $this->erro(
                'Produto inválido.'
            );
        }

        // Valida o tipo da movimentação
        if (
            !is_string($tipo) ||
            !in_array($tipo, ['entrada', 'saida'], true)
        ) {

            $this->erro(
                'Tipo de movimentação inválido.',
                $idProduto
            );
        }

        // As entradas de mercadorias devem ser
        // registradas com um fornecedor
        if ($tipo === 'entrada') {

            $this->redirecionarEntrada(
                $idProduto
            );
        }

        // Valida a quantidade da saída
        $quantidade = $this->validarInteiro(
            $_POST['quantidade'] ?? null,
            1
        );

        if ($quantidade === false) {

            $this->erro(
                'Informe uma quantidade válida para a saída.',
                $idProduto
            );
        }

        $estoqueModel = new Estoque();

        try {

            // Registra somente a saída manual
            $estoqueModel->movimentar(
                $idProduto,
                'saida',
                $quantidade
            );

        } catch (PDOException $e) {

            error_log(
                'Erro na movimentação de estoque: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível realizar a movimentação.',
                $idProduto
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage(),
                $idProduto
            );
        }

        $_SESSION['estoque_sucesso'] =
            'Saída realizada com sucesso!';

        $this->redirecionar();
    }

    // Valida números inteiros
    private function validarInteiro(
        $valor,
        int $minimo = 0
    ) {

        return filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => $minimo,
                    'max_range' => 2147483647
                ]
            ]
        );
    }

    // Restringe o acesso aos administradores
    private function onlyAdmin(): void
    {
        $auth = new AuthController();

        $auth->onlyAdmin();
    }

    // Permite somente requisições POST
    private function exigirPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);

            exit('Método não permitido.');
        }
    }

    // Valida o token de segurança
    private function validarCsrf(): void
    {
        $token = $_POST['csrf'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['estoque_csrf']) ||
            !hash_equals($_SESSION['estoque_csrf'], $token)
        ) {

            http_response_code(403);

            exit('Requisição inválida.');
        }
    }

    // Armazena mensagens de erro
    private function erro(
        string $mensagem,
        int $idProduto = 0
    ): void {

        $_SESSION['estoque_erro'] = $mensagem;

        $this->redirecionar($idProduto);
    }

    // Redireciona para a página de estoque
    private function redirecionar(
        int $idProduto = 0
    ): void {

        $url = 'index.php?controller=estoque&action=index';

        if ($idProduto > 0) {

            $url .= '&id=' . $idProduto;
        }

        header('Location: ' . $url);

        exit;
    }

    // Redireciona para o recebimento de mercadorias
    // mantendo o produto selecionado
    private function redirecionarEntrada(
        int $idProduto
    ): void {

        $url = 'index.php?controller=entrada&action=index';

        $url .= '&id_produto=' . $idProduto;

        header('Location: ' . $url);

        exit;
    }
}