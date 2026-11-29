<?php

$itens = $itens ?? [];
$valorTotal = $valorTotal ?? 0;
$erro = $erro ?? null;
$csrf = $csrf ?? '';

$endereco = $endereco ?? '';
$cidade = $cidade ?? '';
$cep = $cep ?? '';
$formaPagamento = $formaPagamento ?? 'pix';

// Dados de controle do checkout
$tokenConfirmacao = $tokenConfirmacao ?? '';
$podeConfirmar = $podeConfirmar ?? false;
$modo = $modo ?? 'carrinho';

// Identifica a origem da compra
$compraDireta = $modo === 'direto';

// Define o endereço de retorno
$urlVoltar = $urlVoltar ?? (
    $compraDireta
        ? 'index.php?controller=loja&action=index'
        : 'index.php?controller=carrinho&action=index'
);

// Define o texto do botão Voltar
$textoVoltar = $compraDireta
    ? 'Voltar à loja'
    : 'Voltar ao carrinho';

if ($compraDireta && !empty($idProduto)) {

    $textoVoltar = 'Voltar ao produto';
}

// Verifica se a confirmação está disponível
$podeConfirmar =
    $podeConfirmar &&
    !empty($itens) &&
    !empty($csrf) &&
    !empty($tokenConfirmacao);

