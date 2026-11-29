<?php

$categorias = $categorias ?? [];
$busca = $busca ?? '';
$categoriaId = $categoriaId ?? 0;
$somenteOfertas = $somenteOfertas ?? false;

// Carrega as categorias quando necessário
if (empty($categorias)) {

    require_once __DIR__ .
        '/../../models/Categoria.php';

    try {

        $categoriaModel = new Categoria();

        $categorias =
            $categoriaModel->listarTodas();

    } catch (PDOException $e) {

        error_log(
            'Erro ao carregar categorias: ' .
            $e->getMessage()
        );

        $categorias = [];
    }
}

// Verifica se existe um cliente autenticado
$clienteLogado =
    ($_SESSION['perfil'] ?? '') === 'cliente' &&
    !empty($_SESSION['usuario_id']) &&
    !empty($_SESSION['cliente_id']);

// Nome do cliente
$nomeUsuario = $clienteLogado
    ? ($_SESSION['usuario_nome'] ?? 'Cliente')
    : '';

// Quantidade de produtos no carrinho
$quantidadeCarrinho = 0;

// Token de segurança do logout
$csrfLogout = '';

if ($clienteLogado) {

    // Gera o token de segurança
    if (
        empty($_SESSION['loja_auth_csrf']) ||
        !is_string($_SESSION['loja_auth_csrf'])
    ) {

        $_SESSION['loja_auth_csrf'] =
            bin2hex(random_bytes(32));
    }

    $csrfLogout =
        $_SESSION['loja_auth_csrf'];

    // Carrega o model do carrinho
    require_once __DIR__ .
        '/../../models/Carrinho.php';

    try {

        $carrinhoModel = new Carrinho();

        $quantidadeCarrinho =
            $carrinhoModel->quantidadeTotal(
                (int) $_SESSION['cliente_id']
            );

    } catch (Throwable $e) {

        error_log(
            'Erro ao consultar carrinho: ' .
            $e->getMessage()
        );

        $quantidadeCarrinho = null;
    }
}

