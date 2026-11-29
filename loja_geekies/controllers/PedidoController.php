<?php

require_once __DIR__ . '/../models/Pedido.php';

require_once __DIR__ . '/../models/Carrinho.php';

require_once __DIR__ . '/../models/Produto.php';

require_once __DIR__ . '/AuthController.php';

class PedidoController

{

    // ==================================================

    // ÁREA ADMINISTRATIVA

    // ==================================================

    public function index(): void

    {

        $this->onlyAdmin();

        $pedidoModel = new Pedido();

        $statusFiltro = $this->validarFiltro(

            $_GET['status'] ?? ''

        );

        $pedidos = $pedidoModel->listarTodos(

            $statusFiltro

        );

        $pedidoSelecionado = null;

        $itens = [];

        $pagamentos = [];

        $erro = $_SESSION['pedido_erro'] ?? null;

        $sucesso = $_SESSION['pedido_sucesso'] ?? null;

        unset(

            $_SESSION['pedido_erro'],

            $_SESSION['pedido_sucesso']

        );

        if (isset($_GET['id'])) {

            $idPedido = filter_var(

                $_GET['id'],

                FILTER_VALIDATE_INT,

                [

                    'options' => [

                        'min_range' => 1,

                        'max_range' => 2147483647

                    ]

                ]

            );

            if ($idPedido === false) {

                $erro = 'ID do pedido inválido.';

            } else {

                $pedidoSelecionado =

                    $pedidoModel->buscarPorId($idPedido);

                if ($pedidoSelecionado) {

                    $itens = $pedidoModel->listarItens(

                        $idPedido

                    );

                    $pagamentos =

                        $pedidoModel->listarPagamentos(

                            $idPedido

                        );

                } else {

                    $erro = 'Pedido não encontrado.';

                }

            }

        }

        if (empty($_SESSION['pedido_csrf'])) {

            $_SESSION['pedido_csrf'] =

                bin2hex(random_bytes(32));

        }

        $csrf = $_SESSION['pedido_csrf'];

        require_once __DIR__ . '/../views/pedidos.php';

    }

    public function notaFiscalAdmin(): void
    {
        $this->onlyAdmin();

        $statusFiltro = $this->validarFiltro($_GET['status'] ?? '');
        $idPedido = $this->inteiroPositivo($_GET['id'] ?? null);
        $pedido = null;
        $itens = [];
        $pagamento = null;
        $endereco = null;
        $erro = null;
        $numeroNota = '';
        $dataEmissao = null;

        if ($idPedido === false) {
            http_response_code(400);
            $erro = 'Pedido inválido.';
        } else {
            try {
                $pedidoModel = new Pedido();
                $pedido = $pedidoModel->buscarPorId($idPedido);

                if (!$pedido) {
                    http_response_code(404);
                    throw new RuntimeException('Pedido não encontrado.');
                }

                if (!in_array($pedido['status'], ['pago', 'enviado', 'entregue'], true)) {
                    http_response_code(403);
                    throw new RuntimeException('A nota fiscal está disponível somente após a aprovação do pagamento.');
                }

                $pagamento = $this->selecionarPagamento(
                    $pedidoModel->listarPagamentos($idPedido)
                );

                if (!$pagamento || ($pagamento['status_pagamento'] ?? '') !== 'aprovado') {
                    http_response_code(403);
                    throw new RuntimeException('O pagamento deste pedido não foi aprovado.');
                }

                $itens = $pedidoModel->listarItens($idPedido);
                $endereco = $pedidoModel->buscarEndereco($idPedido);
                $numeroNota = str_pad((string) $idPedido, 6, '0', STR_PAD_LEFT);
                $dataEmissao = $pagamento['data_pagamento'] ?? $pedido['data_pedido'];

            } catch (PDOException $e) {
                http_response_code(500);
                error_log('Erro ao consultar nota fiscal administrativa: ' . $e->getMessage());
                $erro = 'Não foi possível consultar a nota fiscal.';
            } catch (RuntimeException $e) {
                $erro = $e->getMessage();
            }
        }

        if ($erro !== null) {
            $pedido = null;
            $itens = [];
            $pagamento = null;
            $endereco = null;
        }

        require_once __DIR__ . '/../views/nota_fiscal.php';
    }

