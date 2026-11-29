<?php

$nomeUser = $_SESSION['usuario_nome'] ?? 'Administrador';

$relatorio = $relatorio ?? null;

$dias = $dias ?? 30;

$erro = $erro ?? null;

// Protege os textos exibidos
function escaparRelatorio($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Formata os valores monetários
function moedaRelatorio($valor): string
{
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
}

// Formata as datas
function dataRelatorio(string $data): string
{
    return date('d/m/Y', strtotime($data));
}

// Nomes das situações dos pedidos
$statusNomes = [
    'pendente' => 'Pendentes',
    'pago' => 'Pagos',
    'enviado' => 'Enviados',
    'entregue' => 'Entregues',
    'cancelado' => 'Cancelados'
];

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Relatórios - Portal Geek</title>

    <link rel="stylesheet"
      href="public/assets/css/style.css?v=20261128-11">

</head>

<body class="pagina-produtos pagina-relatorio">

    <!-- Cabeçalho padronizado -->

<header class="header admin-header">

    <div class="container header-inner">

        <div class="cabecaproduto">

            <strong>Portal Geek</strong>

            <span class="badge">
                Relatórios
            </span>

        </div>

        <div class="user">

            <span style="color:#171717;">
                Olá,
            </span>

            <strong>
                <?= escaparRelatorio($nomeUser) ?>
            </strong>

            <span class="admin-separador">|</span>

            <a
                href="index.php?controller=auth&action=dashboard"
                style="color:#171717; text-decoration:none;">

                Início

            </a>

            <span class="admin-separador">•</span>

            <a
                href="index.php?controller=auth&action=logout"
                style="color:#171717; text-decoration:none;">

                Sair

            </a>

        </div>

    </div>

</header>

    <!-- Conteúdo principal -->
    <main class="relatorio-container">

        <!-- Cabeçalho do relatório -->
        <section class="relatorio-card">

            <div class="relatorio-topo">

                <div>

                    <h2>Relatórios da Loja</h2>

                    <p class="relatorio-descricao">
                        Acompanhe os resultados e as operações
                        da Loja Geekies.
                    </p>

                </div>

                <!-- Filtro por período -->
                <form method="GET"
                      action="index.php"
                      class="relatorio-filtro">

                    <input type="hidden"
                           name="controller"
                           value="auth">

                    <input type="hidden"
                           name="action"
                           value="relatorio">

                    <div>

                        <label for="periodo">
                            Período analisado
                        </label>

                        <select name="periodo" id="periodo">

                            <option value="7"
                                <?= $dias === 7
                                    ? 'selected'
                                    : '' ?>>

                                Últimos 7 dias

                            </option>

                            <option value="30"
                                <?= $dias === 30
                                    ? 'selected'
                                    : '' ?>>

                                Últimos 30 dias

                            </option>

                            <option value="90"
                                <?= $dias === 90
                                    ? 'selected'
                                    : '' ?>>

                                Últimos 90 dias

                            </option>

                        </select>

                    </div>

                    <button type="submit"
                            class="relatorio-botao">

                        Filtrar

                    </button>

                </form>

            </div>

            <!-- Mensagem de erro -->
            <?php if (!empty($erro)): ?>

                <div class="relatorio-erro" role="alert">

                    <?= escaparRelatorio($erro) ?>

                </div>

            <?php endif; ?>

            <?php if ($relatorio !== null): ?>

                <!-- Período selecionado -->
                <p class="relatorio-periodo">

                    Período:

                    <strong>

                        <?= dataRelatorio(
                            $relatorio['inicio']
                        ) ?>

                        até

                        <?= dataRelatorio(
                            $relatorio['fim']
                        ) ?>

                    </strong>

                </p>

                <!-- Indicadores -->
                <div class="relatorio-indicadores">

                    <div class="relatorio-indicador">

                        <span>Faturamento</span>

                        <strong>

                            <?= moedaRelatorio(
                                $relatorio['faturamento']
                            ) ?>

                        </strong>

                        <small>No período</small>

                    </div>

                    <div class="relatorio-indicador">

                        <span>Pedidos realizados</span>

                        <strong>

                            <?= (int)
                                $relatorio['total_pedidos'] ?>

                        </strong>

                        <small>No período</small>

                    </div>

                    <div class="relatorio-indicador">

                        <span>Unidades vendidas</span>

                        <strong>

                            <?= (int)
                                $relatorio['unidades_vendidas'] ?>

                        </strong>

                        <small>No período</small>

                    </div>

                    <div class="relatorio-indicador">

                        <span>Clientes cadastrados</span>

                        <strong>

                            <?= (int)
                                $relatorio['total_clientes'] ?>

                        </strong>

                        <small>Total atual</small>

                    </div>

                    <div class="relatorio-indicador">

                        <span>Produtos cadastrados</span>

                        <strong>

                            <?= (int)
                                $relatorio['total_produtos'] ?>

                        </strong>

                        <small>Total atual</small>

                    </div>

                </div>

            <?php endif; ?>

        </section>

        <?php if ($relatorio !== null): ?>

            <!-- Produtos mais vendidos -->
            <section class="relatorio-card">

                <h2>Produtos mais vendidos</h2>

                <p class="relatorio-descricao">

                    Os cinco produtos com maior quantidade
                    de unidades vendidas no período.

                </p>

                <div class="relatorio-tabela-wrapper">

                    <table class="relatorio-tabela">

                        <thead>

                            <tr>

                                <th>Posição</th>

                                <th>Produto</th>

                                <th>Unidades vendidas</th>

                                <th>Faturamento</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (
                                empty($relatorio['mais_vendidos'])
                            ): ?>

                                <tr>

                                    <td colspan="4"
                                        class="relatorio-vazio">

                                        Nenhuma venda registrada
                                        neste período.

                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach (
                                    $relatorio['mais_vendidos']
                                    as $posicao => $produto
                                ): ?>

                                    <tr>

                                        <td>

                                            <?= $posicao + 1 ?>º

                                        </td>

                                        <td>

                                            <?= escaparRelatorio(
                                                $produto['produto_nome']
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= (int)
                                                $produto['total_vendido'] ?>

                                        </td>

                                        <td>

                                            <?= moedaRelatorio(
                                                $produto['faturamento']
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <!-- Resumos administrativos -->
            <div class="relatorio-grid">

                <!-- Situação dos pedidos -->
                <section class="relatorio-card">

                    <h2>Situação dos pedidos</h2>

                    <p class="relatorio-descricao">
                        Pedidos realizados no período selecionado.
                    </p>

                    <div class="relatorio-resumo">

                        <?php foreach (
                            $relatorio['status_pedidos']
                            as $status => $quantidade
                        ): ?>

                            <div class="relatorio-linha">

                                <span>

                                    <?= escaparRelatorio(
                                        $statusNomes[$status]
                                        ?? ucfirst($status)
                                    ) ?>

                                </span>

                                <strong>

                                    <?= (int) $quantidade ?>

                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <a class="relatorio-link"
                       href="index.php?controller=pedido&action=index">

                        Consultar pedidos

                    </a>

                </section>

                <!-- Resumo do estoque -->
                <section class="relatorio-card">

                    <h2>Resumo do estoque</h2>

                    <p class="relatorio-descricao">
                        Situação atual dos produtos ativos.
                    </p>

                    <div class="relatorio-resumo">

                        <div class="relatorio-linha">

                            <span>Produtos ativos</span>

                            <strong>

                                <?= (int)
                                    $relatorio['estoque']['produtos_ativos'] ?>

                            </strong>

                        </div>

                        <div class="relatorio-linha">

                            <span>Estoque baixo</span>

                            <strong class="relatorio-alerta">

                                <?= (int)
                                    $relatorio['estoque']['estoque_baixo'] ?>

                            </strong>

                        </div>

                        <div class="relatorio-linha">

                            <span>Sem estoque</span>

                            <strong class="relatorio-critico">

                                <?= (int)
                                    $relatorio['estoque']['sem_estoque'] ?>

                            </strong>

                        </div>

                    </div>

                    <a class="relatorio-link"
                       href="index.php?controller=estoque&action=index">

                        Consultar estoque

                    </a>

                </section>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>