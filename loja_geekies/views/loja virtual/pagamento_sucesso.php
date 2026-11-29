<?php

$pedido = $pedido ?? null;
$pagamento = $pagamento ?? null;
$itens = $itens ?? [];
$erro = $erro ?? null;

function escaparSucesso($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaSucesso($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

$formasPagamento = [
    'pix' => 'Pix',
    'cartao' => 'Cartão de crédito/débito',
    'boleto' => 'Boleto bancário'
];

$formaPagamento =
    $formasPagamento[
        $pagamento['forma_pagamento'] ?? ''
    ] ?? 'Não informado';

$idPedido = (int) (
    $pedido['id_pedido'] ?? 0
);

$numeroPedido = str_pad(
    (string) $idPedido,
    5,
    '0',
    STR_PAD_LEFT
);

$valorTotal =
    $pedido['valor_total'] ?? 0;

$dataPagamento =
    $pagamento['data_pagamento'] ?? null;

$dataFormatada = 'Não informada';

if (!empty($dataPagamento)) {

    $timestamp = strtotime($dataPagamento);

    if ($timestamp !== false) {

        $dataFormatada = date(
            'd/m/Y',
            $timestamp
        );
    }
}

$compraConfirmada =
    $pedido !== null &&
    $pagamento !== null &&
    ($pagamento['status_pagamento'] ?? '')
        === 'aprovado' &&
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

    <title>Compra confirmada - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=8">

</head>

<body class="pagina-sucesso-loja">

    <?php require __DIR__ . '/header.php'; ?>

    <main class="sucesso-container">

        <nav class="sucesso-caminho">

            <a href="index.php?controller=loja&action=index">

                Início

            </a>

            <span>/</span>

            <span>Confirmação da compra</span>

        </nav>

        <?php if (!empty($erro)): ?>

            <div class="sucesso-erro" role="alert">

                <?= escaparSucesso($erro) ?>

            </div>

        <?php endif; ?>

        <?php if (!$compraConfirmada): ?>

            <!-- CONFIRMAÇÃO INDISPONÍVEL -->

            <section class="sucesso-card">

                <h1>Confirmação indisponível</h1>

                <p>

                    Não foi possível confirmar
                    os dados desta compra.

                </p>

                <a
                    class="sucesso-botao"
                    href="index.php?controller=loja&action=index">

                    Voltar à loja

                </a>

            </section>

        <?php else: ?>

            <!-- COMPRA CONFIRMADA -->

            <section class="sucesso-card">

                <div class="sucesso-cabecalho">

                    <div class="sucesso-icone">

                        <svg
                            width="80"
                            height="80"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true">

                            <circle
                                cx="12"
                                cy="12"
                                r="10"
                            />

                            <path d="m7 12 3 3 7-7"/>

                        </svg>

                    </div>

                    <h1>Compra confirmada!</h1>

                    <p>

                        Seu pagamento foi aprovado
                        com sucesso.

                    </p>

                    <p>

                        Obrigado por comprar
                        na Loja Geekies!

                    </p>

                </div>

                <!-- INFORMAÇÕES DO PEDIDO -->

                <div class="sucesso-informacoes">

                    <div class="sucesso-informacao">

                        <span>Número do pedido</span>

                        <strong>

                            #<?= escaparSucesso(
                                $numeroPedido
                            ) ?>

                        </strong>

                    </div>

                    <div class="sucesso-informacao">

                        <span>Data do pagamento</span>

                        <strong>

                            <?= escaparSucesso(
                                $dataFormatada
                            ) ?>

                        </strong>

                    </div>

                    <div class="sucesso-informacao">

                        <span>Forma de pagamento</span>

                        <strong>

                            <?= escaparSucesso(
                                $formaPagamento
                            ) ?>

                        </strong>

                    </div>

                    <div class="sucesso-informacao">

                        <span>Situação do pagamento</span>

                        <strong class="sucesso-status">

                            Aprovado

                        </strong>

                    </div>

                </div>

                <!-- PRODUTOS COMPRADOS -->

                <div class="sucesso-produtos">

                    <h2>Resumo da compra</h2>

                    <?php if (empty($itens)): ?>

                        <p>

                            Nenhum item disponível
                            para exibição.

                        </p>

                    <?php else: ?>

                        <div class="sucesso-tabela-container">

                            <table class="sucesso-tabela">

                                <thead>

                                    <tr>

                                        <th>Produto</th>

                                        <th>Quantidade</th>

                                        <th>Valor unitário</th>

                                        <th>Subtotal</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($itens as $item): ?>

                                        <?php

                                        $nomeProduto =
                                            $item['produto_nome']
                                            ?? $item['nome']
                                            ?? 'Produto';

                                        $quantidade =
                                            (int) (
                                                $item['quantidade']
                                                ?? 0
                                            );

                                        $precoUnitario =
                                            $item['preco_unitario']
                                            ?? 0;

                                        $subtotal =
                                            $item['subtotal']
                                            ?? (
                                                $quantidade
                                                * $precoUnitario
                                            );

                                        ?>

                                        <tr>

                                            <td>

                                                <?= escaparSucesso(
                                                    $nomeProduto
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= $quantidade ?>

                                            </td>

                                            <td>

                                                <?= moedaSucesso(
                                                    $precoUnitario
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= moedaSucesso(
                                                    $subtotal
                                                ) ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

                <!-- VALOR TOTAL -->

                <div class="sucesso-total">

                    <span>Total pago</span>

                    <strong>

                        <?= moedaSucesso(
                            $valorTotal
                        ) ?>

                    </strong>

                </div>

                <!-- BOTÕES -->

                <div class="sucesso-acoes">

                    <a
                        class="sucesso-botao"
                        href="index.php?controller=pedido&action=meusPedidos">

                        Meus pedidos

                    </a>

                    <a
                        class="sucesso-botao-secundario"
                        href="index.php?controller=loja&action=index">

                        Continuar comprando

                    </a>

                </div>

            </section>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>