    public function atualizarStatus(): void

    {

        $this->onlyAdmin();

        $this->exigirPost();

        $token = $_POST['csrf'] ?? '';

        if (

            !is_string($token) ||

            empty($_SESSION['pedido_csrf']) ||

            !hash_equals(

                $_SESSION['pedido_csrf'],

                $token

            )

        ) {

            http_response_code(403);

            exit('Requisição inválida.');

        }

        $idPedido = filter_var(

            $_POST['id_pedido'] ?? null,

            FILTER_VALIDATE_INT,

            [

                'options' => [

                    'min_range' => 1,

                    'max_range' => 2147483647

                ]

            ]

        );

        $novoStatus = $_POST['status'] ?? '';

        $statusFiltro = $this->validarFiltro(

            $_POST['status_filtro'] ?? ''

        );

        $statusPermitidos = [

            'enviado',

            'entregue',

            'cancelado'

        ];

        if (

            $idPedido === false ||

            !in_array(

                $novoStatus,

                $statusPermitidos,

                true

            )

        ) {

            $this->erro(

                'Dados inválidos para atualização do pedido.',

                0,

                $statusFiltro

            );

        }

        try {

            $pedidoModel = new Pedido();

            $pedidoModel->atualizarStatus(

                $idPedido,

                $novoStatus

            );

        } catch (PDOException $e) {

            error_log(

                'Erro ao atualizar pedido: ' .

                $e->getMessage()

            );

            $this->erro(

                'Não foi possível atualizar o pedido.',

                $idPedido,

                $statusFiltro

            );

        } catch (RuntimeException $e) {

            $this->erro(

                $e->getMessage(),

                $idPedido,

                $statusFiltro

            );

        }

        $_SESSION['pedido_sucesso'] =

            'Situação do pedido atualizada com sucesso!';

        $this->redirecionar(

            $idPedido,

            $statusFiltro

        );

    }

        // ==================================================
    // LOJA VIRTUAL - MEUS PEDIDOS
    // ==================================================

    public function meusPedidos(): void
    {
        $idCliente = $this->onlyCliente();

        $pedidos = [];

        $mensagens = $this->mensagensCancelamento();

        $erro = $mensagens['erro'];

        $sucesso = $mensagens['sucesso'];

        $csrfCancelamento = $this->csrfCancelamento();

        try {

            $pedidoModel = new Pedido();

            $pedidos = $pedidoModel->listarPorCliente(
                $idCliente
            );

            foreach ($pedidos as &$pedido) {

                $pagamentos = $pedidoModel->listarPagamentos(
                    (int) $pedido['id_pedido']
                );

                $pagamento = $this->selecionarPagamento(
                    $pagamentos
                );

                $pedido['forma_pagamento'] =
                    $pagamento['forma_pagamento'] ?? null;

                $pedido['status_pagamento'] =
                    $pagamento['status_pagamento'] ?? null;

                // Permite pagar pedidos pendentes

                $pedido['pode_pagar'] =

                    $pedido['status'] === 'pendente' &&

                    $pedido['status_pagamento'] === 'pendente';

                // Permite emitir a nota fiscal

                $pedido['pode_emitir_nota'] =

                    in_array(
                        $pedido['status'],
                        ['pago', 'enviado', 'entregue'],
                        true
                    ) &&

                    $pedido['status_pagamento'] === 'aprovado';

                // Permite cancelar somente pedidos pagos

                $pedido['pode_cancelar'] =

                    $pedido['status'] === 'pago' &&

                    $pedido['status_pagamento'] === 'aprovado';
            }

            unset($pedido);

        } catch (PDOException $e) {

            error_log(
                'Erro ao listar pedidos do cliente: '
                . $e->getMessage()
            );

            $pedidos = [];

            $erro =
                'Não foi possível carregar seus pedidos.';
        }

        require_once __DIR__ .
            '/../views/loja virtual/meus_pedidos.php';
    }

