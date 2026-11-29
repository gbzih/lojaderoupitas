<?php

require_once __DIR__ . '/../models/Entrada.php';
require_once __DIR__ . '/AuthController.php';

class EntradaController
{
    // Exibe a página de entradas
    public function index(): void
    {
        $this->onlyAdmin();

        $entradaModel = new Entrada();

        $entradas = $entradaModel->listarTodas();

        $produtos = $entradaModel->listarProdutos();

        $fornecedores = $entradaModel->listarFornecedores();

        $totalEntradas = $entradaModel->totalEntradas();

        $totalUnidades = $entradaModel->totalUnidades();

        // Permite receber um produto selecionado
        // diretamente da página de estoque
        $produtoSelecionado = $this->validarInteiro(
            $_GET['id_produto'] ?? null
        );

        if ($produtoSelecionado === false) {

            $produtoSelecionado = 0;
        }

        // Recupera as mensagens da sessão
        $erro = $_SESSION['entrada_erro'] ?? null;

        $sucesso = $_SESSION['entrada_sucesso'] ?? null;

        unset(
            $_SESSION['entrada_erro'],
            $_SESSION['entrada_sucesso']
        );

        // Gera o token de segurança do formulário
        if (empty($_SESSION['entrada_csrf'])) {

            $_SESSION['entrada_csrf'] =
                bin2hex(random_bytes(32));
        }

        $csrf = $_SESSION['entrada_csrf'];

        require_once __DIR__ . '/../views/entradas.php';
    }

    // Registra uma nova entrada vinculada ao fornecedor
    public function salvar(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        // Valida o token de segurança
        $token = $_POST['csrf'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['entrada_csrf']) ||
            !hash_equals($_SESSION['entrada_csrf'], $token)
        ) {

            http_response_code(403);

            exit('Requisição inválida.');
        }

        // Recebe o produto selecionado
        $idProduto = $this->validarInteiro(
            $_POST['id_produto'] ?? null
        );

        // Recebe o fornecedor selecionado
        $idFornecedor = $this->validarInteiro(
            $_POST['id_fornecedor'] ?? null
        );

        // Recebe a quantidade informada
        $quantidade = $this->validarInteiro(
            $_POST['quantidade'] ?? null
        );

        // Valida o produto
        if ($idProduto === false) {

            $this->erro(
                'Selecione um produto válido.'
            );
        }

        // Valida o fornecedor
        if ($idFornecedor === false) {

            $this->erro(
                'Selecione um fornecedor válido.',
                $idProduto
            );
        }

        // Valida a quantidade
        if ($quantidade === false) {

            $this->erro(
                'Informe uma quantidade válida.',
                $idProduto
            );
        }

        try {

            $entradaModel = new Entrada();

            // Registra a entrada e atualiza o estoque
            $entradaModel->registrar(
                $idProduto,
                $quantidade,
                $idFornecedor
            );

        } catch (PDOException $e) {

            error_log(
                'Erro ao registrar entrada: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível registrar a entrada.',
                $idProduto
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage(),
                $idProduto
            );
        }

        $_SESSION['entrada_sucesso'] =
            'Entrada registrada, fornecedor vinculado e estoque atualizado com sucesso!';

        $this->redirecionar();
    }

    // Valida números inteiros positivos
    private function validarInteiro($valor)
    {
        return filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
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

    // Armazena uma mensagem de erro
    private function erro(
        string $mensagem,
        int $idProduto = 0
    ): void {

        $_SESSION['entrada_erro'] = $mensagem;

        $this->redirecionar($idProduto);
    }

    // Redireciona para a página de entradas
    private function redirecionar(
        int $idProduto = 0
    ): void {

        $url = 'index.php?controller=entrada&action=index';

        if ($idProduto > 0) {

            $url .= '&id_produto=' . $idProduto;
        }

        header('Location: ' . $url);

        exit;
    }
}