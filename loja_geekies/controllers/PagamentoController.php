<?php

require_once __DIR__ . '/../models/Pagamento.php';
require_once __DIR__ . '/../models/Pedido.php';
require_once __DIR__ . '/AuthController.php';

class PagamentoController
{
    // ==========================================
    // ÁREA ADMINISTRATIVA
    // ==========================================

    public function index(): void
    {
        $this->onlyAdmin();

        $pagamentoModel = new Pagamento();

        $statusFiltro = $_GET['status'] ?? '';

        $statusPermitidos = [
            '',
            'pendente',
            'aprovado',
            'recusado',
            'cancelado'
        ];

        if (!in_array(
            $statusFiltro,
            $statusPermitidos,
            true
        )) {
            $statusFiltro = '';
        }

        // Lista os pagamentos
        $pagamentos = $pagamentoModel->listarTodos(
            $statusFiltro
        );

        // Indicadores gerais
        $totalPagamentos =
            $pagamentoModel->totalPagamentos();

        $totalAprovados =
            $pagamentoModel->totalPorStatus(
                'aprovado'
            );

        $totalPendentes =
            $pagamentoModel->totalPorStatus(
                'pendente'
            );

        $totalRecusados =
            $pagamentoModel->totalPorStatus(
                'recusado'
            );

        $totalCancelados =
            $pagamentoModel->totalPorStatus(
                'cancelado'
            );

        $totalRecebido =
            $pagamentoModel->totalRecebido();

        $valorPendente =
            $pagamentoModel->totalPendente();

        $resumoFormas =
            $pagamentoModel->resumoPorForma();

        $pagamentoSelecionado = null;

        $erro = null;

        if (isset($_GET['id'])) {

            $idPagamento = filter_var(
                $_GET['id'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 2147483647
                    ]
                ]
            );

            if ($idPagamento === false) {

                $erro = 'ID do pagamento inválido.';

            } else {

                $pagamentoSelecionado =
                    $pagamentoModel->buscarPorId(
                        $idPagamento
                    );

                if (!$pagamentoSelecionado) {

                    $erro =
                        'Pagamento não encontrado.';
                }
            }
        }