    // ==================================================

    // LOJA VIRTUAL - DETALHES DO PEDIDO

    // ==================================================

    public function detalhesPedido(): void

    {

        $idCliente = $this->onlyCliente();

        $idPedido = $this->inteiroPositivo(

            $_GET['id'] ?? null

        );

        $pedido = null;

        $itens = [];

        $pagamento = null;

        $endereco = null;

        $erro = null;

        $podePagar = false;

        $podeEmitirNota = false;

        if ($idPedido === false) {

            http_response_code(400);

            $erro = 'Pedido inválido.';

        } else {

            try {

                $pedidoModel = new Pedido();

                // Verifica se o pedido pertence ao cliente.

                $pedido = $pedidoModel->buscarPorCliente(

                    $idPedido,

                    $idCliente

                );

                if (!$pedido) {

                    http_response_code(404);

                    throw new RuntimeException(

                        'Pedido não encontrado.'

                    );

                }

                $itens = $pedidoModel->listarItens(

                    $idPedido

                );

                $pagamentos = $pedidoModel->listarPagamentos(

                    $idPedido

                );

                $pagamento = $this->selecionarPagamento(

                    $pagamentos

                );

                $endereco = $pedidoModel->buscarEndereco(

                    $idPedido

                );

                $podePagar =

                    $pedido['status'] === 'pendente' &&

                    ($pagamento['status_pagamento'] ?? '')

                        === 'pendente';

                $podeEmitirNota =

                    in_array(

                        $pedido['status'],

                        ['pago', 'enviado', 'entregue'],

                        true

                    ) &&

                    ($pagamento['status_pagamento'] ?? '')

                        === 'aprovado';

            } catch (PDOException $e) {

                error_log(

                    'Erro ao consultar detalhes do pedido: ' .

                    $e->getMessage()

                );

                $erro =

                    'Não foi possível consultar este pedido.';

                $pedido = null;

                $itens = [];

                $pagamento = null;

                $endereco = null;

            } catch (RuntimeException $e) {

                $erro = $e->getMessage();

                $pedido = null;

                $itens = [];

                $pagamento = null;

                $endereco = null;

            }
                    $csrfCancelamento = $this->csrfCancelamento();

        $podeCancelar =

            $pedido !== null &&

            ($pedido['status'] ?? '') === 'pago' &&

            ($pagamento['status_pagamento'] ?? '') === 'aprovado';

        }

        require_once __DIR__ .

            '/../views/loja virtual/detalhes_pedido.php';

    }

    // ==================================================

    // LOJA VIRTUAL - NOTA FISCAL

    // ==================================================

    public function notaFiscal(): void

