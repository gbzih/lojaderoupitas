<?php

$fornecedores = $fornecedores ?? [];
$totalFornecedores = $totalFornecedores ?? 0;
$totalAtivos = $totalAtivos ?? 0;
$totalInativos = $totalInativos ?? 0;
$editar = $editar ?? null;
$busca = $busca ?? '';
$historico = $historico ?? [];
$fornecedorHistorico = $fornecedorHistorico ?? null;

$nomeUser = $_SESSION['usuario_nome'] ?? 'Administrador';

function escaparFornecedor($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatarCnpjFornecedor(string $cnpj): string
{
    if (strlen($cnpj) !== 14) {
        return $cnpj;
    }

    return substr($cnpj, 0, 2) . '.' .
           substr($cnpj, 2, 3) . '.' .
           substr($cnpj, 5, 3) . '/' .
           substr($cnpj, 8, 4) . '-' .
           substr($cnpj, 12, 2);
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <title>Fornecedores - Portal Geek</title>

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <link rel="stylesheet"
          href="public/assets/css/style.css?v=20261128">

</head>

<body class="pagina-produtos pagina-fornecedores">

    <!-- Cabeçalho padronizado -->

    <header class="header admin-header">

        <div class="container header-inner">

            <div class="cabecaproduto">

                <strong>Portal Geek</strong>

                <span class="badge">
                    Fornecedores
                </span>

            </div>

            <div class="user">

                <span style="color:#171717;">
                    Olá,
                </span>

                <strong>
                    <?= escaparFornecedor($nomeUser) ?>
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

    <main class="fornecedores-container">

        <!-- Cadastro e edição -->

        <section class="fornecedores-card"
                 id="formulario-fornecedor">

            <h2>

                <?= $editar
                    ? 'Editar Fornecedor'
                    : 'Cadastrar Fornecedor' ?>

            </h2>

            <p class="fornecedores-descricao">

                Cadastre e gerencie as empresas responsáveis
                pelo fornecimento dos produtos da Loja Geekies.

            </p>

            <!-- Mensagem de erro -->

            <?php if (!empty($erro)): ?>

                <div
                    class="fornecedores-mensagem fornecedores-erro"
                    role="alert">

                    <?= escaparFornecedor($erro) ?>

                </div>

            <?php endif; ?>

            <!-- Mensagem de sucesso -->

            <?php if (!empty($sucesso)): ?>

                <div
                    class="fornecedores-mensagem fornecedores-sucesso"
                    role="status">

                    <?= escaparFornecedor($sucesso) ?>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                action="index.php?controller=fornecedor&action=salvar">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= escaparFornecedor($csrf ?? '') ?>">

                <input
                    type="hidden"
                    name="id_fornecedor"
                    value="<?= (int) ($editar['id_fornecedor'] ?? 0) ?>">

                <div class="fornecedores-form-grid">

                    <!-- Nome -->

                    <div class="fornecedores-campo">

                        <label for="nome">
                            Nome do fornecedor *
                        </label>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            maxlength="150"
                            placeholder="Nome da empresa"
                            value="<?= escaparFornecedor(
                                $editar['nome'] ?? ''
                            ) ?>"
                            required>

                    </div>

                    <!-- CNPJ -->

                    <div class="fornecedores-campo">

                        <label for="cnpj">
                            CNPJ *
                        </label>

                        <input
                            type="text"
                            id="cnpj"
                            name="cnpj"
                            maxlength="18"
                            placeholder="00.000.000/0000-00"
                            value="<?= escaparFornecedor(
                                isset($editar['cnpj'])
                                    ? formatarCnpjFornecedor(
                                        $editar['cnpj']
                                    )
                                    : ''
                            ) ?>"
                            required>

                    </div>

                    <!-- E-mail -->

                    <div class="fornecedores-campo">

                        <label for="email">
                            E-mail
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="100"
                            placeholder="contato@empresa.com.br"
                            value="<?= escaparFornecedor(
                                $editar['email'] ?? ''
                            ) ?>">

                    </div>

                    <!-- Telefone -->

                    <div class="fornecedores-campo">

                        <label for="telefone">
                            Telefone
                        </label>

                        <input
                            type="tel"
                            id="telefone"
                            name="telefone"
                            maxlength="20"
                            placeholder="(00) 00000-0000"
                            value="<?= escaparFornecedor(
                                $editar['telefone'] ?? ''
                            ) ?>">

                    </div>

                </div>

                <p class="fornecedores-observacao">
                    * Campos obrigatórios.
                </p>

                <div class="fornecedores-acoes">

                    <button
                        type="submit"
                        class="fornecedores-botao fornecedores-botao-principal">

                        <?= $editar
                            ? 'Salvar alterações'
                            : 'Cadastrar fornecedor' ?>

                    </button>

                    <a
                        class="fornecedores-botao"
                        href="index.php?controller=fornecedor&action=index">

                        <?= $editar
                            ? 'Cancelar'
                            : 'Limpar' ?>

                    </a>

                </div>

            </form>

        </section>

        <!-- Listagem de fornecedores -->

        <section class="fornecedores-card">

            <div class="fornecedores-lista-topo">

                <h2>Fornecedores Cadastrados</h2>

                <a
                    class="fornecedores-botao fornecedores-botao-principal"
                    href="index.php?controller=fornecedor&action=index#formulario-fornecedor">

                    + Novo fornecedor

                </a>

            </div>

            <!-- Indicadores -->

            <div class="fornecedores-indicadores">

                <div class="fornecedores-indicador">

                    <span>Fornecedores cadastrados</span>

                    <strong>
                        <?= (int) $totalFornecedores ?>
                    </strong>

                </div>

                <div class="fornecedores-indicador">

                    <span>Fornecedores ativos</span>

                    <strong>
                        <?= (int) $totalAtivos ?>
                    </strong>

                </div>

                <div class="fornecedores-indicador">

                    <span>Fornecedores inativos</span>

                    <strong>
                        <?= (int) $totalInativos ?>
                    </strong>

                </div>

            </div>

            <!-- Pesquisa -->

            <form
                method="GET"
                action="index.php"
                class="fornecedores-pesquisa">

                <input
                    type="hidden"
                    name="controller"
                    value="fornecedor">

                <input
                    type="hidden"
                    name="action"
                    value="index">

                <input
                    type="search"
                    name="busca"
                    aria-label="Pesquisar fornecedores"
                    placeholder="Pesquisar por nome, CNPJ, e-mail ou telefone..."
                    value="<?= escaparFornecedor($busca) ?>">

                <button
                    type="submit"
                    class="fornecedores-botao fornecedores-botao-principal">

                    Pesquisar

                </button>

                <?php if ($busca !== ''): ?>

                    <a
                        class="fornecedores-botao"
                        href="index.php?controller=fornecedor&action=index">

                        Limpar pesquisa

                    </a>

                <?php endif; ?>

            </form>

            <!-- Tabela -->

            <div class="fornecedores-tabela-wrapper">

                <table class="fornecedores-tabela">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Fornecedor</th>
                            <th>CNPJ</th>
                            <th>E-mail</th>
                            <th>Telefone</th>
                            <th>Situação</th>
                            <th>Ações</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($fornecedores)): ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="fornecedores-vazio">

                                    <?= $busca !== ''
                                        ? 'Nenhum fornecedor encontrado.'
                                        : 'Nenhum fornecedor cadastrado.' ?>

                                </td>

                            </tr>

                        <?php endif; ?>

                        <?php foreach ($fornecedores as $f): ?>

                            <?php

                            $id = (int) $f['id_fornecedor'];

                            $ativo = (int) $f['ativo'] === 1;

                            ?>

                            <tr>

                                <td>
                                    #<?= $id ?>
                                </td>

                                <td>

                                    <strong>

                                        <?= escaparFornecedor(
                                            $f['nome']
                                        ) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= escaparFornecedor(
                                        formatarCnpjFornecedor(
                                            $f['cnpj']
                                        )
                                    ) ?>

                                </td>

                                <td>

                                    <?= escaparFornecedor(
                                        $f['email'] ?: 'Não informado'
                                    ) ?>

                                </td>

                                <td>

                                    <?= escaparFornecedor(
                                        $f['telefone'] ?: 'Não informado'
                                    ) ?>

                                </td>

                                <td>

                                    <span class="fornecedores-status <?= $ativo
                                        ? 'fornecedores-ativo'
                                        : 'fornecedores-inativo' ?>">

                                        <?= $ativo
                                            ? 'Ativo'
                                            : 'Inativo' ?>

                                    </span>

                                </td>

                                <td>

                                    <div class="fornecedores-acoes-tabela admin-acoes-tabela">

                                        <!-- Editar -->

                                        <a
                                            class="fornecedores-botao"
                                            href="index.php?controller=fornecedor&action=index&id=<?= $id ?>#formulario-fornecedor">

                                            Editar

                                        </a>

                                        <!-- Histórico -->

                                        <a
                                            class="fornecedores-botao"
                                            href="index.php?controller=fornecedor&action=index&historico=<?= $id ?>#historico-fornecedor">

                                            Histórico

                                        </a>

                                        <!-- Ativar ou inativar -->

                                        <form
                                            method="POST"
                                            action="index.php?controller=fornecedor&action=toggle">

                                            <input
                                                type="hidden"
                                                name="csrf"
                                                value="<?= escaparFornecedor($csrf ?? '') ?>">

                                            <input
                                                type="hidden"
                                                name="id_fornecedor"
                                                value="<?= $id ?>">

                                            <input
                                                type="hidden"
                                                name="ativo"
                                                value="<?= $ativo ? 0 : 1 ?>">

                                            <button
                                                type="submit"
                                                class="fornecedores-botao <?= $ativo
                                                    ? 'fornecedores-botao-inativar'
                                                    : 'fornecedores-botao-ativar' ?>">

                                                <?= $ativo
                                                    ? 'Inativar'
                                                    : 'Ativar' ?>

                                            </button>

                                        </form>

                                        <!-- Excluir -->

                                        <a
                                            class="fornecedores-botao-excluir"
                                            href="#excluir-fornecedor-<?= $id ?>">

                                            Excluir

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p class="fornecedores-contagem">

                <?= count($fornecedores) ?>
                fornecedor(es) exibido(s).

            </p>

            <div class="fornecedores-acoes">

                <a
                    class="fornecedores-botao"
                    href="index.php?controller=entrada&action=index">

                    Registrar entrada

                </a>

                <a
                    class="fornecedores-botao"
                    href="index.php?controller=estoque&action=index">

                    Consultar estoque

                </a>

            </div>

        </section>

        <!-- Histórico de fornecimento -->

        <?php if ($fornecedorHistorico): ?>

            <section
                class="fornecedores-card"
                id="historico-fornecedor">

                <div class="fornecedores-lista-topo">

                    <h2>Histórico de Fornecimento</h2>

                    <a
                        class="fornecedores-botao"
                        href="index.php?controller=fornecedor&action=index">

                        Fechar histórico

                    </a>

                </div>

                <p class="fornecedores-descricao">

                    Fornecedor:

                    <strong>

                        <?= escaparFornecedor(
                            $fornecedorHistorico['nome']
                        ) ?>

                    </strong>

                </p>

                <?php

                $unidadesFornecidas = 0;

                foreach ($historico as $h) {

                    $unidadesFornecidas +=
                        (int) $h['quantidade'];
                }

                ?>

                <div class="fornecedores-indicadores">

                    <div class="fornecedores-indicador">

                        <span>Entradas registradas</span>

                        <strong>
                            <?= count($historico) ?>
                        </strong>

                    </div>

                    <div class="fornecedores-indicador">

                        <span>Unidades fornecidas</span>

                        <strong>
                            <?= $unidadesFornecidas ?>
                        </strong>

                    </div>

                </div>

                <div class="fornecedores-tabela-wrapper">

                    <table class="fornecedores-tabela">

                        <thead>

                            <tr>

                                <th>ID da entrada</th>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Quantidade</th>
                                <th>Data e horário</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (empty($historico)): ?>

                                <tr>

                                    <td
                                        colspan="5"
                                        class="fornecedores-vazio">

                                        Este fornecedor ainda não
                                        possui entradas registradas.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            <?php foreach ($historico as $h): ?>

                                <tr>

                                    <td>

                                        #<?= (int) $h['id_entrada'] ?>

                                    </td>

                                    <td>

                                        <?= escaparFornecedor(
                                            $h['produto_nome']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= escaparFornecedor(
                                            $h['categoria_nome']
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="fornecedores-status fornecedores-ativo">

                                            +<?= (int) $h['quantidade'] ?>
                                            un.

                                        </span>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime($h['data_entrada'])
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

    </main>

    <!-- Confirmação de exclusão sem JavaScript -->

    <?php foreach ($fornecedores as $f): ?>

        <?php $id = (int) $f['id_fornecedor']; ?>

        <div
            class="fornecedores-modal"
            id="excluir-fornecedor-<?= $id ?>">

            <div
                class="fornecedores-modal-conteudo"
                role="dialog"
                aria-modal="true"
                aria-labelledby="titulo-excluir-<?= $id ?>">

                <h2 id="titulo-excluir-<?= $id ?>">
                    Excluir fornecedor
                </h2>

                <p>

                    Deseja realmente excluir o fornecedor

                    <strong>

                        <?= escaparFornecedor($f['nome']) ?>

                    </strong>?

                </p>

                <p class="fornecedores-modal-aviso">

                    Esta ação não poderá ser desfeita.
                    Fornecedores com entradas vinculadas
                    deverão ser inativados.

                </p>

                <form
                    method="POST"
                    action="index.php?controller=fornecedor&action=deletar">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= escaparFornecedor($csrf ?? '') ?>">

                    <input
                        type="hidden"
                        name="id_fornecedor"
                        value="<?= $id ?>">

                    <div class="fornecedores-modal-acoes">

                        <a
                            class="fornecedores-botao"
                            href="#">

                            Cancelar

                        </a>

                        <button
                            type="submit"
                            class="fornecedores-botao-excluir">

                            Confirmar exclusão

                        </button>

                    </div>

                </form>

            </div>

        </div>

    <?php endforeach; ?>

</body>

</html>