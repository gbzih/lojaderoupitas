<?php

$pedido = $pedido ?? null;
$pagamento = $pagamento ?? null;
$erro = $erro ?? null;
$sucesso = $sucesso ?? null;
$csrf = $csrf ?? '';

function escaparPagamento($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaPagamento($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

$formaPagamento =
    $pagamento['forma_pagamento'] ?? '';

$statusPagamento =
    $pagamento['status_pagamento'] ?? '';

$formasPagamento = [
    'pix' => 'Pix',
    'cartao' => 'Cartão de crédito/débito',
    'boleto' => 'Boleto bancário'
];

$nomeFormaPagamento =
    $formasPagamento[$formaPagamento]
    ?? 'Não informado';

$statusNomes = [
    'pendente' => 'Aguardando pagamento',
    'aprovado' => 'Pagamento aprovado',
    'cancelado' => 'Pagamento cancelado',
    'recusado' => 'Pagamento recusado'
];

$nomeStatus =
    $statusNomes[$statusPagamento]
    ?? 'Indisponível';

$idPedido = (int) (
    $pedido['id_pedido'] ?? 0
);

$idPagamento = (int) (
    $pagamento['id_pagamento'] ?? 0
);

$valor = $pagamento['valor']
    ?? $pedido['valor_total']
    ?? 0;

// Verifica se o pagamento pode ser confirmado
$podePagar =
    $pedido !== null &&
    $pagamento !== null &&
    $idPedido > 0 &&
    $idPagamento > 0 &&
    !empty($csrf) &&
    (int) ($pagamento['id_pedido'] ?? 0) === $idPedido &&
    ($pedido['status'] ?? '') === 'pendente' &&
    $statusPagamento === 'pendente' &&
    isset($formasPagamento[$formaPagamento]);

// Verifica se a compra já foi confirmada
$pagamentoAprovado =
    $pedido !== null &&
    $pagamento !== null &&
    $idPedido > 0 &&
    (int) ($pagamento['id_pedido'] ?? 0) === $idPedido &&
    $statusPagamento === 'aprovado' &&
    in_array(
        $pedido['status'] ?? '',
        ['pago', 'enviado', 'entregue'],
        true
    );

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Pagamento - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=8">

</head>

<body class="pagina-pagamento-loja">

    <?php require __DIR__ . '/header.php'; ?>

    <main class="pagamento-container">

        <!-- CAMINHO DE NAVEGAÇÃO -->

        <nav class="pagamento-caminho">

            <a href="index.php?controller=loja&action=index">

                Início

            </a>

            <span>/</span>

            <span>Pagamento</span>

        </nav>

        <!-- TÍTULO -->

        <div class="pagamento-titulo">

            <h1>Pagamento</h1>

            <p>

                Conclua o pagamento do seu pedido.

            </p>

        </div>

        <!-- MENSAGEM DE ERRO -->

        <?php if (!empty($erro)): ?>

            <div class="pagamento-mensagem pagamento-erro"
                 role="alert">

                <?= escaparPagamento($erro) ?>

            </div>

        <?php endif; ?>

        <!-- MENSAGEM DE SUCESSO -->

        <?php if (!empty($sucesso)): ?>

            <div class="pagamento-mensagem pagamento-sucesso"
                 role="status">

                <?= escaparPagamento($sucesso) ?>

            </div>

        <?php endif; ?>

        <?php if (!$pedido || !$pagamento): ?>

            <!-- PAGAMENTO NÃO ENCONTRADO -->

            <section class="pagamento-card pagamento-vazio">

                <h2>Pagamento indisponível</h2>

                <p>

                    Não foi possível disponibilizar
                    os dados deste pagamento.

                </p>

                <a
                    class="pagamento-botao"
                    href="index.php?controller=loja&action=index">

                    Voltar à loja

                </a>

            </section>

        <?php elseif ($pagamentoAprovado): ?>

            <!-- PAGAMENTO APROVADO -->

            <section class="pagamento-card pagamento-aprovado">

                <div class="pagamento-aprovado-icone">

                    <svg
                        width="70"
                        height="70"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <circle cx="12" cy="12" r="10"/>

                        <path d="m7 12 3 3 7-7"/>

                    </svg>

                </div>

                <h2>Pagamento aprovado!</h2>

                <p>

                    Seu pedido foi confirmado com sucesso.
                    Obrigado por comprar na Loja Geekies!

                </p>

                <div class="pagamento-comprovante">

                    <div>

                        <span>Número do pedido</span>

                        <strong>

                            #<?= str_pad(
                                (string) $idPedido,
                                5,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                        </strong>

                    </div>

                    <div>

                        <span>Forma de pagamento</span>

                        <strong>

                            <?= escaparPagamento(
                                $nomeFormaPagamento
                            ) ?>

                        </strong>

                    </div>

                    <div>

                        <span>Valor pago</span>

                        <strong>

                            <?= moedaPagamento($valor) ?>

                        </strong>

                    </div>

                    <div>

                        <span>Situação</span>

                        <strong class="pagamento-status-aprovado">

                            Aprovado

                        </strong>

                    </div>

                </div>

                <div class="pagamento-acoes">

                    <a
                        class="pagamento-botao"
                        href="index.php?controller=pagamento&action=sucesso&id=<?= $idPedido ?>">

                        Ver confirmação da compra

                    </a>

                </div>

            </section>

        <?php elseif (!$podePagar): ?>

            <!-- PAGAMENTO INDISPONÍVEL -->

            <section class="pagamento-card pagamento-vazio">

                <h2>

                    <?= escaparPagamento($nomeStatus) ?>

                </h2>

                <p>

                    Este pagamento não está disponível
                    para confirmação.

                </p>

                <a
                    class="pagamento-botao"
                    href="index.php?controller=loja&action=index">

                    Voltar à loja

                </a>

            </section>

        <?php else: ?>

            <!-- PAGAMENTO PENDENTE -->

            <div class="pagamento-grid">

                <section class="pagamento-card">

                    <h2>

                        <?= escaparPagamento(
                            $nomeFormaPagamento
                        ) ?>

                    </h2>

                    <p class="pagamento-descricao">

                        Confira as informações abaixo
                        e confirme seu pagamento.

                    </p>

                    <form
                        method="POST"
                        action="index.php?controller=pagamento&action=confirmar"
                        class="pagamento-form">

                        <!-- TOKEN DE SEGURANÇA -->

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= escaparPagamento($csrf) ?>">

                        <!-- IDENTIFICADOR DO PEDIDO -->

                        <input
                            type="hidden"
                            name="id_pedido"
                            value="<?= $idPedido ?>">

                        <!-- IDENTIFICADOR DO PAGAMENTO -->

                        <input
                            type="hidden"
                            name="id_pagamento"
                            value="<?= $idPagamento ?>">

                        <?php if ($formaPagamento === 'pix'): ?>

                            <!-- PIX -->

                            <div class="pagamento-pix">

                                <div class="pagamento-qr">

                                    <?php if (is_file(
                                        __DIR__ .
                                        '/../../public/assets/img/pix-ficticio.png'
                                    )): ?>

                                        <img
                                            src="public/assets/img/pix-ficticio.png"
                                            alt="QR Code ilustrativo do Pix">

                                    <?php else: ?>

                                        <p>

                                            QR Code indisponível.

                                        </p>

                                    <?php endif; ?>

                                </div>

                                <span class="pagamento-etiqueta">

                                    QR Code Pix

                                </span>

                                <h3>

                                    <?= moedaPagamento($valor) ?>

                                </h3>

                                <div class="pagamento-campo">

                                    <label for="codigo_pix">

                                        Código Pix

                                    </label>

                                    <input
                                        type="text"
                                        id="codigo_pix"
                                        value="GEEKIES-PIX-<?= $idPedido ?>"
                                        readonly>

                                </div>

                            </div>

                        <?php elseif (
                            $formaPagamento === 'cartao'
                        ): ?>

                            <!-- CARTÃO -->

                            <div class="pagamento-cartao">

                                <div class="pagamento-imagem-cartao">

                                    <?php if (is_file(
                                        __DIR__ .
                                        '/../../public/assets/img/cartao-ficticio.png'
                                    )): ?>

                                        <img
                                            src="public/assets/img/cartao-ficticio.png"
                                            alt="Cartão ilustrativo Geekies"
                                            width="380"
                                            style="display: block;
                                                   max-width: 100%;
                                                   height: auto;
                                                   margin: 0 auto;">

                                    <?php else: ?>

                                        <p class="pagamento-observacao">

                                            Imagem do cartão indisponível.

                                        </p>

                                    <?php endif; ?>

                                </div>

                                <div class="pagamento-campo">

                                    <label for="tipo_cartao">

                                        Tipo de cartão

                                    </label>

                                    <select
                                        id="tipo_cartao"
                                        name="tipo_cartao"
                                        required>

                                        <option value="credito">

                                            Crédito

                                        </option>

                                        <option value="debito">

                                            Débito

                                        </option>

                                    </select>

                                </div>

                            </div>

                        <?php elseif (
                            $formaPagamento === 'boleto'
                        ): ?>

                            <!-- BOLETO -->

                            <div class="pagamento-boleto">

                                <div class="pagamento-imagem-boleto">

                                    <?php if (is_file(
                                        __DIR__ .
                                        '/../../public/assets/img/boleto-ficticio.png'
                                    )): ?>

                                        <img
                                            src="public/assets/img/boleto-ficticio.png"
                                            alt="Boleto ilustrativo Geekies"
                                            width="560"
                                            style="display: block;
                                                   max-width: 100%;
                                                   height: auto;
                                                   margin: 0 auto;">

                                    <?php else: ?>

                                        <p class="pagamento-observacao">

                                            Imagem do boleto indisponível.

                                        </p>

                                    <?php endif; ?>

                                </div>

                                <div class="pagamento-boleto-dados">

                                    <div>

                                        <small>Beneficiário</small>

                                        <strong>Loja Geekies</strong>

                                    </div>

                                    <div>

                                        <small>Pedido</small>

                                        <strong>

                                            #<?= $idPedido ?>

                                        </strong>

                                    </div>

                                    <div>

                                        <small>Valor</small>

                                        <strong>

                                            <?= moedaPagamento(
                                                $valor
                                            ) ?>

                                        </strong>

                                    </div>

                                </div>

                                <div class="pagamento-campo">

                                    <label for="codigo_boleto">

                                        Código do boleto

                                    </label>

                                    <input
                                        type="text"
                                        id="codigo_boleto"
                                        value="GEEKIES-BOLETO-<?= $idPedido ?>"
                                        readonly>

                                </div>

                            </div>

                        <?php endif; ?>

                        <!-- CONFIRMAR PAGAMENTO -->

                        <button
                            type="submit"
                            class="pagamento-confirmar">

                            Confirmar pagamento

                        </button>

                    </form>

                </section>

                <!-- RESUMO DO PEDIDO -->

                <aside class="pagamento-resumo">

                    <h2>Resumo do pedido</h2>

                    <div class="pagamento-resumo-linha">

                        <span>Número do pedido</span>

                        <strong>

                            #<?= str_pad(
                                (string) $idPedido,
                                5,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                        </strong>

                    </div>

                    <div class="pagamento-resumo-linha">

                        <span>Pagamento</span>

                        <strong>

                            <?= escaparPagamento(
                                $nomeFormaPagamento
                            ) ?>

                        </strong>

                    </div>

                    <div class="pagamento-resumo-linha">

                        <span>Situação</span>

                        <strong class="pagamento-status-pendente">

                            Pendente

                        </strong>

                    </div>

                    <div class="pagamento-divisor"></div>

                    <div class="pagamento-resumo-total">

                        <span>Total a pagar</span>

                        <strong>

                            <?= moedaPagamento($valor) ?>

                        </strong>

                    </div>

                    <a
                        href="index.php?controller=loja&action=index"
                        class="pagamento-voltar">

                        Voltar à loja

                    </a>

                </aside>

            </div>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>