    {

        $idCliente = $this->onlyCliente();

        $idPedido = $this->inteiroPositivo(

            $_GET['id'] ?? null

        );

        $pedido = null;

        $itens = [];

        $pagamento = null;

        $endereco = null;

        $erro = null;

        $numeroNota = '';

        $dataEmissao = null;

        if ($idPedido === false) {

            http_response_code(400);

            $erro = 'Pedido inválido.';

        } else {

            try {

                $pedidoModel = new Pedido();

                // Impede acesso aos pedidos de outros clientes.

                $pedido = $pedidoModel->buscarPorCliente(

                    $idPedido,

                    $idCliente

                );

                if (!$pedido) {

                    http_response_code(404);

                    throw new RuntimeException(

                        'Pedido não encontrado.'

                    );

                }

                // Somente pedidos pagos possuem nota simulada.

                if (!in_array(

                    $pedido['status'],

                    ['pago', 'enviado', 'entregue'],

                    true

                )) {

                    http_response_code(403);

                    throw new RuntimeException(

                        'A nota fiscal simulada está disponível '

                        . 'somente após a aprovação do pagamento.'

                    );

                }

                $pagamentos = $pedidoModel->listarPagamentos(

                    $idPedido

                );

                $pagamento = $this->selecionarPagamento(

                    $pagamentos

                );

                if (

                    !$pagamento ||

                    $pagamento['status_pagamento'] !== 'aprovado'

                ) {

                    http_response_code(403);

                    throw new RuntimeException(

                        'O pagamento deste pedido não foi aprovado.'

                    );

                }

                // Busca os dados complementares do cliente.

                $pedidoCompleto = $pedidoModel->buscarPorId(

                    $idPedido

                );

                if (

                    !$pedidoCompleto ||

                    (int) $pedidoCompleto['id_cliente']

                        !== $idCliente

                ) {

                    http_response_code(404);

                    throw new RuntimeException(

                        'Pedido não encontrado.'

                    );

                }

                $pedido = $pedidoCompleto;

                $itens = $pedidoModel->listarItens(

                    $idPedido

                );

                $endereco = $pedidoModel->buscarEndereco(

                    $idPedido

                );

                // Identificação demonstrativa da nota.

                // O número permanece igual ao consultar novamente.

                $numeroNota = str_pad(

                    (string) $idPedido,

                    6,

                    '0',

                    STR_PAD_LEFT

                );

                // Utiliza a data registrada no pagamento.

                $dataEmissao =

                    $pagamento['data_pagamento']

                    ?? $pedido['data_pedido'];

            } catch (PDOException $e) {

                error_log(

                    'Erro ao gerar nota fiscal simulada: ' .

                    $e->getMessage()

                );

                $erro =

                    'Não foi possível gerar a nota fiscal simulada.';

                $pedido = null;

                $itens = [];

                $pagamento = null;

                $endereco = null;

            } catch (RuntimeException $e) {

                $erro = $e->getMessage();

                $pedido = null;

                $itens = [];

                $pagamento = null;

                $endereco = null;

            }

        }

        require_once __DIR__ .

            '/../views/loja virtual/nota_fiscal.php';

    }

    // ==================================================

    // LOJA VIRTUAL - CHECKOUT

    // ==================================================

    public function checkout(): void

