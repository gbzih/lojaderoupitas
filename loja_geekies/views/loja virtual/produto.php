<?php

$produto = $produto ?? null;
$recomendados = $recomendados ?? [];
$erro = $erro ?? null;

// Verifica se existe um cliente autenticado
$clienteLogado =
    ($_SESSION['perfil'] ?? '') === 'cliente' &&
    !empty($_SESSION['usuario_id']) &&
    !empty($_SESSION['cliente_id']);

// Token de segurança do carrinho
$csrfCarrinho = '';

if ($clienteLogado) {

    if (
        empty($_SESSION['carrinho_csrf']) ||
        !is_string($_SESSION['carrinho_csrf'])
    ) {

        $_SESSION['carrinho_csrf'] =
            bin2hex(random_bytes(32));
    }

    $csrfCarrinho = $_SESSION['carrinho_csrf'];
}

// Protege os textos exibidos
function escaparDetalhes($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Localiza a imagem do produto
function imagemDetalhes(int $id): string
{
    $pasta = __DIR__ .
        '/../../public/uploads/produtos/';

    foreach (['jpg', 'png', 'webp'] as $ext) {

        $arquivo = $id . '.' . $ext;

        if (is_file($pasta . $arquivo)) {

            return 'public/uploads/produtos/' .
                $arquivo;
        }
    }

    return 'public/assets/img/produto_sem_foto.png';
}

// Formata os valores monetários
function moedaDetalhes($valor): string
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

    <title>

        <?= $produto
            ? escaparDetalhes($produto['nome'])
            : 'Produto indisponível' ?>

        - Loja Geekies

    </title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=6">

</head>

<body class="pagina-detalhes-loja">

    <!-- Cabeçalho compartilhado -->

    <?php require __DIR__ . '/header.php'; ?>

    <main class="detalhes-container">

        <?php if (!$produto || $erro): ?>

            <!-- Produto indisponível -->

            <section class="detalhes-erro">

                <h1>Produto indisponível</h1>

                <p>

                    <?= escaparDetalhes(
                        $erro ??
                        'O produto solicitado não está disponível.'
                    ) ?>

                </p>

                <a
                    class="detalhes-botao"
                    href="index.php?controller=loja&action=index">

                    Voltar ao catálogo

                </a>

            </section>

        <?php else: ?>

            <?php

            $idProduto =
                (int) $produto['id_produto'];

            $precoOriginal =
                (float) $produto['preco'];

            $precoFinal =
                (float) $produto['preco_final'];

            $emOferta =
                $precoOriginal > 0 &&
                $precoFinal < $precoOriginal;

            $desconto = $emOferta
                ? (int) round(
                    (($precoOriginal - $precoFinal) /
                    $precoOriginal) * 100
                )
                : 0;

            $estoque = max(
                0,
                (int) $produto['estoque']
            );

            ?>

            <!-- Caminho de navegação -->

            <nav class="detalhes-caminho">

                <a href="index.php?controller=loja&action=index">

                    Início

                </a>

                <span>/</span>

                <a href="index.php?controller=loja&action=index&categoria=<?= (int) $produto['id_categoria'] ?>">

                    <?= escaparDetalhes(
                        $produto['categoria_nome']
                    ) ?>

                </a>

                <span>/</span>

                <span>

                    <?= escaparDetalhes(
                        $produto['nome']
                    ) ?>

                </span>

            </nav>

            <!-- Card principal -->

            <section class="detalhes-card">

                <div class="detalhes-grid">

                    <!-- Imagem do produto -->

                    <div class="detalhes-imagem">

                        <?php if ($emOferta): ?>

                            <span class="detalhes-oferta">

                                OFERTA

                            </span>

                        <?php endif; ?>

                        <img
                            src="<?= escaparDetalhes(
                                imagemDetalhes($idProduto)
                            ) ?>"
                            alt="<?= escaparDetalhes(
                                $produto['nome']
                            ) ?>">

                    </div>

                    <!-- Informações do produto -->

                    <div class="detalhes-info">

                        <span class="detalhes-categoria">

                            <?= escaparDetalhes(
                                $produto['categoria_nome']
                            ) ?>

                        </span>

                        <h1>

                            <?= escaparDetalhes(
                                $produto['nome']
                            ) ?>

                        </h1>

                        <!-- Preços -->

                        <div class="detalhes-precos">

                            <?php if ($emOferta): ?>

                                <span class="detalhes-preco-original">

                                    <?= moedaDetalhes(
                                        $precoOriginal
                                    ) ?>

                                </span>

                            <?php endif; ?>

                            <div class="detalhes-preco-linha">

                                <strong class="detalhes-preco">

                                    <?= moedaDetalhes(
                                        $precoFinal
                                    ) ?>

                                </strong>

                                <?php if ($emOferta): ?>

                                    <span class="detalhes-desconto">

                                        -<?= $desconto ?>%

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                        <!-- Disponibilidade -->

                        <?php if ($estoque > 0): ?>

                            <span class="detalhes-disponivel">

                                Disponível em estoque

                            </span>

                            <p class="detalhes-unidades">

                                <?= $estoque ?>
                                unidade(s) disponível(is).

                            </p>

                            <?php if ($clienteLogado): ?>

                                <!-- Formulário de compra -->

                                <form
                                    class="detalhes-form"
                                    method="POST"
                                    action="index.php?controller=carrinho&action=adicionar">

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= escaparDetalhes(
                                            $csrfCarrinho
                                        ) ?>">

                                    <input
                                        type="hidden"
                                        name="id_produto"
                                        value="<?= $idProduto ?>">

                                    <!-- Seleção de quantidade -->

                                    <div class="detalhes-quantidade">

                                        <label for="quantidade">

                                            Quantidade

                                        </label>

                                        <input
                                            type="number"
                                            id="quantidade"
                                            name="quantidade"
                                            min="1"
                                            max="<?= $estoque ?>"
                                            step="1"
                                            value="1"
                                            required>

                                    </div>

                                    <!-- Botões de compra -->

                                    <div class="detalhes-acoes">

                                        <!-- Adicionar ao carrinho -->

                                        <button
                                            type="submit"
                                            class="detalhes-botao">

                                            Adicionar ao carrinho

                                        </button>

                                        <!-- Compra direta -->

                                        <button
                                            type="submit"
                                            class="detalhes-botao detalhes-comprar"
                                            formaction="index.php?controller=pedido&action=comprarAgora">

                                            Comprar agora

                                        </button>

                                    </div>

                                    <small class="detalhes-aviso">

                                        Compre diretamente ou
                                        adicione o produto ao
                                        seu carrinho.

                                    </small>

                                </form>

                            <?php else: ?>

                                <!-- Visitante sem autenticação -->

                                <div class="detalhes-quantidade">

                                    <label for="quantidade">

                                        Quantidade

                                    </label>

                                    <input
                                        type="number"
                                        id="quantidade"
                                        min="1"
                                        max="<?= $estoque ?>"
                                        value="1"
                                        disabled>

                                </div>

                                <div class="detalhes-acoes">

                                    <a
                                        class="detalhes-botao"
                                        href="index.php?controller=usuario&action=form">

                                        Adicionar ao carrinho

                                    </a>

                                    <a
                                        class="detalhes-botao detalhes-comprar"
                                        href="index.php?controller=usuario&action=form">

                                        Comprar agora

                                    </a>

                                </div>

                                <small class="detalhes-aviso">

                                    Entre na sua conta para
                                    adicionar produtos ao carrinho
                                    ou realizar uma compra.

                                </small>

                            <?php endif; ?>

                        <?php else: ?>

                            <!-- Produto esgotado -->

                            <span class="detalhes-esgotado">

                                Produto esgotado

                            </span>

                            <p class="detalhes-unidades">

                                Este produto está temporariamente
                                indisponível.

                            </p>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- Descrição completa -->

                <div class="detalhes-descricao">

                    <h2>Sobre o produto</h2>

                    <p>

                        <?php if (!empty($produto['descricao'])): ?>

                            <?= nl2br(
                                escaparDetalhes(
                                    $produto['descricao']
                                )
                            ) ?>

                        <?php else: ?>

                            Este produto ainda não possui
                            uma descrição cadastrada.

                        <?php endif; ?>

                    </p>

                </div>

            </section>

            <!-- Produtos recomendados -->

            <?php if (!empty($recomendados)): ?>

                <section class="detalhes-recomendacoes">

                    <h2>Você também pode gostar</h2>

                    <div class="loja-produtos">

                        <?php foreach ($recomendados as $p): ?>

                            <?php

                            $idRecomendado =
                                (int) $p['id_produto'];

                            $precoOriginalRecomendado =
                                (float) $p['preco'];

                            $precoFinalRecomendado =
                                (float) $p['preco_final'];

                            $ofertaRecomendada =
                                $precoOriginalRecomendado > 0 &&
                                $precoFinalRecomendado <
                                $precoOriginalRecomendado;

                            $urlRecomendado =
                                'index.php?controller=loja' .
                                '&action=detalhes&id=' .
                                $idRecomendado;

                            ?>

                            <article class="loja-produto">

                                <a
                                    class="loja-produto-link-imagem"
                                    href="<?= escaparDetalhes(
                                        $urlRecomendado
                                    ) ?>">

                                    <div class="loja-produto-imagem">

                                        <?php if ($ofertaRecomendada): ?>

                                            <span class="loja-oferta">

                                                OFERTA

                                            </span>

                                        <?php endif; ?>

                                        <img
                                            src="<?= escaparDetalhes(
                                                imagemDetalhes(
                                                    $idRecomendado
                                                )
                                            ) ?>"
                                            alt="<?= escaparDetalhes(
                                                $p['nome']
                                            ) ?>"
                                            loading="lazy">

                                    </div>

                                </a>

                                <div class="loja-produto-info">

                                    <span class="loja-categoria">

                                        <?= escaparDetalhes(
                                            $p['categoria_nome']
                                        ) ?>

                                    </span>

                                    <h3>

                                        <a href="<?= escaparDetalhes(
                                            $urlRecomendado
                                        ) ?>">

                                            <?= escaparDetalhes(
                                                $p['nome']
                                            ) ?>

                                        </a>

                                    </h3>

                                    <div class="loja-produto-precos">

                                        <?php if ($ofertaRecomendada): ?>

                                            <span class="loja-preco-original">

                                                <?= moedaDetalhes(
                                                    $precoOriginalRecomendado
                                                ) ?>

                                            </span>

                                        <?php endif; ?>

                                        <strong class="loja-preco">

                                            <?= moedaDetalhes(
                                                $precoFinalRecomendado
                                            ) ?>

                                        </strong>

                                    </div>

                                    <a
                                        class="detalhes-ver-produto"
                                        href="<?= escaparDetalhes(
                                            $urlRecomendado
                                        ) ?>">

                                        Ver produto

                                    </a>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        <?php endif; ?>

    </main>

    <!-- Rodapé compartilhado -->

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>