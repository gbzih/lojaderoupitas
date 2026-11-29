<?php

$pedido = $pedido ?? null;
$itens = $itens ?? [];
$pagamento = $pagamento ?? null;
$endereco = $endereco ?? null;
$erro = $erro ?? null;

$podePagar = $podePagar ?? false;
$podeEmitirNota = $podeEmitirNota ?? false;
$podeCancelar = $podeCancelar ?? false;
$csrfCancelamento = $csrfCancelamento ?? '';

function escaparDetalhesPedido($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaDetalhesPedido($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

function dataDetalhesPedido($valor): string
{
    if (empty($valor)) {
        return 'Não informada';
    }

    $data = strtotime((string) $valor);

    return $data !== false
        ? date('d/m/Y', $data)
        : 'Não informada';
}

// Situações dos pedidos

$statusPedidos = [
    'pendente' => 'Aguardando pagamento',
    'pago' => 'Pagamento aprovado',
    'enviado' => 'Pedido enviado',
    'entregue' => 'Pedido entregue',
    'cancelado' => 'Pedido cancelado'
];

// Formas de pagamento

$formasPagamento = [
    'pix' => 'Pix',
    'cartao' => 'Cartão de crédito/débito',
    'boleto' => 'Boleto bancário'
];

// Situações dos pagamentos

$statusPagamentos = [
    'pendente' => 'Pendente',
    'aprovado' => 'Aprovado',
    'cancelado' => 'Cancelado',
    'recusado' => 'Recusado'
];

$idPedido = (int) (
    $pedido['id_pedido'] ?? 0
);

$numeroPedido = str_pad(
    (string) $idPedido,
    5,
    '0',
    STR_PAD_LEFT
);

$status = $pedido['status'] ?? '';

$nomeStatus =
    $statusPedidos[$status]
    ?? 'Situação indisponível';

$classeStatus =
    isset($statusPedidos[$status])
    ? $status
    : 'indisponivel';

$formaPagamento =
    $pagamento['forma_pagamento'] ?? '';

$nomePagamento =
    $formasPagamento[$formaPagamento]
    ?? 'Não informado';

$statusPagamento =
    $pagamento['status_pagamento'] ?? '';

$nomeStatusPagamento =
    $statusPagamentos[$statusPagamento]
    ?? 'Não informado';

$valorTotal =
    $pedido['valor_total'] ?? 0;

// Identifica pagamentos cancelados após aprovação

$pagamentoEstornado =

    $status === 'cancelado' &&

    $statusPagamento === 'cancelado' &&

    !empty($pagamento['data_pagamento']);

if ($pagamentoEstornado) {

    $nomeStatusPagamento = 'Estornado';
}

// Permite cancelar somente pedidos pagos

$podeCancelar =

    $podeCancelar &&

    $idPedido > 0 &&

    $status === 'pago' &&

    $statusPagamento === 'aprovado' &&

    !empty($csrfCancelamento) &&

    empty($erro);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Detalhes do pedido - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=10">

</head>

<body class="pagina-detalhes-pedido">

    <?php require __DIR__ . '/header.php'; ?>

    <main class="pedido-detalhes-container">

        <!-- CAMINHO DE NAVEGAÇÃO -->

        <nav class="pedido-detalhes-caminho">

            <a href="index.php?controller=loja&action=index">

                Início

            </a>

            <span>/</span>

            <a href="index.php?controller=pedido&action=meusPedidos">

                Meus pedidos

            </a>

            <span>/</span>

            <span>Detalhes do pedido</span>

        </nav>

        <!-- MENSAGEM DE ERRO -->

        <?php if (!empty($erro)): ?>

            <div class="pedido-detalhes-erro"
                 role="alert">

                <?= escaparDetalhesPedido($erro) ?>

            </div>

        <?php endif; ?>

        <?php if (!$pedido): ?>

            <!-- PEDIDO INDISPONÍVEL -->

            <section class="pedido-detalhes-vazio">

                <h2>Pedido indisponível</h2>

                <p>

                    Não foi possível visualizar
                    os detalhes deste pedido.

                </p>

                <a
                    class="pedido-detalhes-botao"
                    href="index.php?controller=pedido&action=meusPedidos">

                    Voltar aos meus pedidos

                </a>

            </section>

        <?php else: ?>

            <!-- TÍTULO -->

            <div class="pedido-detalhes-titulo">

                <div>

                    <h1>

                        Pedido #<?= escaparDetalhesPedido(
                            $numeroPedido
                        ) ?>

                    </h1>

                    <p>

                        Realizado em

                        <?= escaparDetalhesPedido(
                            dataDetalhesPedido(
                                $pedido['data_pedido'] ?? null
                            )
                        ) ?>

                    </p>

                </div>

                <span class="meus-pedidos-status status-<?= escaparDetalhesPedido($classeStatus) ?>">

                    <?= escaparDetalhesPedido($nomeStatus) ?>

                </span>

            </div>

            <!-- AVISO DE CANCELAMENTO -->

            <?php if ($status === 'cancelado'): ?>

                <div class="pedido-detalhes-aviso-cancelado"
                     role="status">

                    <strong>Este pedido foi cancelado.</strong>

                    <?php if ($pagamentoEstornado): ?>

                        <p>

                            O valor de

                            <strong>
                                <?= moedaDetalhesPedido(
                                    $valorTotal
                                ) ?>
                            </strong>

                            sera estornado.

                        </p>

                    <?php else: ?>

                        <p>

                            Este pedido não poderá
                            mais ser finalizado.

                        </p>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <!-- PRODUTOS DO PEDIDO -->

            <section class="pedido-detalhes-card">

                <h2>Produtos do pedido</h2>

                <?php if (empty($itens)): ?>

                    <p>

                        Nenhum produto encontrado.

                    </p>

                <?php else: ?>

                    <div class="pedido-detalhes-tabela-container">

                        <table class="pedido-detalhes-tabela">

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

                                    $quantidade = (int) (
                                        $item['quantidade'] ?? 0
                                    );

                                    $precoUnitario =
                                        $item['preco_unitario'] ?? 0;

                                    $subtotal =
                                        $item['subtotal']
                                        ?? (
                                            $quantidade *
                                            $precoUnitario
                                        );

                                    ?>

                                    <tr>

                                        <td>

                                            <?= escaparDetalhesPedido(
                                                $nomeProduto
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= $quantidade ?>

                                        </td>

                                        <td>

                                            <?= moedaDetalhesPedido(
                                                $precoUnitario
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= moedaDetalhesPedido(
                                                $subtotal
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

                <div class="pedido-detalhes-total">

                    <span>Valor total do pedido</span>

                    <strong>

                        <?= moedaDetalhesPedido($valorTotal) ?>

                    </strong>

                </div>

            </section>

            <!-- ENTREGA E PAGAMENTO -->

            <div class="pedido-detalhes-grid">

                <!-- ENDEREÇO DE ENTREGA -->

                <section class="pedido-detalhes-card">

                    <div class="pedido-detalhes-card-titulo">

                        <h2>Endereço de entrega</h2>

                    </div>

                    <?php if ($endereco): ?>

                        <div class="pedido-detalhes-informacao">

                            <span>Endereço</span>

                            <strong>

                                <?= escaparDetalhesPedido(
                                    $endereco['endereco']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                        <div class="pedido-detalhes-informacao">

                            <span>Cidade</span>

                            <strong>

                                <?= escaparDetalhesPedido(
                                    $endereco['cidade']
                                    ?? 'Não informada'
                                ) ?>

                            </strong>

                        </div>

                        <div class="pedido-detalhes-informacao">

                            <span>CEP</span>

                            <strong>

                                <?= escaparDetalhesPedido(
                                    $endereco['cep']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                    <?php else: ?>

                        <p>

                            Endereço de entrega não informado.

                        </p>

                    <?php endif; ?>

                </section>

                <!-- INFORMAÇÕES DO PAGAMENTO -->

                <section class="pedido-detalhes-card">

                    <div class="pedido-detalhes-card-titulo">

                        <h2>Pagamento</h2>

                    </div>

                    <div class="pedido-detalhes-informacao">

                        <span>Forma de pagamento</span>

                        <strong>

                            <?= escaparDetalhesPedido(
                                $nomePagamento
                            ) ?>

                        </strong>

                    </div>

                    <div class="pedido-detalhes-informacao">

                        <span>Situação do pagamento</span>

                        <strong>

                            <?= escaparDetalhesPedido(
                                $nomeStatusPagamento
                            ) ?>

                        </strong>

                    </div>

                    <?php if (
                        $statusPagamento === 'aprovado' ||
                        $pagamentoEstornado
                    ): ?>

                        <div class="pedido-detalhes-informacao">

                            <span>Data do pagamento</span>

                            <strong>

                                <?= escaparDetalhesPedido(
                                    dataDetalhesPedido(
                                        $pagamento['data_pagamento']
                                        ?? null
                                    )
                                ) ?>

                            </strong>

                        </div>

                    <?php endif; ?>

                    <!-- VALOR ESTORNADO -->

                    <?php if ($pagamentoEstornado): ?>

                        <div class="pedido-detalhes-informacao">

                            <span>Valor estornado</span>

                            <strong>

                                <?= moedaDetalhesPedido(
                                    $valorTotal
                                ) ?>

                            </strong>

                        </div>

                    <?php endif; ?>

                </section>

            </div>

            <!-- BOTÕES -->

            <div class="pedido-detalhes-acoes">

                <a
                    class="pedido-detalhes-botao-secundario"
                    href="index.php?controller=pedido&action=meusPedidos">

                    Voltar aos meus pedidos

                </a>

                <?php if (
                    $podePagar &&
                    $status === 'pendente'
                ): ?>

                    <a
                        class="pedido-detalhes-botao"
                        href="index.php?controller=pagamento&action=finalizar&id=<?= $idPedido ?>">

                        Realizar pagamento

                    </a>

                <?php elseif (
                    $podeEmitirNota &&
                    in_array(
                        $status,
                        ['pago', 'enviado', 'entregue'],
                        true
                    ) &&
                    $statusPagamento === 'aprovado'
                ): ?>

                    <a
                        class="pedido-detalhes-botao"
                        href="index.php?controller=pedido&action=notaFiscal&id=<?= $idPedido ?>">

                        Nota fiscal

                    </a>

                <?php endif; ?>

                <!-- CANCELAMENTO DO PEDIDO -->

                <?php if ($podeCancelar): ?>

                    <details class="meus-pedidos-cancelamento">

                        <summary class="meus-pedidos-botao-cancelar">

                            Cancelar pedido

                        </summary>

                        <div class="meus-pedidos-confirmacao">

                            <h3>Cancelar pedido?</h3>

                            <p>

                                Tem certeza de que deseja
                                cancelar esta compra?

                            </p>

                            <p>

                                O valor de

                                <strong>

                                    <?= moedaDetalhesPedido(
                                        $valorTotal
                                    ) ?>

                                </strong>

                                será estornado.

                            </p>

                            <p>

                                Esta ação não poderá
                                ser desfeita.

                            </p>

                            <form
                                method="POST"
                                action="index.php?controller=pedido&action=cancelarPedido"
                                class="meus-pedidos-form-cancelamento">

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= escaparDetalhesPedido(
                                        $csrfCancelamento
                                    ) ?>">

                                <input
                                    type="hidden"
                                    name="id_pedido"
                                    value="<?= $idPedido ?>">

                                <button
                                    type="submit"
                                    class="meus-pedidos-confirmar-cancelamento">

                                    Confirmar cancelamento

                                </button>

                            </form>

                        </div>

                    </details>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>