    {

        $idCliente = $this->onlyCliente();

        $modo = $_GET['modo'] ?? 'carrinho';

        if (!in_array(

            $modo,

            ['carrinho', 'direto'],

            true

        )) {

            $modo = 'carrinho';

        }

        $itens = [];

        $valorTotal = 0;

        $quantidadeTotal = 0;

        $podeConfirmar = false;

        $erro = $_SESSION['checkout_erro'] ?? null;

        $dados = $_SESSION['checkout_dados'] ?? [];

        unset(

            $_SESSION['checkout_erro'],

            $_SESSION['checkout_dados'],

            $_SESSION['checkout_confirmacao']

        );

        $endereco = $dados['endereco'] ?? '';

        $cidade = $dados['cidade'] ?? '';

        $cep = $dados['cep'] ?? '';

        $formaPagamento =

            $dados['forma_pagamento'] ?? '';

        $idProduto = null;

        $quantidade = 1;

        $csrf = $this->gerarCsrfCheckout();

        try {

            // ==========================================

            // COMPRA DIRETA

            // ==========================================

            if ($modo === 'direto') {

                $compraDireta =

                    $_SESSION['checkout_direto'] ?? null;

                if (

                    !is_array($compraDireta) ||

                    (int) ($compraDireta['id_cliente'] ?? 0)

                        !== $idCliente

                ) {

                    throw new RuntimeException(

                        'Nenhum produto foi selecionado.'

                    );

                }

                $idProduto = (int)

                    $compraDireta['id_produto'];

                $quantidade = (int)

                    $compraDireta['quantidade'];

                $produtoModel = new Produto();

                $produto = $produtoModel->buscarPorId(

                    $idProduto

                );

                if (

                    !$produto ||

                    (int) $produto['ativo'] !== 1

                ) {

                    throw new RuntimeException(

                        'Produto indisponível.'

                    );

                }

                if (

                    $quantidade <= 0 ||

                    $quantidade > (int) $produto['estoque']

                ) {

                    throw new RuntimeException(

                        'Quantidade indisponível em estoque.'

                    );

                }

                $preco = (string) $produto['preco_final'];

                $itens[] = [

                    'id_produto' => $idProduto,

                    'nome' => $produto['nome'],

                    'quantidade' => $quantidade,

                    'preco_unitario' => $preco,

                    'subtotal' =>

                        (float) $preco * $quantidade

                ];

            } else {

                // ======================================

                // COMPRA PELO CARRINHO

                // ======================================

                unset($_SESSION['checkout_direto']);

                $carrinhoModel = new Carrinho();

                $itensCarrinho =

                    $carrinhoModel->listarItens(

                        $idCliente

                    );

                if (empty($itensCarrinho)) {

                    throw new RuntimeException(

                        'Seu carrinho está vazio.'

                    );

                }

                $avisos = $carrinhoModel->validarItens(

                    $idCliente

                );

                if (!empty($avisos)) {

                    throw new RuntimeException(

                        implode(' ', $avisos)

                    );

                }

                foreach ($itensCarrinho as $item) {

                    $itens[] = [

                        'id_produto' =>

                            (int) $item['id_produto'],

                        'nome' => $item['nome'],

                        'quantidade' =>

                            (int) $item['quantidade'],

                        'preco_unitario' =>

                            (string) $item['preco_final'],

                        'subtotal' =>

                            (float) $item['subtotal']

                    ];

                }

            }

            // ==========================================

            // RESUMO DO PEDIDO

            // ==========================================

            $itensEsperados = [];

            foreach ($itens as $item) {

                $quantidadeTotal +=

                    (int) $item['quantidade'];

                $valorTotal +=

                    (float) $item['subtotal'];

                $itensEsperados[] = [

                    'id_produto' =>

                        (int) $item['id_produto'],

                    'quantidade' =>

                        (int) $item['quantidade'],

                    'preco_unitario' =>

                        (string) $item['preco_unitario']

                ];

            }

            $valorTotal = round($valorTotal, 2);

            if (

                empty($itensEsperados) ||

                $valorTotal < 0 ||

                $valorTotal > 99999999.99

            ) {

                throw new RuntimeException(

                    'Valor ou itens do pedido inválidos.'

                );

            }

            // Token exclusivo desta confirmação

            $tokenConfirmacao =

                bin2hex(random_bytes(32));

            $_SESSION['checkout_confirmacao'] = [

                'token' => $tokenConfirmacao,

                'id_cliente' => $idCliente,

                'modo' => $modo,

                'id_produto' => $idProduto,

                'quantidade' => $quantidade,

                'itens' => $itensEsperados

            ];

            $podeConfirmar = true;

        } catch (PDOException $e) {

            error_log(

                'Erro ao carregar checkout: ' .

                $e->getMessage()

            );

            $erro =

                'Não foi possível carregar seu pedido.';

        } catch (RuntimeException $e) {

            $erro = $e->getMessage();

        }

        $tokenConfirmacao =

            $tokenConfirmacao ?? '';

        $urlVoltar =

            'index.php?controller=carrinho&action=index';

        if ($modo === 'direto') {

            $urlVoltar =

                'index.php?controller=loja&action=index';

            if ($idProduto !== null && $idProduto > 0) {

                $urlVoltar =

                    'index.php?controller=loja&action=detalhes'

                    . '&id=' . $idProduto;

            }

        }

        require_once __DIR__ .

            '/../views/loja virtual/checkout.php';

    }

    // ==================================================

    // COMPRAR AGORA

    // ==================================================

    public function comprarAgora(): void

