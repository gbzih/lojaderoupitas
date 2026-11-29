<?php

require_once __DIR__ . '/../models/Carrinho.php';

class CarrinhoController
{
    // ==========================================
    // EXIBIR CARRINHO
    // ==========================================

    public function index(): void
    {
        $idCliente = $this->exigirCliente();

        $itens = [];
        $avisos = [];
        $valorTotal = 0;
        $quantidadeTotal = 0;

        // Recupera as mensagens da sessão
        $erro = $_SESSION['carrinho_erro'] ?? null;
        $sucesso = $_SESSION['carrinho_sucesso'] ?? null;

        unset(
            $_SESSION['carrinho_erro'],
            $_SESSION['carrinho_sucesso']
        );

        // Gera o token de segurança
        $csrf = $this->gerarCsrf();

        try {

            $model = new Carrinho();

            // Recupera os produtos do cliente
            $itens = $model->listarItens(
                $idCliente
            );

            // Calcula os valores do carrinho
            foreach ($itens as $item) {

                $quantidadeTotal +=
                    (int) $item['quantidade'];

                $valorTotal +=
                    (float) $item['subtotal'];
            }

            // Verifica a disponibilidade dos produtos
            if (!empty($itens)) {

                $avisos = $model->validarItens(
                    $idCliente
                );
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao carregar carrinho: ' .
                $e->getMessage()
            );

            $erro =
                'Não foi possível carregar seu carrinho.';

        } catch (RuntimeException $e) {

            $erro = $e->getMessage();
        }

        // Verifica se o cliente pode prosseguir
        $podeComprar =
            !empty($itens) &&
            empty($avisos) &&
            $erro === null;

        // Exibe a página do carrinho
        require __DIR__ .
            '/../views/loja virtual/carrinho.php';
    }

    // ==========================================
    // ADICIONAR PRODUTO
    // ==========================================

    public function adicionar(): void
    {
        $idCliente = $this->exigirCliente();

        $this->validarPost();

        $idProduto = $this->inteiroPositivo(
            $_POST['id_produto'] ?? null
        );

        $quantidade = $this->inteiroPositivo(
            $_POST['quantidade'] ?? 1
        );

        if ($idProduto === false) {

            $this->erro(
                'Produto inválido.'
            );
        }

        if ($quantidade === false) {

            $this->erro(
                'Informe uma quantidade válida.'
            );
        }

        try {

            $model = new Carrinho();

            $model->adicionar(
                $idCliente,
                $idProduto,
                $quantidade
            );

            $_SESSION['carrinho_sucesso'] =
                'Produto adicionado ao carrinho com sucesso!';

        } catch (PDOException $e) {

            error_log(
                'Erro ao adicionar produto: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível adicionar o produto.'
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage()
            );
        }

        $this->redirecionar();
    }

    // ==========================================
    // ATUALIZAR QUANTIDADE
    // ==========================================

    public function atualizar(): void
    {
        $idCliente = $this->exigirCliente();

        $this->validarPost();

        $idItem = $this->inteiroPositivo(
            $_POST['id_item_carrinho'] ?? null
        );

        $quantidade = $this->inteiroPositivo(
            $_POST['quantidade'] ?? null
        );

        if ($idItem === false) {

            $this->erro(
                'Item inválido.'
            );
        }

        if ($quantidade === false) {

            $this->erro(
                'Informe uma quantidade válida.'
            );
        }

        try {

            $model = new Carrinho();

            $model->atualizarQuantidade(
                $idCliente,
                $idItem,
                $quantidade
            );

            $_SESSION['carrinho_sucesso'] =
                'Quantidade atualizada com sucesso.';

        } catch (PDOException $e) {

            error_log(
                'Erro ao atualizar carrinho: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível atualizar a quantidade.'
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage()
            );
        }

        $this->redirecionar();
    }

    // ==========================================
    // REMOVER PRODUTO
    // ==========================================

    public function remover(): void
    {
        $idCliente = $this->exigirCliente();

        $this->validarPost();

        $idItem = $this->inteiroPositivo(
            $_POST['id_item_carrinho'] ?? null
        );

        if ($idItem === false) {

            $this->erro(
                'Item inválido.'
            );
        }

        try {

            $model = new Carrinho();

            $model->remover(
                $idCliente,
                $idItem
            );

            $_SESSION['carrinho_sucesso'] =
                'Produto removido do carrinho.';

        } catch (PDOException $e) {

            error_log(
                'Erro ao remover produto: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível remover o produto.'
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage()
            );
        }

        $this->redirecionar();
    }

    // ==========================================
    // ESVAZIAR CARRINHO
    // ==========================================

    public function limpar(): void
    {
        $idCliente = $this->exigirCliente();

        $this->validarPost();

        try {

            $model = new Carrinho();

            $model->limpar(
                $idCliente
            );

            $_SESSION['carrinho_sucesso'] =
                'Seu carrinho foi esvaziado.';

        } catch (PDOException $e) {

            error_log(
                'Erro ao limpar carrinho: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível esvaziar o carrinho.'
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage()
            );
        }

        $this->redirecionar();
    }

    // ==========================================
    // MÉTODOS AUXILIARES
    // ==========================================

    // Inicia a sessão quando necessário
    private function iniciarSessao(): void
    {
        if (
            session_status() === PHP_SESSION_NONE
        ) {

            session_start();
        }
    }

    // Exige autenticação como cliente
    private function exigirCliente(): int
    {
        $this->iniciarSessao();

        $clienteLogado =
            ($_SESSION['perfil'] ?? '') === 'cliente' &&
            !empty($_SESSION['usuario_id']) &&
            !empty($_SESSION['cliente_id']);

        if (!$clienteLogado) {

            header(
                'Location: index.php?controller=usuario&action=form'
            );

            exit;
        }

        return (int) $_SESSION['cliente_id'];
    }

    // Gera o token de segurança do carrinho
    private function gerarCsrf(): string
    {
        $this->iniciarSessao();

        if (
            empty($_SESSION['carrinho_csrf']) ||
            !is_string($_SESSION['carrinho_csrf'])
        ) {

            $_SESSION['carrinho_csrf'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['carrinho_csrf'];
    }

    // Valida o método POST e o token de segurança
    private function validarPost(): void
    {
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
        ) {

            http_response_code(405);

            exit('Método não permitido.');
        }

        $token = $_POST['csrf'] ?? '';

        $tokenSessao =
            $_SESSION['carrinho_csrf'] ?? '';

        if (
            !is_string($token) ||
            !is_string($tokenSessao) ||
            $tokenSessao === '' ||
            !hash_equals($tokenSessao, $token)
        ) {

            http_response_code(403);

            exit('Solicitação inválida.');
        }
    }

    // Valida identificadores e quantidades
    private function inteiroPositivo(
        $valor
    ): int|false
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

    // Armazena uma mensagem de erro
    private function erro(
        string $mensagem
    ): void
    {
        $_SESSION['carrinho_erro'] =
            $mensagem;

        $this->redirecionar();
    }

    // Redireciona para o carrinho
    private function redirecionar(): void
    {
        header(
            'Location: index.php?controller=carrinho&action=index'
        );

        exit;
    }
}