        require_once __DIR__
            . '/../views/pagamentos.php';
    }

    // ==========================================
    // ÁREA DO CLIENTE - LOJA GEEKIES
    // ==========================================

    // Exibe a página de pagamento
    public function finalizar(): void
    {
        $idCliente = $this->onlyCliente();

        $idPedido = $this->validarId(
            $_GET['id'] ?? null
        );

        if ($idPedido === false) {

            http_response_code(400);
            exit('Pedido inválido.');
        }

        $pedido = null;
        $pagamento = null;
        $itens = [];

        $erro =
            $_SESSION['loja_pagamento_erro'] ?? null;

        unset($_SESSION['loja_pagamento_erro']);

        $csrf = $this->gerarCsrf();

        try {

            $pedidoModel = new Pedido();
            $pagamentoModel = new Pagamento();

            // Verifica se o pedido pertence ao cliente
            $pedido = $pedidoModel->buscarPorCliente(
                $idPedido,
                $idCliente
            );

            if (!$pedido) {

                http_response_code(404);
                exit('Pedido não encontrado.');
            }

            // Pedidos pagos não precisam de novo pagamento
            if (in_array(
                $pedido['status'],
                ['pago', 'enviado', 'entregue'],
                true
            )) {

                $this->redirecionarSucesso(
                    $idPedido
                );
            }

            if ($pedido['status'] !== 'pendente') {

                throw new RuntimeException(
                    'Este pedido não está disponível para pagamento.'
                );
            }

            // Busca os itens do pedido
            $itens = $pedidoModel->listarItens(
                $idPedido
            );

            // Busca os pagamentos existentes
            $pagamentos =
                $pagamentoModel->listarPorPedido(
                    $idPedido
                );

            foreach ($pagamentos as $registro) {

                if (
                    $registro['status_pagamento']
                    === 'pendente'
                ) {

                    $pagamento = $registro;

                    break;
                }
            }

            if (!$pagamento) {

                throw new RuntimeException(
                    'Nenhum pagamento pendente foi encontrado.'
                );
            }

            if (!in_array(
                $pagamento['forma_pagamento'],
                ['pix', 'cartao', 'boleto'],
                true
            )) {

                throw new RuntimeException(
                    'Forma de pagamento inválida.'
                );
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao carregar pagamento: ' .
                $e->getMessage()
            );

            $pagamento = null;

            $erro =
                'Não foi possível carregar o pagamento.';

        } catch (RuntimeException $e) {

            $pagamento = null;

            $erro = $e->getMessage();
        }

        require_once __DIR__
            . '/../views/loja virtual/pagamento.php';
    }

    // Confirma o pagamento simulado
    public function confirmar(): void
    {
        $idCliente = $this->onlyCliente();

        $this->exigirPost();
        $this->validarCsrf();

        $idPedido = $this->validarId(
            $_POST['id_pedido'] ?? null
        );

        $idPagamento = $this->validarId(
            $_POST['id_pagamento'] ?? null
        );

        if (
            $idPedido === false ||
            $idPagamento === false
        ) {

            http_response_code(400);
            exit('Dados de pagamento inválidos.');
        }

        try {

            $pedidoModel = new Pedido();
            $pagamentoModel = new Pagamento();

            // Confere o proprietário do pedido
            $pedido = $pedidoModel->buscarPorCliente(
                $idPedido,
                $idCliente
            );

            if (!$pedido) {

                http_response_code(404);
                exit('Pedido não encontrado.');
            }

            // Confere o pagamento selecionado
            $pagamento =
                $pagamentoModel->buscarPorId(
                    $idPagamento
                );

            if (
                !$pagamento ||
                (int) $pagamento['id_pedido']
                    !== $idPedido
            ) {

                http_response_code(404);
                exit('Pagamento não encontrado.');
            }

            // Evita repetir um pagamento já aprovado
            if (
                $pagamento['status_pagamento']
                    === 'aprovado' &&
                in_array(
                    $pedido['status'],
                    ['pago', 'enviado', 'entregue'],
                    true
                )
            ) {

                $this->redirecionarSucesso(
                    $idPedido
                );
            }

            if ($pedido['status'] !== 'pendente') {

                throw new RuntimeException(
                    'Este pedido não permite novos pagamentos.'
                );
            }

            if (
                $pagamento['status_pagamento']
                !== 'pendente'
            ) {

                throw new RuntimeException(
                    'Este pagamento não está disponível.'
                );
            }

            // Aprova exclusivamente de forma simulada
            // O model também atualiza estoque e vendas
            $pagamentoModel->aprovarSimulado(
                $idPagamento,
                $idCliente
            );

            $this->redirecionarSucesso(
                $idPedido
            );

        } catch (PDOException $e) {

            error_log(
                'Erro ao confirmar pagamento: ' .
                $e->getMessage()
            );

            $_SESSION['loja_pagamento_erro'] =
                'Não foi possível confirmar o pagamento. Tente novamente.';

        } catch (RuntimeException $e) {

            $_SESSION['loja_pagamento_erro'] =
                $e->getMessage();
        }

        $this->redirecionarPagamento(
            $idPedido
        );
    }

    // Exibe a confirmação da compra
    public function sucesso(): void
    {
        $idCliente = $this->onlyCliente();

        $idPedido = $this->validarId(
            $_GET['id'] ?? null
        );

        if ($idPedido === false) {

            http_response_code(400);
            exit('Pedido inválido.');
        }

        $pedido = null;
        $pagamento = null;
        $itens = [];
        $erro = null;

        try {

            $pedidoModel = new Pedido();
            $pagamentoModel = new Pagamento();

            $pedido = $pedidoModel->buscarPorCliente(
                $idPedido,
                $idCliente
            );

            if (!$pedido) {

                http_response_code(404);
                exit('Pedido não encontrado.');
            }

            // Não permite acessar a confirmação
            // de um pedido ainda não pago
            if ($pedido['status'] === 'pendente') {

                $this->redirecionarPagamento(
                    $idPedido
                );
            }

            if (!in_array(
                $pedido['status'],
                ['pago', 'enviado', 'entregue'],
                true
            )) {

                throw new RuntimeException(
                    'Este pedido não possui uma compra confirmada.'
                );
            }

            $itens = $pedidoModel->listarItens(
                $idPedido
            );

            $pagamentos =
                $pagamentoModel->listarPorPedido(
                    $idPedido
                );

            foreach ($pagamentos as $registro) {

                if (
                    $registro['status_pagamento']
                    === 'aprovado'
                ) {

                    $pagamento = $registro;

                    break;
                }
            }

            if (!$pagamento) {

                throw new RuntimeException(
                    'Pagamento aprovado não encontrado.'
                );
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao consultar confirmação: ' .
                $e->getMessage()
            );

            $pagamento = null;

            $erro =
                'Não foi possível consultar a confirmação da compra.';

        } catch (RuntimeException $e) {

            $pagamento = null;

            $erro = $e->getMessage();
        }

        require_once __DIR__
            . '/../views/loja virtual/pagamento_sucesso.php';
    }

    // ==========================================
    // SEGURANÇA E MÉTODOS AUXILIARES
    // ==========================================

    private function onlyAdmin(): void
    {
        $auth = new AuthController();

        $auth->onlyAdmin();
    }

    private function onlyCliente(): int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {

            session_start();
        }

        if (
            empty($_SESSION['usuario_id']) ||
            empty($_SESSION['cliente_id']) ||
            ($_SESSION['perfil'] ?? '') !== 'cliente'
        ) {

            header(
                'Location: index.php?controller=usuario&action=form'
            );

            exit;
        }

        return (int) $_SESSION['cliente_id'];
    }

    private function exigirPost(): void
    {
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '')
            !== 'POST'
        ) {

            http_response_code(405);

            exit('Método não permitido.');
        }
    }

    private function gerarCsrf(): string
    {
        if (
            empty($_SESSION['loja_pagamento_csrf']) ||
            !is_string(
                $_SESSION['loja_pagamento_csrf']
            )
        ) {

            $_SESSION['loja_pagamento_csrf'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['loja_pagamento_csrf'];
    }

    private function validarCsrf(): void
    {
        $token = $_POST['csrf'] ?? '';

        $tokenSessao =
            $_SESSION['loja_pagamento_csrf'] ?? '';

        if (
            !is_string($token) ||
            !is_string($tokenSessao) ||
            $tokenSessao === '' ||
            !hash_equals($tokenSessao, $token)
        ) {

            http_response_code(403);

            exit('Requisição inválida.');
        }
    }

    private function validarId($valor): int|false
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

    private function redirecionarPagamento(
        int $idPedido
    ): void {

        header(
            'Location: index.php?controller=pagamento'
            . '&action=finalizar&id='
            . $idPedido
        );

        exit;
    }

    private function redirecionarSucesso(
        int $idPedido
    ): void {

        header(
            'Location: index.php?controller=pagamento'
            . '&action=sucesso&id='
            . $idPedido
        );

        exit;
    }
}