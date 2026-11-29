<?php

$pedidos = $pedidos ?? [];
$erro = $erro ?? null;
$sucesso = $sucesso ?? null;
$csrfCancelamento = $csrfCancelamento ?? '';

function escaparPedidos($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaPedidos($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

function dataPedidos($valor): string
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

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Meus pedidos - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=10">

</head>

<body class="pagina-meus-pedidos">

    <?php require __DIR__ . '/header.php'; ?>

    <main class="meus-pedidos-container">

        <!-- CAMINHO DE NAVEGAÇÃO -->

        <nav class="meus-pedidos-caminho">

            <a href="index.php?controller=loja&action=index">
                Início
            </a>

            <span>/</span>

            <span>Meus pedidos</span>

        </nav>

        <!-- TÍTULO -->

        <div class="meus-pedidos-titulo">

            <h1>Meus pedidos</h1>

            <p>
                Consulte e acompanhe suas compras
                na Loja Geekies.
            </p>

        </div>

        <!-- MENSAGEM DE ERRO -->

        <?php if (!empty($erro)): ?>

            <div class="meus-pedidos-erro"
                 role="alert">

                <?= escaparPedidos($erro) ?>

            </div>

        <?php endif; ?>

        <!-- MENSAGEM DE SUCESSO -->

        <?php if (!empty($sucesso)): ?>

            <div class="meus-pedidos-sucesso"
                 role="status">

                <?= escaparPedidos($sucesso) ?>

            </div>

        <?php endif; ?>

        <?php if (empty($pedidos)): ?>

            <!-- NENHUM PEDIDO -->

            <section class="meus-pedidos-vazio">

                <?php if (!empty($erro)): ?>

                    <h2>Pedidos indisponíveis</h2>

                    <p>
                        Não foi possível consultar
                        seu histórico neste momento.
                    </p>

                    <a
                        class="meus-pedidos-botao"
                        href="index.php?controller=pedido&action=meusPedidos">

                        Tentar novamente

                    </a>

                <?php else: ?>

                    <h2>Você ainda não possui pedidos</h2>

                    <p>
                        Explore nosso catálogo e encontre
                        sua próxima aventura.
                    </p>

                    <a
                        class="meus-pedidos-botao"
                        href="index.php?controller=loja&action=index">

                        Explorar catálogo

                    </a>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <!-- QUANTIDADE DE PEDIDOS -->

            <div class="meus-pedidos-contagem">

                <?= count($pedidos) ?>

                <?= count($pedidos) === 1
                    ? 'pedido encontrado'
                    : 'pedidos encontrados' ?>

            </div>

            <!-- LISTAGEM DE PEDIDOS -->

            <div class="meus-pedidos-lista">

                <?php foreach ($pedidos as $pedido): ?>

                    <?php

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
                        $pedido['forma_pagamento'] ?? '';

                    $nomePagamento =
                        $formasPagamento[$formaPagamento]
                        ?? 'Não informado';

                    $valorTotal =
                        $pedido['valor_total'] ?? 0;

                    $podePagar =
                        !empty($pedido['pode_pagar']);

                    $podeEmitirNota =
                        !empty($pedido['pode_emitir_nota']);

                    // Somente pedidos pagos podem ser cancelados

                    $podeCancelar =

                        !empty($pedido['pode_cancelar']) &&

                        $status === 'pago' &&

                        ($pedido['status_pagamento'] ?? '')
                            === 'aprovado' &&

                        !empty($csrfCancelamento);

                    ?>

                    <article class="meus-pedidos-card">

                        <!-- CABEÇALHO DO PEDIDO -->

                        <div class="meus-pedidos-card-topo">

                            <div class="meus-pedidos-identificacao">

                                <h2>

                                    Pedido #<?= escaparPedidos(
                                        $numeroPedido
                                    ) ?>

                                </h2>

                                <span>

                                    Realizado em

                                    <?= escaparPedidos(
                                        dataPedidos(
                                            $pedido['data_pedido']
                                            ?? null
                                        )
                                    ) ?>

                                </span>

                            </div>

                            <span class="meus-pedidos-status status-<?= escaparPedidos($classeStatus) ?>">

                                <?= escaparPedidos($nomeStatus) ?>

                            </span>

                        </div>

                        <!-- INFORMAÇÕES DO PEDIDO -->

                        <div class="meus-pedidos-informacoes">

                            <div class="meus-pedidos-informacao">

                                <span>Valor total</span>

                                <strong class="meus-pedidos-valor">

                                    <?= moedaPedidos($valorTotal) ?>

                                </strong>

                            </div>

                            <div class="meus-pedidos-informacao">

                                <span>Forma de pagamento</span>

                                <strong>

                                    <?= escaparPedidos(
                                        $nomePagamento
                                    ) ?>

                                </strong>

                            </div>

                        </div>

                        <!-- AÇÕES DO PEDIDO -->

                        <div class="meus-pedidos-acoes">

                            <a
                                class="meus-pedidos-botao-secundario"
                                href="index.php?controller=pedido&action=detalhesPedido&id=<?= $idPedido ?>">

                                Ver detalhes

                            </a>

                            <?php if ($podePagar): ?>

                                <a
                                    class="meus-pedidos-botao"
                                    href="index.php?controller=pagamento&action=finalizar&id=<?= $idPedido ?>">

                                    Realizar pagamento

                                </a>

                            <?php elseif ($podeEmitirNota): ?>

                                <a
                                    class="meus-pedidos-botao"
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
                                                <?= moedaPedidos(
                                                    $valorTotal
                                                ) ?>
                                            </strong>
                                            será estornado apos cancelamento.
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
                                                value="<?= escaparPedidos(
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

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- VOLTAR AO CATÁLOGO -->

            <div class="meus-pedidos-rodape">

                <a
                    class="meus-pedidos-botao-secundario"
                    href="index.php?controller=loja&action=index">

                    Continuar comprando

                </a>

            </div>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>