    {

        $idCliente = $this->onlyCliente();

        $this->exigirPost();

        // Utiliza o token da página do produto

        $this->validarCsrf(

            'carrinho_csrf'

        );

        $idProduto = $this->inteiroPositivo(

            $_POST['id_produto'] ?? null

        );

        $quantidade = $this->inteiroPositivo(

            $_POST['quantidade'] ?? 1

        );

        if (

            $idProduto === false ||

            $quantidade === false

        ) {

            http_response_code(400);

            exit('Dados da compra inválidos.');

        }

        unset(

            $_SESSION['checkout_confirmacao'],

            $_SESSION['checkout_direto'],

            $_SESSION['checkout_dados'],

            $_SESSION['checkout_erro']

        );

        try {

            $produtoModel = new Produto();

            $produto = $produtoModel->buscarPorId(

                $idProduto

            );

            if (

                !$produto ||

                (int) $produto['ativo'] !== 1

            ) {

                throw new RuntimeException(

                    'Produto indisponível.'

                );

            }

            if (

                $quantidade > (int) $produto['estoque']

            ) {

                throw new RuntimeException(

                    'Quantidade indisponível em estoque.'

                );

            }

            $_SESSION['checkout_direto'] = [

                'id_cliente' => $idCliente,

                'id_produto' => $idProduto,

                'quantidade' => $quantidade

            ];

        } catch (PDOException $e) {

            error_log(

                'Erro na compra direta: ' .

                $e->getMessage()

            );

            $_SESSION['checkout_erro'] =

                'Não foi possível iniciar a compra.';

        } catch (RuntimeException $e) {

            $_SESSION['checkout_erro'] =

                $e->getMessage();

        }

        $this->redirecionarCheckout('direto');

    }

    // ==================================================

    // CONFIRMAR PEDIDO

    // ==================================================

    public function confirmar(): void

    {

        $idCliente = $this->onlyCliente();

        $this->exigirPost();

        $this->validarCsrf(

            'checkout_csrf'

        );

        $confirmacao =

            $_SESSION['checkout_confirmacao'] ?? null;

        $tokenConfirmacao =

            $_POST['token_confirmacao'] ?? '';

        // Verifica se a confirmação é válida

        if (

            !is_array($confirmacao) ||

            !is_string($tokenConfirmacao) ||

            !isset($confirmacao['token']) ||

            (int) ($confirmacao['id_cliente'] ?? 0)

                !== $idCliente ||

            !hash_equals(

                $confirmacao['token'],

                $tokenConfirmacao

            )

        ) {

            http_response_code(409);

            exit(

                'Esta confirmação expirou ou já foi utilizada. '

                . 'Retorne à página de finalização da compra.'

            );

        }

        // Impede a reutilização da confirmação

        unset($_SESSION['checkout_confirmacao']);

        $modo = $confirmacao['modo'];

        $endereco = $_POST['endereco'] ?? '';

        $cidade = $_POST['cidade'] ?? '';

        $cep = $_POST['cep'] ?? '';

        $formaPagamento =

            $_POST['forma_pagamento'] ?? '';

        if (

            !is_string($endereco) ||

            !is_string($cidade) ||

            !is_string($cep) ||

            !is_string($formaPagamento)

        ) {

            $this->erroCheckout(

                'Dados do pedido inválidos.',

                $modo

            );

        }

        $endereco = trim($endereco);

        $cidade = trim($cidade);

        $cep = trim($cep);

        $formaPagamento = strtolower(

            trim($formaPagamento)

        );

        // Preserva os campos em caso de erro

        $_SESSION['checkout_dados'] = [

            'endereco' => mb_substr($endereco, 0, 255),

            'cidade' => mb_substr($cidade, 0, 100),

            'cep' => mb_substr($cep, 0, 9),

            'forma_pagamento' => mb_substr(

                $formaPagamento,

                0,

                50

            )

        ];

        // Validação do endereço

        if (

            $endereco === '' ||

            mb_strlen($endereco) > 255

        ) {

            $this->erroCheckout(

                'Informe um endereço válido.',

                $modo

            );

        }

        if (

            $cidade === '' ||

            mb_strlen($cidade) > 100

        ) {

            $this->erroCheckout(

                'Informe uma cidade válida.',

                $modo

            );

        }

        if (

            !preg_match(

                '/^\d{5}-?\d{3}$/D',

                $cep

            )

        ) {

            $this->erroCheckout(

                'Informe um CEP válido.',

                $modo

            );

        }

        // Validação da forma de pagamento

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

            $this->erroCheckout(

                'Selecione uma forma de pagamento.',

                $modo

            );

        }

