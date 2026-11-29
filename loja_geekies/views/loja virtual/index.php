<?php

$produtos = $produtos ?? [];
$categorias = $categorias ?? [];

$clienteLogado = $clienteLogado ?? false;
$nomeUsuario = $nomeUsuario ?? '';

$busca = $busca ?? '';
$categoriaId = $categoriaId ?? 0;
$categoriaSelecionada = $categoriaSelecionada ?? '';
$somenteOfertas = $somenteOfertas ?? false;

// Protege os textos exibidos
function escaparLoja($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Localiza as imagens cadastradas no painel
function imagemProdutoLoja(int $idProduto): string
{
    $pasta = __DIR__ .
        '/../../public/uploads/produtos/';

    $url = 'public/uploads/produtos/';

    foreach (['jpg', 'png', 'webp'] as $ext) {

        $arquivo = $idProduto . '.' . $ext;

        if (is_file($pasta . $arquivo)) {

            return $url . $arquivo;
        }
    }

    return 'public/assets/img/produto_sem_foto.png';
}

// Formata valores monetários
function moedaLoja($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

// Monta os endereços dos filtros
function urlLoja(array $parametros = []): string
{
    return 'index.php?' . http_build_query(
        array_merge(
            [
                'controller' => 'loja',
                'action' => 'index'
            ],
            $parametros
        )
    );
}

// Monta o endereço da página individual
function urlProdutoLoja(int $idProduto): string
{
    return urlLoja([
        'action' => 'detalhes',
        'id' => $idProduto
    ]);
}

// Identifica a página inicial sem filtros
$paginaInicial =
    $busca === '' &&
    $categoriaId === 0 &&
    !$somenteOfertas;

// Define o título do catálogo
$tituloCatalogo = 'Explore nosso catálogo';

if ($busca !== '') {

    $tituloCatalogo = 'Resultados da pesquisa';

} elseif ($somenteOfertas) {

    $tituloCatalogo = 'Ofertas Geekies';

} elseif ($categoriaSelecionada !== '') {

    $tituloCatalogo = $categoriaSelecionada;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=8">

</head>

<body>

    <!-- Cabeçalho compartilhado da loja -->

    <?php require __DIR__ . '/header.php'; ?>

    <!-- Conteúdo principal -->

    <main class="loja-container">

        <!-- Banner exibido somente na página inicial -->

        <?php if ($paginaInicial): ?>

            <section class="loja-banner">

                <div class="loja-banner-texto">

                    <span class="loja-banner-etiqueta">

                        BEM-VINDO À LOJA GEEKIES

                    </span>

                    <h1>
                        Toda aventura começa
                        com uma história...
                    </h1>

                    <p>
                        Explore novos universos através
                        de nossos incriveis e divertidos itens!
                    </p>

                    <div class="loja-banner-acoes">

                        <a href="#catalogo"
                           class="loja-banner-botao">

                            Explorar catálogo

                        </a>

                        <a
                            href="<?= escaparLoja(
                                urlLoja(['ofertas' => 1])
                            ) ?>"
                            class="loja-banner-secundario">

                            Ver ofertas

                        </a>

                    </div>

                </div>

                <div class="loja-banner-arte">

                    <img
                        src="public/assets/img/logo-geekies.png"
                        alt="">

                </div>

            </section>

            <!-- Atalhos de categorias -->

            <section class="loja-atalhos">

                <?php foreach ($categorias as $categoria): ?>

                    <a
                        class="loja-atalho"
                        href="<?= escaparLoja(
                            urlLoja([
                                'categoria' =>
                                    (int) $categoria['id_categoria']
                            ])
                        ) ?>">

                        <strong>

                            <?= escaparLoja(
                                $categoria['nome']
                            ) ?>

                        </strong>

                        <span>Explorar categoria</span>

                    </a>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

        <!-- Catálogo de produtos -->

        <section id="catalogo"
                 class="loja-catalogo">

            <div class="loja-catalogo-topo">

                <div>

                    <span class="loja-catalogo-etiqueta">

                        ENCONTRE SUA PRÓXIMA HISTÓRIA

                    </span>

                    <h2>

                        <?= escaparLoja($tituloCatalogo) ?>

                    </h2>

                    <?php if ($busca !== ''): ?>

                        <p>

                            Resultados para
                            "<?= escaparLoja($busca) ?>"

                        </p>

                    <?php else: ?>

                        <p>

                            Descubra os produtos disponíveis
                            na Geekies.

                        </p>

                    <?php endif; ?>

                </div>

                <span class="loja-contagem">

                    <?= count($produtos) ?> produto(s)

                </span>

            </div>

            <!-- Retorno ao catálogo completo -->

            <?php if (!$paginaInicial): ?>

                <a
                    class="loja-limpar-filtros"
                    href="<?= escaparLoja(urlLoja()) ?>">

                    ← Voltar ao catálogo completo

                </a>

            <?php endif; ?>

            <!-- Mensagem de erro -->

            <?php if (!empty($erro)): ?>

                <div class="loja-mensagem">

                    <?= escaparLoja($erro) ?>

                </div>

            <!-- Nenhum produto encontrado -->

            <?php elseif (empty($produtos)): ?>

                <div class="loja-mensagem">

                    <h3>Nenhum produto encontrado</h3>

                    <p>
                        Tente pesquisar outro nome
                        ou selecionar outra categoria.
                    </p>

                    <a href="<?= escaparLoja(urlLoja()) ?>">

                        Ver todos os produtos

                    </a>

                </div>

            <?php else: ?>

                <!-- Grade de produtos -->

                <div class="loja-produtos">

                    <?php foreach ($produtos as $p): ?>

                        <?php

                        // Preço original

                        $precoOriginal = (float) $p['preco'];

                        // Preço final considerando promoções

                        $precoFinal = (float) (
                            $p['preco_final'] ?? $p['preco']
                        );

                        // Verifica se existe uma oferta válida

                        $emOferta =
                            (int) ($p['em_oferta'] ?? 0) === 1 &&
                            $precoFinal > 0 &&
                            $precoFinal < $precoOriginal;

                        // Calcula o percentual de desconto

                        $desconto = $emOferta
                            ? (int) round(
                                (
                                    ($precoOriginal - $precoFinal)
                                    / $precoOriginal
                                ) * 100
                            )
                            : 0;

                        // Verifica a disponibilidade em estoque

                        $disponivel =
                            (int) ($p['estoque'] ?? 0) > 0;

                        // Endereço da página individual

                        $urlProduto = urlProdutoLoja(
                            (int) $p['id_produto']
                        );

                        ?>

                        <article class="loja-produto">

                            <!-- Imagem clicável -->

                            <a
                                class="loja-produto-link-imagem"
                                href="<?= escaparLoja($urlProduto) ?>"
                                aria-label="Ver detalhes de <?= escaparLoja($p['nome']) ?>">

                                <div class="loja-produto-imagem">

                                    <!-- Etiqueta de desconto -->

                                    <?php if ($emOferta): ?>

                                        <span class="loja-oferta">

                                            -<?= $desconto ?>%

                                        </span>

                                    <?php endif; ?>

                                    <!-- Etiqueta de produto esgotado -->

                                    <?php if (!$disponivel): ?>

                                        <span class="loja-esgotado">

                                            ESGOTADO

                                        </span>

                                    <?php endif; ?>

                                    <!-- Imagem do produto -->

                                    <img
                                        loading="lazy"
                                        src="<?= escaparLoja(
                                            imagemProdutoLoja(
                                                (int) $p['id_produto']
                                            )
                                        ) ?>"
                                        alt="<?= escaparLoja(
                                            $p['nome']
                                        ) ?>">

                                </div>

                            </a>

                            <!-- Informações do produto -->

                            <div class="loja-produto-info">

                                <!-- Categoria -->

                                <span class="loja-categoria">

                                    <?= escaparLoja(
                                        $p['categoria_nome']
                                    ) ?>

                                </span>

                                <!-- Nome -->

                                <h3>

                                    <a href="<?= escaparLoja($urlProduto) ?>">

                                        <?= escaparLoja(
                                            $p['nome']
                                        ) ?>

                                    </a>

                                </h3>

                                <!-- Preços -->

                                <div class="loja-produto-precos">

                                    <?php if ($emOferta): ?>

                                        <span
                                            class="loja-preco-original">

                                            <?= moedaLoja(
                                                $precoOriginal
                                            ) ?>

                                        </span>

                                    <?php endif; ?>

                                    <strong class="loja-preco">

                                        <?= moedaLoja(
                                            $precoFinal
                                        ) ?>

                                    </strong>

                                </div>

                                <!-- Acesso à página individual -->

                                <a
                                    class="loja-ver-detalhes"
                                    href="<?= escaparLoja($urlProduto) ?>">

                                    Ver detalhes

                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <!-- Rodapé compartilhado da loja -->

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>