function escaparCheckout($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function moedaCheckout($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Finalizar compra - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=8">

</head>

<body class="pagina-checkout-loja">

    <?php require __DIR__ . '/header.php'; ?>

    <main class="checkout-container">

        <!-- CAMINHO DE NAVEGAÇÃO -->

        <nav class="checkout-caminho">

            <a href="index.php?controller=loja&action=index">

                Início

            </a>

            <span>/</span>

            <?php if ($compraDireta): ?>

                <a href="<?= escaparCheckout($urlVoltar) ?>">

                    Compra direta

                </a>

            <?php else: ?>

                <a href="index.php?controller=carrinho&action=index">

                    Carrinho

                </a>

            <?php endif; ?>

            <span>/</span>

            <span>Finalizar compra</span>

        </nav>

        <!-- TÍTULO -->

        <div class="checkout-titulo">

            <h1>Finalizar compra</h1>

            <p>
                Confira os dados do seu pedido
                antes de continuar.
            </p>

        </div>

        <!-- MENSAGEM DE ERRO -->

        <?php if (!empty($erro)): ?>

            <div class="checkout-erro" role="alert">

                <?= escaparCheckout($erro) ?>

            </div>

        <?php endif; ?>

        <!-- CHECKOUT SEM PRODUTOS -->

        <?php if (empty($itens)): ?>

            <section class="checkout-vazio">

                <h2>Nenhum produto para finalizar</h2>

                <?php if ($compraDireta): ?>

                    <p>

                        Volte à loja para selecionar
                        um produto disponível.

                    </p>

                <?php else: ?>

                    <p>

                        Volte ao carrinho para selecionar
                        os produtos da sua compra.

                    </p>

                <?php endif; ?>

                <a
                    class="checkout-botao"
                    href="<?= escaparCheckout($urlVoltar) ?>">

                    <?= escaparCheckout($textoVoltar) ?>

                </a>

            </section>

        <?php else: ?>

            <!-- FORMULÁRIO DO CHECKOUT -->

            <form
                method="POST"
                action="index.php?controller=pedido&action=confirmar"
                class="checkout-form">

                <!-- TOKEN DE SEGURANÇA -->

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= escaparCheckout($csrf) ?>">

                <!-- TOKEN DE CONFIRMAÇÃO DO PEDIDO -->

                <input
                    type="hidden"
                    name="token_confirmacao"
                    value="<?= escaparCheckout(
                        $tokenConfirmacao
                    ) ?>">

                <div class="checkout-grid">

                    <div class="checkout-dados">

                        <!-- ENDEREÇO DE ENTREGA -->

                        <section class="checkout-card">

                            <h2>Endereço de entrega</h2>

                            <p class="checkout-descricao">

                                Informe onde deseja receber
                                seu pedido.

                            </p>

                            <div class="checkout-campo">

                                <label for="endereco">

                                    Endereço completo

                                </label>

                                <input
                                    type="text"
                                    id="endereco"
                                    name="endereco"
                                    maxlength="255"
                                    placeholder="Rua, número, bairro e complemento"
                                    value="<?= escaparCheckout(
                                        $endereco
                                    ) ?>"
                                    required>

                            </div>

                            <div class="checkout-campos-linha">

                                <div class="checkout-campo">

                                    <label for="cidade">

                                        Cidade

                                    </label>

                                    <input
                                        type="text"
                                        id="cidade"
                                        name="cidade"
                                        maxlength="100"
                                        placeholder="Sua cidade"
                                        value="<?= escaparCheckout(
                                            $cidade
                                        ) ?>"
                                        required>

                                </div>

                                <div class="checkout-campo">

                                    <label for="cep">

                                        CEP

                                    </label>

                                    <input
                                        type="text"
                                        id="cep"
                                        name="cep"
                                        maxlength="9"
                                        inputmode="numeric"
                                        pattern="[0-9]{5}-?[0-9]{3}"
                                        placeholder="00000-000"
                                        value="<?= escaparCheckout(
                                            $cep
                                        ) ?>"
                                        required>

                                </div>

                            </div>

                        </section>

                        <!-- FORMAS DE PAGAMENTO -->

                        <section class="checkout-card">

                            <h2>Forma de pagamento</h2>

                            <p class="checkout-descricao">

                                Escolha como deseja pagar.

                            </p>

                            <div class="checkout-pagamentos">

                                <!-- PIX -->

                                <label class="checkout-opcao">

                                    <input
                                        type="radio"
                                        name="forma_pagamento"
                                        value="pix"
                                        <?= $formaPagamento === 'pix'
                                            ? 'checked'
                                            : '' ?>
                                        required>

                                    <span>

                                        <img
                                            src="public/assets/img/icone-pix.png"
                                            alt=""
                                            width="40"
                                            height="40"
                                            class="checkout-icone-imagem">

                                    </span>

                                    <span class="checkout-opcao-texto">

                                        <strong>Pix</strong>

                                        <small>

                                            Pagamento por QR Code

                                        </small>

                                    </span>

                                </label>

                                <!-- CARTÃO -->

                                <label class="checkout-opcao">

                                    <input
                                        type="radio"
                                        name="forma_pagamento"
                                        value="cartao"
                                        <?= $formaPagamento === 'cartao'
                                            ? 'checked'
                                            : '' ?>>

                                    <span>

                                        <img
                                            src="public/assets/img/icone-cartao.png"
                                            alt=""
                                            width="40"
                                            height="40"
                                            class="checkout-icone-imagem">

                                    </span>

                                    <span class="checkout-opcao-texto">

                                        <strong>

                                            Cartão de crédito/débito

                                        </strong>

                                        <small>

                                            Pagamento com cartão

                                        </small>

                                    </span>

                                </label>

                                <!-- BOLETO -->

                                <label class="checkout-opcao">

                                    <input
                                        type="radio"
                                        name="forma_pagamento"
                                        value="boleto"
                                        <?= $formaPagamento === 'boleto'
                                            ? 'checked'
                                            : '' ?>>

                                    <span>

                                        <img
                                            src="public/assets/img/icone-boleto.png"
                                            alt=""
                                            width="40"
                                            height="40"
                                            class="checkout-icone-imagem">

                                    </span>

                                    <span class="checkout-opcao-texto">

                                        <strong>Boleto bancário</strong>

                                        <small>

                                            Emissão de boleto

                                        </small>

                                    </span>

                                </label>

                            </div>

                        </section>

                    </div>

                    <!-- RESUMO DO PEDIDO -->

                    <aside class="checkout-resumo">

                        <h2>Resumo do pedido</h2>

                        <div class="checkout-produtos">

                            <?php foreach ($itens as $item): ?>

                                <?php

                                $nomeProduto =
                                    $item['nome']
                                    ?? $item['produto_nome']
                                    ?? 'Produto';

                                $quantidadeItem =
                                    (int) (
                                        $item['quantidade'] ?? 0
                                    );

                                $preco =
                                    $item['preco_final']
                                    ?? $item['preco_unitario']
                                    ?? 0;

                                $subtotal =
                                    $item['subtotal']
                                    ?? (
                                        $quantidadeItem * $preco
                                    );

                                ?>

                                <div class="checkout-produto">

                                    <div class="checkout-produto-info">

                                        <strong>

                                            <?= escaparCheckout(
                                                $nomeProduto
                                            ) ?>

                                        </strong>

                                        <small>

                                            Quantidade:
                                            <?= $quantidadeItem ?>

                                        </small>

                                    </div>

                                    <span class="checkout-produto-preco">

                                        <?= moedaCheckout(
                                            $subtotal
                                        ) ?>

                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="checkout-divisor"></div>

                        <!-- SUBTOTAL -->

                        <div class="checkout-resumo-linha">

                            <span>Subtotal</span>

                            <strong>

                                <?= moedaCheckout(
                                    $valorTotal
                                ) ?>

                            </strong>

                        </div>

                        <!-- ENTREGA -->

                        <div class="checkout-resumo-linha">

                            <span>Entrega</span>

                            <strong>Após a compra</strong>

                        </div>

                        <div class="checkout-divisor"></div>

                        <!-- TOTAL -->

                        <div class="checkout-total">

                            <span>Total</span>

                            <strong>

                                <?= moedaCheckout(
                                    $valorTotal
                                ) ?>

                            </strong>

                        </div>

                        <!-- CONFIRMAR PEDIDO -->

                        <button
                            type="submit"
                            class="checkout-confirmar"
                            <?= !$podeConfirmar
                                ? 'disabled'
                                : '' ?>>

                            Confirmar pedido

                        </button>

                        <?php if (!$podeConfirmar): ?>

                            <p class="checkout-observacao">

                                Não foi possível liberar a
                                confirmação deste pedido.

                                Volte à etapa anterior e
                                verifique os produtos
                                selecionados.

                            </p>

                        <?php endif; ?>

                        <!-- VOLTAR -->

                        <a
                            href="<?= escaparCheckout(
                                $urlVoltar
                            ) ?>"
                            class="checkout-voltar">

                            <?= escaparCheckout(
                                $textoVoltar
                            ) ?>

                        </a>

                    </aside>

                </div>

            </form>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>