        try {

            $pedidoModel = new Pedido();

            $idPedido = $pedidoModel->criarPedido(

                $idCliente,

                $endereco,

                $cidade,

                $cep,

                $formaPagamento,

                $confirmacao['id_produto'],

                (int) $confirmacao['quantidade'],

                $confirmacao['itens']

            );

        } catch (PDOException $e) {

            error_log(

                'Erro ao confirmar pedido: ' .

                $e->getMessage()

            );

            $this->erroCheckout(

                'Não foi possível registrar seu pedido.',

                $modo

            );

        } catch (RuntimeException $e) {

            $this->erroCheckout(

                $e->getMessage(),

                $modo

            );

        }

        // Limpa os dados temporários do checkout

        unset(

            $_SESSION['checkout_direto'],

            $_SESSION['checkout_dados'],

            $_SESSION['checkout_erro'],

            $_SESSION['checkout_csrf'],

            $_SESSION['checkout_confirmacao']

        );

        $_SESSION['checkout_sucesso'] =

            'Pedido registrado com sucesso!';

        // Encaminha para o pagamento

        header(

            'Location: index.php?controller=pagamento'

            . '&action=checkout'

            . '&id_pedido=' . $idPedido

        );

        exit;

    }
        // ==================================================
    // CANCELAMENTO DE PEDIDO PELO CLIENTE
    // ==================================================

    public function cancelarPedido(): void
    {
        $idCliente = $this->onlyCliente();

        $this->exigirPost();

        $token = $_POST['csrf'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['loja_cancelamento_csrf']) ||
            !hash_equals(
                $_SESSION['loja_cancelamento_csrf'],
                $token
            )
        ) {
            http_response_code(403);

            exit('Requisição inválida.');
        }

        $idPedido = $this->inteiroPositivo(
            $_POST['id_pedido'] ?? null
        );

        unset(
            $_SESSION['loja_cancelamento_erro'],
            $_SESSION['loja_cancelamento_sucesso']
        );

        if ($idPedido === false) {

            $_SESSION['loja_cancelamento_erro'] =
                'Pedido inválido.';

        } else {

            try {

                $pedidoModel = new Pedido();

                // Cancela somente pedidos pagos
                // pertencentes ao cliente autenticado

                $pedidoModel->cancelarPorCliente(
                    $idPedido,
                    $idCliente
                );

                $_SESSION['loja_cancelamento_sucesso'] =
                    'Pedido cancelado com sucesso! '
                    . 'O estorno simulado foi realizado.';

            } catch (PDOException $e) {

                error_log(
                    'Erro ao cancelar pedido: '
                    . $e->getMessage()
                );

                $_SESSION['loja_cancelamento_erro'] =
                    'Não foi possível cancelar o pedido.';

            } catch (RuntimeException $e) {

                $_SESSION['loja_cancelamento_erro'] =
                    $e->getMessage();

            } catch (Throwable $e) {

                error_log(
                    'Erro inesperado no cancelamento: '
                    . $e->getMessage()
                );

                $_SESSION['loja_cancelamento_erro'] =
                    'Não foi possível concluir o cancelamento.';
            }
        }

        header(
            'Location: index.php?controller=pedido&action=meusPedidos',
            true,
            303
        );

        exit;
    }

    // Gera o token de segurança do cancelamento

    private function csrfCancelamento(): string
    {
        if (empty($_SESSION['loja_cancelamento_csrf'])) {

            $_SESSION['loja_cancelamento_csrf'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['loja_cancelamento_csrf'];
    }

    // Recupera as mensagens do cancelamento

    private function mensagensCancelamento(): array
    {
        $mensagens = [

            'erro' =>
                $_SESSION['loja_cancelamento_erro'] ?? null,

            'sucesso' =>
                $_SESSION['loja_cancelamento_sucesso'] ?? null

        ];

        unset(
            $_SESSION['loja_cancelamento_erro'],
            $_SESSION['loja_cancelamento_sucesso']
        );

        return $mensagens;
    }

    // ==================================================

    // MÉTODOS AUXILIARES - MEUS PEDIDOS

    // ==================================================

    private function selecionarPagamento(

        array $pagamentos

    ): ?array {

        // Prioriza pagamentos aprovados.

        foreach ($pagamentos as $pagamento) {

            if (

                ($pagamento['status_pagamento'] ?? '')

                    === 'aprovado'

            ) {

                return $pagamento;

            }

        }

        // Depois, pagamentos pendentes.

        foreach ($pagamentos as $pagamento) {

            if (

                ($pagamento['status_pagamento'] ?? '')

                    === 'pendente'

            ) {

                return $pagamento;

            }

        }

        // Caso contrário, retorna o mais recente.

        return $pagamentos[0] ?? null;

    }

    // ==================================================

    // MÉTODOS AUXILIARES - LOJA VIRTUAL

    // ==================================================

    private function onlyCliente(): int

    {

        if (session_status() !== PHP_SESSION_ACTIVE) {

            session_start();

        }

        if (

            ($_SESSION['perfil'] ?? '') !== 'cliente' ||

            empty($_SESSION['usuario_id']) ||

            empty($_SESSION['cliente_id'])

        ) {

            header(

                'Location: index.php?controller=usuario'

                . '&action=form'

            );

            exit;

        }

        return (int) $_SESSION['cliente_id'];

    }

    private function gerarCsrfCheckout(): string

    {

        if (

            empty($_SESSION['checkout_csrf']) ||

            !is_string($_SESSION['checkout_csrf'])

        ) {

            $_SESSION['checkout_csrf'] =

                bin2hex(random_bytes(32));

        }

        return $_SESSION['checkout_csrf'];

    }

    private function validarCsrf(

        string $chaveSessao

    ): void {

        $token = $_POST['csrf'] ?? '';

        $tokenSessao =

            $_SESSION[$chaveSessao] ?? '';

        if (

            !is_string($token) ||

            !is_string($tokenSessao) ||

            $tokenSessao === '' ||

            !hash_equals(

                $tokenSessao,

                $token

            )

        ) {

            http_response_code(403);

            exit('Requisição inválida.');

        }

    }

    private function inteiroPositivo(

        $valor

    ): int|false {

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

    private function erroCheckout(

        string $mensagem,

        string $modo = 'carrinho'

    ): void {

        $_SESSION['checkout_erro'] = $mensagem;

        $this->redirecionarCheckout($modo);

    }

    private function redirecionarCheckout(

        string $modo = 'carrinho'

    ): void {

        $url =

            'index.php?controller=pedido&action=checkout';

        if ($modo === 'direto') {

            $url .= '&modo=direto';

        }

        header('Location: ' . $url);

        exit;

    }

    // ==================================================

    // MÉTODOS AUXILIARES - ADMINISTRATIVO

    // ==================================================

    private function validarFiltro($status): string

    {

        $permitidos = [

            '',

            'pendente',

            'pago',

            'enviado',

            'entregue',

            'cancelado'

        ];

        return in_array(

            $status,

            $permitidos,

            true

        ) ? $status : '';

    }

    private function onlyAdmin(): void

    {

        $auth = new AuthController();

        $auth->onlyAdmin();

    }

    private function exigirPost(): void

    {

        if (

            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'

        ) {

            http_response_code(405);

            exit('Método não permitido.');

        }

    }

    private function erro(
        string $mensagem,
        int $idPedido = 0,
        string $statusFiltro = ''

    ): void {

        $_SESSION['pedido_erro'] = $mensagem;
        $this->redirecionar(

            $idPedido,
            $statusFiltro

        );

    }

    private function redirecionar(

        int $idPedido = 0,

        string $statusFiltro = ''

    ): void {

        $url =

            'index.php?controller=pedido&action=index';

        if ($statusFiltro !== '') {

            $url .= '&status=' . urlencode(

                $statusFiltro

            );

        }

        if ($idPedido > 0) {

            $url .= '&id=' . $idPedido;

        }

        header('Location: ' . $url);

        exit;

    }

}