// Protege os textos exibidos
function escaparHeaderLoja($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Gera os endereços do catálogo
function enderecoHeaderLoja(
    array $parametros = []
): string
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

// Identifica a página atual
$controllerAtual =
    $_GET['controller'] ?? 'loja';

$acaoAtual =
    $_GET['action'] ?? 'index';

// Identifica as páginas de Meus pedidos
$paginaPedidos =
    $controllerAtual === 'pedido' &&
    in_array(
        $acaoAtual,
        [
            'meusPedidos',
            'detalhesPedido',
            'notaFiscal'
        ],
        true
    );

?>

<header class="loja-header">

    <div class="loja-header-conteudo">

        <!-- Logo da loja -->

        <a
            class="loja-logo-link"
            href="index.php?controller=loja&action=index">

            <img
                class="loja-logo"
                src="public/assets/img/logo-geekies.png"
                alt="Loja Geekies">

        </a>

        <!-- Barra de pesquisa -->

        <form
            class="loja-pesquisa"
            method="GET"
            action="index.php">

            <input
                type="hidden"
                name="controller"
                value="loja">

            <input
                type="hidden"
                name="action"
                value="index">

            <input
                type="search"
                name="busca"
                placeholder="O que você está procurando?"
                maxlength="150"
                aria-label="Pesquisar produtos"
                value="<?= escaparHeaderLoja($busca) ?>">

            <button
                type="submit"
                aria-label="Pesquisar">

                <svg viewBox="0 0 24 24"
                     width="21"
                     height="21"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <circle cx="11"
                            cy="11"
                            r="7"/>

                    <path d="M16 16 L21 21"/>

                </svg>

            </button>

        </form>

        <!-- Navegação principal -->

        <nav class="loja-nav">

            <!-- Catálogo -->

            <a href="index.php?controller=loja&action=index">

                    <rect x="3"
                          y="3"
                          width="7"
                          height="7"
                          rx="1"/>

                    <rect x="14"
                          y="3"
                          width="7"
                          height="7"
                          rx="1"/>

                    <rect x="3"
                          y="14"
                          width="7"
                          height="7"
                          rx="1"/>

                    <rect x="14"
                          y="14"
                          width="7"
                          height="7"
                          rx="1"/>

                </svg>

                Catálogo

            </a>

            <!-- Carrinho de compras -->

            <a
                class="loja-carrinho-link"
                href="index.php?controller=carrinho&action=index"
                <?= $controllerAtual === 'carrinho'
                    ? 'aria-current="page"'
                    : '' ?>>

                    <path d="M2 3 H5 L8 16 H19 L22 7 H6"/>

                    <circle cx="9"
                            cy="21"
                            r="1"/>

                    <circle cx="18"
                            cy="21"
                            r="1"/>

                </svg>

                Carrinho

                <?php if ($quantidadeCarrinho !== null): ?>

                    <span class="loja-carrinho-contagem">

                        (<?= (int) $quantidadeCarrinho ?>)

                    </span>

                <?php endif; ?>

            </a>

            <!-- Meus pedidos -->

            <a
                class="loja-pedidos-link"
                href="index.php?controller=pedido&action=meusPedidos"
                <?= $paginaPedidos
                    ? 'aria-current="page"'
                    : '' ?>>

                    <rect x="5"
                          y="3"
                          width="14"
                          height="18"
                          rx="2"/>

                    <path d="M9 8 H15"/>

                    <path d="M9 12 H15"/>

                    <path d="M9 16 H13"/>

                </svg>

                Meus pedidos

            </a>

            <?php if ($clienteLogado): ?>

                <!-- Cliente autenticado -->

                <span class="loja-cliente">

                    Olá,
                    <?= escaparHeaderLoja($nomeUsuario) ?>!

                </span>

                <!-- Encerrar sessão -->

                <form
                    class="loja-logout-form"
                    method="POST"
                    action="index.php?controller=usuario&action=logout">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= escaparHeaderLoja(
                            $csrfLogout
                        ) ?>">

                    <button
                        class="loja-sair"
                        type="submit"
                        title="Encerrar sessão">


                            <path d="M10 17 L15 12 L10 7"/>

                            <path d="M15 12 H3"/>

                            <path d="M14 3 H19 A2 2 0 0 1 21 5 V19 A2 2 0 0 1 19 21 H14"/>

                        </svg>

                        Sair

                    </button>

                </form>

            <?php else: ?>

                <!-- Visitante -->

                <a
                    class="loja-entrar"
                    href="index.php?controller=usuario&action=form">

                        <circle cx="12"
                                cy="7"
                                r="4"/>

                        <path d="M4 21 V19 A8 8 0 0 1 20 19 V21"/>

                    </svg>

                    Entrar

                </a>

            <?php endif; ?>

        </nav>

    </div>

    <!-- Barra de categorias -->

    <nav class="loja-categorias">

        <div class="loja-categorias-conteudo">

            <!-- Todos os produtos -->

            <a
                href="<?= escaparHeaderLoja(
                    enderecoHeaderLoja()
                ) ?>"
                class="<?= (
                    (int) $categoriaId === 0 &&
                    !$somenteOfertas &&
                    $busca === '' &&
                    $controllerAtual === 'loja' &&
                    $acaoAtual === 'index'
                ) ? 'categoria-ativa' : '' ?>">

                Todos

            </a>

            <!-- Categorias cadastradas no banco -->

            <?php foreach ($categorias as $categoria): ?>

                <?php

                $idCategoria =
                    (int) $categoria['id_categoria'];

                $categoriaAtiva =
                    (int) $categoriaId === $idCategoria &&
                    !$somenteOfertas &&
                    $controllerAtual === 'loja' &&
                    $acaoAtual === 'index';

                ?>

                <a
                    href="<?= escaparHeaderLoja(
                        enderecoHeaderLoja([
                            'categoria' => $idCategoria
                        ])
                    ) ?>"
                    class="<?= $categoriaAtiva
                        ? 'categoria-ativa'
                        : '' ?>">

                    <?= escaparHeaderLoja(
                        $categoria['nome']
                    ) ?>

                </a>

            <?php endforeach; ?>

            <!-- Produtos em oferta -->

            <a
                href="<?= escaparHeaderLoja(
                    enderecoHeaderLoja([
                        'ofertas' => 1
                    ])
                ) ?>"
                class="categoria-ofertas <?= (
                    $somenteOfertas &&
                    $controllerAtual === 'loja' &&
                    $acaoAtual === 'index'
                ) ? 'categoria-ativa' : '' ?>">

                Ofertas

            </a>

        </div>

    </nav>

</header>