<?php

$itens = $itens ?? [];
$avisos = $avisos ?? [];

$valorTotal = $valorTotal ?? 0;
$quantidadeTotal = $quantidadeTotal ?? 0;

$erro = $erro ?? null;
$sucesso = $sucesso ?? null;

$csrf = $csrf ?? '';
$podeComprar = $podeComprar ?? false;

// Protege os textos exibidos
function escaparCarrinho($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Formata os valores monetários
function moedaCarrinho($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

// Localiza a imagem do produto
function imagemCarrinho(int $idProduto): string
{
    $pasta = __DIR__ .
        '/../../public/uploads/produtos/';

    foreach (['jpg', 'png', 'webp'] as $ext) {

        $arquivo = $idProduto . '.' . $ext;

        if (is_file($pasta . $arquivo)) {

            return 'public/uploads/produtos/' .
                $arquivo;
        }
    }

    return 'public/assets/img/produto_sem_foto.png';
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Meu carrinho - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=6">

</head>

<body class="pagina-carrinho-loja">

    <!-- Cabeçalho compartilhado -->

    <?php require __DIR__ . '/header.php'; ?>

    <main class="carrinho-container">

        <!-- Caminho de navegação -->

        <nav class="carrinho-caminho">

            <a href="index.php?controller=loja&action=index">

                Início

            </a>

            <span>/</span>

            <span>Meu carrinho</span>

        </nav>

        <!-- Título da página -->

        <div class="carrinho-titulo">

            <div>

                <span class="carrinho-etiqueta">

                    SUA PRÓXIMA AVENTURA

                </span>

                <h1>Meu carrinho</h1>

                <p>
                    Confira os produtos escolhidos
                    antes de finalizar sua compra.
                </p>

            </div>

            <span class="carrinho-contagem">

                <?= (int) $quantidadeTotal ?>

                unidade(s)

            </span>

        </div>

        <!-- Mensagem de sucesso -->

        <?php if (!empty($sucesso)): ?>

            <div class="carrinho-mensagem carrinho-sucesso"
                 role="status">

                <?= escaparCarrinho($sucesso) ?>

            </div>

        <?php endif; ?>

        <!-- Mensagem de erro -->

        <?php if (!empty($erro)): ?>

            <div class="carrinho-mensagem carrinho-erro"
                 role="alert">

                <?= escaparCarrinho($erro) ?>

            </div>

        <?php endif; ?>

        <!-- Avisos de disponibilidade -->

        <?php if (!empty($avisos)): ?>

            <div class="carrinho-mensagem carrinho-alerta"
                 role="alert">

                <strong>Atenção!</strong>

                <ul>

                    <?php foreach ($avisos as $aviso): ?>

                        <li>

                            <?= escaparCarrinho($aviso) ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- Carrinho vazio -->

        <?php if (empty($itens)): ?>

            <section class="carrinho-vazio">

                <?php if (!empty($erro)): ?>

                    <h2>
                        Não foi possível exibir
                        seu carrinho.
                    </h2>

                    <p>
                        Tente acessar novamente.
                    </p>

                    <a
                        class="carrinho-botao"
                        href="index.php?controller=carrinho&action=index">

                        Tentar novamente

                    </a>

                <?php else: ?>

                    <h2>Seu carrinho está vazio!</h2>

                    <p>
                        Que tal explorar nosso catálogo
                        e encontrar sua próxima história?
                    </p>

                    <a
                        class="carrinho-botao"
                        href="index.php?controller=loja&action=index">

                        Explorar catálogo

                    </a>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <!-- Carrinho com produtos -->

            <div class="carrinho-grid">

                <!-- Lista de produtos -->

                <section class="carrinho-lista">

                    <div class="carrinho-lista-topo">

                        <h2>Produtos adicionados</h2>

                        <span>

                            <?= count($itens) ?>

                            produto(s)

                        </span>

                    </div>

                    <?php foreach ($itens as $item): ?>

                        <?php

                        $idItem =
                            (int) $item['id_item_carrinho'];

                        $idProduto =
                            (int) $item['id_produto'];

                        $quantidade =
                            (int) $item['quantidade'];

                        $estoque = max(
                            0,
                            (int) $item['estoque']
                        );

                        $precoOriginal =
                            (float) $item['preco'];

                        $precoFinal =
                            (float) $item['preco_final'];

                        $subtotal =
                            (float) $item['subtotal'];

                        $emOferta =
                            $precoOriginal > 0 &&
                            $precoFinal < $precoOriginal;

                        $disponivel =
                            (int) $item['ativo'] === 1 &&
                            $estoque > 0;

                        $quantidadeValida =
                            $quantidade > 0 &&
                            $quantidade <= $estoque;

                        $urlProduto =
                            'index.php?controller=loja' .
                            '&action=detalhes&id=' .
                            $idProduto;

                        ?>

                        <article class="carrinho-item">

                            <!-- Imagem do produto -->

                            <a
                                class="carrinho-item-imagem"
                                href="<?= escaparCarrinho($urlProduto) ?>">

                                <img
                                    src="<?= escaparCarrinho(
                                        imagemCarrinho($idProduto)
                                    ) ?>"
                                    alt="<?= escaparCarrinho(
                                        $item['nome']
                                    ) ?>">

                            </a>

                            <!-- Informações do produto -->

                            <div class="carrinho-item-info">

                                <span class="carrinho-item-categoria">

                                    <?= escaparCarrinho(
                                        $item['categoria_nome']
                                    ) ?>

                                </span>

                                <h3>

                                    <a href="<?= escaparCarrinho(
                                        $urlProduto
                                    ) ?>">

                                        <?= escaparCarrinho(
                                            $item['nome']
                                        ) ?>

                                    </a>

                                </h3>

                                <!-- Preço unitário -->

                                <div class="carrinho-item-precos">

                                    <?php if ($emOferta): ?>

                                        <span class="carrinho-preco-original">

                                            <?= moedaCarrinho(
                                                $precoOriginal
                                            ) ?>

                                        </span>

                                    <?php endif; ?>

                                    <strong class="carrinho-preco-unitario">

                                        <?= moedaCarrinho(
                                            $precoFinal
                                        ) ?>

                                    </strong>

                                    <small>por unidade</small>

                                </div>

                                <!-- Disponibilidade -->

                                <?php if (!$disponivel): ?>

                                    <span class="carrinho-indisponivel">

                                        Produto indisponível

                                    </span>

                                <?php elseif (!$quantidadeValida): ?>

                                    <span class="carrinho-indisponivel">

                                        Apenas <?= $estoque ?>
                                        unidade(s) disponível(is).

                                    </span>

                                <?php else: ?>

                                    <span class="carrinho-disponivel">

                                        Disponível em estoque

                                    </span>

                                <?php endif; ?>

                                <!-- Controles de quantidade -->

                                <div class="carrinho-item-acoes">

                                    <?php if ($disponivel): ?>

                                        <div class="carrinho-controle-quantidade">

                                            <!-- Diminuir quantidade -->

                                            <form
                                                method="POST"
                                                action="index.php?controller=carrinho&action=atualizar">

                                                <input
                                                    type="hidden"
                                                    name="csrf"
                                                    value="<?= escaparCarrinho($csrf) ?>">

                                                <input
                                                    type="hidden"
                                                    name="id_item_carrinho"
                                                    value="<?= $idItem ?>">

                                                <input
                                                    type="hidden"
                                                    name="quantidade"
                                                    value="<?= max(
                                                        1,
                                                        min(
                                                            $quantidade - 1,
                                                            $estoque
                                                        )
                                                    ) ?>">

                                                <button
                                                    type="submit"
                                                    class="carrinho-quantidade-botao"
                                                    aria-label="Diminuir quantidade"
                                                    <?= $quantidade <= 1
                                                        ? 'disabled'
                                                        : '' ?>>

                                                    −

                                                </button>

                                            </form>

                                            <!-- Quantidade atual -->

                                            <span class="carrinho-quantidade-valor">

                                                <?= $quantidade ?>

                                            </span>

                                            <!-- Aumentar quantidade -->

                                            <form
                                                method="POST"
                                                action="index.php?controller=carrinho&action=atualizar">

                                                <input
                                                    type="hidden"
                                                    name="csrf"
                                                    value="<?= escaparCarrinho($csrf) ?>">

                                                <input
                                                    type="hidden"
                                                    name="id_item_carrinho"
                                                    value="<?= $idItem ?>">

                                                <input
                                                    type="hidden"
                                                    name="quantidade"
                                                    value="<?= $quantidade + 1 ?>">

                                                <button
                                                    type="submit"
                                                    class="carrinho-quantidade-botao"
                                                    aria-label="Aumentar quantidade"
                                                    <?= $quantidade >= $estoque
                                                        ? 'disabled'
                                                        : '' ?>>

                                                    +

                                                </button>

                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span class="carrinho-quantidade-valor">

                                            <?= $quantidade ?>
                                            unidade(s)

                                        </span>

                                    <?php endif; ?>

                                    <!-- Remover produto -->

                                    <form
                                        method="POST"
                                        action="index.php?controller=carrinho&action=remover">

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= escaparCarrinho($csrf) ?>">

                                        <input
                                            type="hidden"
                                            name="id_item_carrinho"
                                            value="<?= $idItem ?>">

                                        <button
                                            class="carrinho-remover"
                                            type="submit">

                                            <svg viewBox="0 0 24 24"
                                                 width="17"
                                                 height="17"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8"
                                                 stroke-linecap="round"
                                                 stroke-linejoin="round"
                                                 aria-hidden="true">

                                                <path d="M3 6 H21"/>

                                                <path d="M5 6 L6 21 H18 L19 6"/>

                                                <path d="M9 6 V3 H15 V6"/>

                                                <path d="M10 10 V17"/>

                                                <path d="M14 10 V17"/>

                                            </svg>

                                            Remover

                                        </button>

                                    </form>

                                </div>

                            </div>

                            <!-- Subtotal do produto -->

                            <div class="carrinho-item-subtotal">

                                <span>Subtotal</span>

                                <strong>

                                    <?= moedaCarrinho($subtotal) ?>

                                </strong>

                            </div>

                        </article>

                    <?php endforeach; ?>

                    <!-- Ações gerais do carrinho -->

                    <div class="carrinho-lista-rodape">

                        <a
                            class="carrinho-continuar"
                            href="index.php?controller=loja&action=index">

                            ← Continuar comprando

                        </a>

                        <!-- Confirmação sem JavaScript -->

                        <details class="carrinho-limpar">

                            <summary>

                                Esvaziar carrinho

                            </summary>

                            <div class="carrinho-confirmacao">

                                <p>
                                    Deseja remover todos
                                    os produtos do carrinho?
                                </p>

                                <form
                                    method="POST"
                                    action="index.php?controller=carrinho&action=limpar">

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= escaparCarrinho($csrf) ?>">

                                    <button
                                        type="submit"
                                        class="carrinho-confirmar-limpeza">

                                        Sim, esvaziar

                                    </button>

                                </form>

                            </div>

                        </details>

                    </div>

                </section>

                <!-- Resumo da compra -->

                <aside class="carrinho-resumo">

                    <h2>Resumo da compra</h2>

                    <div class="carrinho-resumo-linha">

                        <span>Produtos diferentes</span>

                        <strong>

                            <?= count($itens) ?>

                        </strong>

                    </div>

                    <div class="carrinho-resumo-linha">

                        <span>Quantidade total</span>

                        <strong>

                            <?= (int) $quantidadeTotal ?>

                        </strong>

                    </div>

                    <div class="carrinho-resumo-linha">

                        <span>Subtotal</span>

                        <strong>

                            <?= moedaCarrinho($valorTotal) ?>

                        </strong>

                    </div>

                    <div class="carrinho-resumo-divisor"></div>

                    <div class="carrinho-resumo-total">

                        <span>Total da compra</span>

                        <strong>

                            <?= moedaCarrinho($valorTotal) ?>

                        </strong>

                    </div>

                    <!-- Finalização da compra -->

                    <?php if ($podeComprar): ?>

                        <a
                            class="carrinho-finalizar"
                            href="index.php?controller=pedido&action=checkout&modo=carrinho">

                            Finalizar compra

                            <span aria-hidden="true">→</span>

                        </a>

                    <?php else: ?>

                        <button
                            class="carrinho-finalizar"
                            type="button"
                            disabled>

                            Finalizar compra

                            <span aria-hidden="true">→</span>

                        </button>

                        <p class="carrinho-resumo-aviso">

                            Verifique os produtos do
                            carrinho antes de prosseguir.

                        </p>

                    <?php endif; ?>

                </aside>

            </div>

        <?php endif; ?>

    </main>

    <!-- Rodapé compartilhado -->

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>