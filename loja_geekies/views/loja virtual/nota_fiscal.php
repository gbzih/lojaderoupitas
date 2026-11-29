<?php

$pedido = $pedido ?? null;
$itens = $itens ?? [];
$pagamento = $pagamento ?? null;
$endereco = $endereco ?? null;
$erro = $erro ?? null;

$numeroNota = $numeroNota ?? '';
$dataEmissao = $dataEmissao ?? null;

// Identifica o ambiente de visualização
$modoAdmin = ($modoAdmin ?? false) === true
    && ($_SESSION['perfil'] ?? '') === 'admin'
    && !empty($_SESSION['administrador_id']);

$statusFiltro = $_GET['status'] ?? '';

if (!is_string($statusFiltro) || !in_array(
    $statusFiltro,
    ['', 'pendente', 'pago', 'enviado', 'entregue', 'cancelado'],
    true
)) {
    $statusFiltro = '';
}

$urlVendas = 'index.php?controller=pedido&action=index';

if ($statusFiltro !== '') {
    $urlVendas .= '&status=' . urlencode($statusFiltro);
}

$urlVoltar = $modoAdmin
    ? $urlVendas
    : 'index.php?controller=pedido&action=meusPedidos';

function escaparNota($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaNota($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

function dataNota($valor): string
{
    if (empty($valor)) {
        return 'Não informada';
    }

    $data = strtotime((string) $valor);

    return $data !== false
        ? date('d/m/Y', $data)
        : 'Não informada';
}

// Formas de pagamento
$formasPagamento = [
    'pix' => 'Pix',
    'cartao' => 'Cartão de crédito/débito',
    'boleto' => 'Boleto bancário'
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

$formaPagamento =
    $pagamento['forma_pagamento'] ?? '';

$nomePagamento =
    $formasPagamento[$formaPagamento]
    ?? 'Não informado';

$valorTotal =
    $pedido['valor_total'] ?? 0;

// Verifica se a nota pode ser apresentada
$notaDisponivel =
    $pedido !== null &&
    $pagamento !== null &&
    $idPedido > 0 &&
    empty($erro) &&
    (int) ($pagamento['id_pedido'] ?? 0) === $idPedido &&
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

    <title>
        Nota fiscal - <?= $modoAdmin
            ? 'Portal Geek'
            : 'Loja Geekies' ?>
    </title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=8">

</head>

<body class="pagina-nota-fiscal">

    <?php if (!$modoAdmin): ?>

        <?php require __DIR__ . '/header.php'; ?>

    <?php endif; ?>

    <main class="nota-fiscal-container">

        <!-- CAMINHO DE NAVEGAÇÃO -->

        <nav class="nota-fiscal-caminho">

            <?php if ($modoAdmin): ?>

                <a href="index.php?controller=auth&action=dashboard">

                    Portal Geek

                </a>

                <span>/</span>

                <a href="<?= escaparNota($urlVendas) ?>">

                    Vendas

                </a>

            <?php else: ?>

                <a href="index.php?controller=loja&action=index">

                    Início

                </a>

                <span>/</span>

                <a href="index.php?controller=pedido&action=meusPedidos">

                    Meus pedidos

                </a>

            <?php endif; ?>

            <span>/</span>

            <span>Nota fiscal</span>

        </nav>

        <!-- MENSAGEM DE ERRO -->

        <?php if (!empty($erro)): ?>

            <div class="nota-fiscal-erro"
                 role="alert">

                <?= escaparNota($erro) ?>

            </div>

        <?php endif; ?>

        <?php if (!$notaDisponivel): ?>

            <section class="nota-fiscal-vazio">

                <h2>Nota fiscal indisponível</h2>

                <a
                    class="nota-fiscal-botao"
                    href="<?= escaparNota($urlVoltar) ?>">

                    <?= $modoAdmin
                        ? 'Voltar às vendas'
                        : 'Voltar aos meus pedidos' ?>

                </a>

            </section>

        <?php else: ?>

            <!-- TÍTULO DA PÁGINA -->

            <div class="nota-fiscal-titulo">

                <h1>Nota fiscal</h1>

            </div>

            <!-- DOCUMENTO -->

            <article class="nota-fiscal-documento">

                <!-- CABEÇALHO DO DOCUMENTO -->

                <header class="nota-fiscal-cabecalho">

                    <div class="nota-fiscal-empresa">

                        <h2>GEEKIES</h2>

                    </div>

                    <div class="nota-fiscal-identificacao">

                        <strong>NOTA FISCAL</strong>

                    </div>

                </header>

                <div class="nota-fiscal-marca">

                    DOCUMENTO

                </div>

                <!-- DADOS DA EMISSÃO -->

                <section class="nota-fiscal-secao">

                    <h3>Dados da emissão</h3>

                    <div class="nota-fiscal-grid">

                        <div class="nota-fiscal-campo">

                            <span>Número do documento</span>

                            <strong>

                                <?= escaparNota($numeroNota) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Data de emissão</span>

                            <strong>

                                <?= escaparNota(
                                    dataNota($dataEmissao)
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Pedido de referência</span>

                            <strong>

                                #<?= escaparNota($numeroPedido) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Natureza da operação</span>

                            <strong>

                                Venda de produto

                            </strong>

                        </div>

                    </div>

                </section>

                <!-- DADOS DO CLIENTE -->

                <section class="nota-fiscal-secao">

                    <h3>Dados do destinatário</h3>

                    <div class="nota-fiscal-grid">

                        <div class="nota-fiscal-campo">

                            <span>Nome do cliente</span>

                            <strong>

                                <?= escaparNota(
                                    $pedido['cliente_nome']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>E-mail</span>

                            <strong>

                                <?= escaparNota(
                                    $pedido['cliente_email']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Telefone</span>

                            <strong>

                                <?= escaparNota(
                                    $pedido['telefone']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Endereço de entrega</span>

                            <strong>

                                <?= escaparNota(
                                    $endereco['endereco']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Cidade</span>

                            <strong>

                                <?= escaparNota(
                                    $endereco['cidade']
                                    ?? 'Não informada'
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>CEP</span>

                            <strong>

                                <?= escaparNota(
                                    $endereco['cep']
                                    ?? 'Não informado'
                                ) ?>

                            </strong>

                        </div>

                    </div>

                </section>

                <!-- PRODUTOS ADQUIRIDOS -->

                <section class="nota-fiscal-secao">

                    <h3>Dados dos produtos</h3>

                    <?php if (empty($itens)): ?>

                        <p>Nenhum produto encontrado.</p>

                    <?php else: ?>

                        <div class="nota-fiscal-tabela-container">

                            <table class="nota-fiscal-tabela">

                                <thead>

                                    <tr>

                                        <th>Código</th>

                                        <th>Descrição do produto</th>

                                        <th>Qtd.</th>

                                        <th>Valor unitário</th>

                                        <th>Valor total</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($itens as $item): ?>

                                        <?php

                                        $codigoProduto = (int) (
                                            $item['id_produto'] ?? 0
                                        );

                                        $nomeProduto =
                                            $item['produto_nome']
                                            ?? 'Produto';

                                        $quantidade = (int) (
                                            $item['quantidade'] ?? 0
                                        );

                                        $precoUnitario =
                                            $item['preco_unitario']
                                            ?? 0;

                                        $subtotal =
                                            $item['subtotal']
                                            ?? (
                                                $quantidade *
                                                $precoUnitario
                                            );

                                        ?>

                                        <tr>

                                            <td>

                                                <?= $codigoProduto ?>

                                            </td>

                                            <td>

                                                <?= escaparNota(
                                                    $nomeProduto
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= $quantidade ?>

                                            </td>

                                            <td>

                                                <?= moedaNota(
                                                    $precoUnitario
                                                ) ?>

                                            </td>

                                            <td>

                                                <?= moedaNota(
                                                    $subtotal
                                                ) ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- INFORMAÇÕES DO PAGAMENTO -->

                <section class="nota-fiscal-secao">

                    <h3>Dados do pagamento</h3>

                    <div class="nota-fiscal-grid">

                        <div class="nota-fiscal-campo">

                            <span>Forma de pagamento</span>

                            <strong>

                                <?= escaparNota($nomePagamento) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Situação</span>

                            <strong>Pagamento aprovado</strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Data do pagamento</span>

                            <strong>

                                <?= escaparNota(
                                    dataNota(
                                        $pagamento['data_pagamento']
                                        ?? null
                                    )
                                ) ?>

                            </strong>

                        </div>

                        <div class="nota-fiscal-campo">

                            <span>Valor do pagamento</span>

                            <strong>

                                <?= moedaNota(
                                    $pagamento['valor'] ?? 0
                                ) ?>

                            </strong>

                        </div>

                    </div>

                </section>

                <!-- VALOR TOTAL -->

                <div class="nota-fiscal-total">

                    <span>VALOR TOTAL DO PEDIDO</span>

                    <strong>

                        <?= moedaNota($valorTotal) ?>

                    </strong>

                </div>

                <div class="nota-fiscal-rodape-documento">

                    — GEEKIES —

                </div>

            </article>

            <!-- ORIENTAÇÃO PARA IMPRESSÃO -->

            <div class="nota-fiscal-impressao">
                
                <div>

                    <strong>Imprimir ou salvar documento</strong>

                    <p>

                        Pressione Ctrl + P no navegador
                        para imprimir ou salvar como PDF.

                    </p>

                </div>

            </div>

            <!-- BOTÕES DE NAVEGAÇÃO -->

            <div class="nota-fiscal-acoes">

                <?php if ($modoAdmin): ?>

                    <a
                        class="nota-fiscal-botao-secundario"
                        href="<?= escaparNota(
                            $urlVendas . '&id=' . $idPedido
                        ) ?>">

                        Voltar aos detalhes

                    </a>

                    <a
                        class="nota-fiscal-botao"
                        href="<?= escaparNota($urlVendas) ?>">

                        Voltar às vendas

                    </a>

                <?php else: ?>

                    <a
                        class="nota-fiscal-botao-secundario"
                        href="index.php?controller=pedido&action=detalhesPedido&id=<?= $idPedido ?>">

                        Voltar aos detalhes

                    </a>

                    <a
                        class="nota-fiscal-botao"
                        href="index.php?controller=pedido&action=meusPedidos">

                        Meus pedidos

                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

    <?php if (!$modoAdmin): ?>

        <?php require __DIR__ . '/footer.php'; ?>

    <?php endif; ?>

</body>

</html>