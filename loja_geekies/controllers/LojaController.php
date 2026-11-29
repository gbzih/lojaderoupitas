<?php

require_once __DIR__ . '/../models/Produto.php';
require_once __DIR__ . '/../models/Categoria.php';

class LojaController
{
    // Exibe a página inicial e o catálogo
    public function index(): void
    {
        $produtos = [];
        $categorias = [];
        $erro = null;

        // Identifica exclusivamente os clientes
        $clienteLogado =
            ($_SESSION['perfil'] ?? '') === 'cliente' &&
            !empty($_SESSION['usuario_id']) &&
            !empty($_SESSION['cliente_id']);

        $nomeUsuario = $clienteLogado
            ? ($_SESSION['usuario_nome'] ?? '')
            : '';

        // Recupera o texto pesquisado
        $busca = $_GET['busca'] ?? '';

        if (!is_string($busca)) {
            $busca = '';
        }

        $busca = mb_substr(trim($busca), 0, 150);

        // Recupera a categoria selecionada
        $categoriaId = filter_var(
            $_GET['categoria'] ?? 0,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($categoriaId === false) {
            $categoriaId = 0;
        }

        // Identifica o filtro de ofertas
        $somenteOfertas =
            ($_GET['ofertas'] ?? '') === '1';

        $categoriaSelecionada = '';

        try {

            $produtoModel = new Produto();
            $categoriaModel = new Categoria();

            // Recupera as categorias do banco
            $categorias = $categoriaModel->listarTodas();

            // Verifica a categoria selecionada
            if ($categoriaId > 0) {

                foreach ($categorias as $categoria) {

                    if (
                        (int) $categoria['id_categoria'] ===
                        $categoriaId
                    ) {

                        $categoriaSelecionada =
                            $categoria['nome'];

                        break;
                    }
                }
            }

            // Recupera somente produtos ativos
            if ($somenteOfertas) {

                $produtos = $produtoModel->listarEmOferta();

            } else {

                $produtos =
                    $produtoModel->listarComCategoria(true);
            }

            // Filtra os produtos pela categoria
            if ($categoriaId > 0) {

                $produtos = array_filter(
                    $produtos,
                    function ($produto) use ($categoriaId) {

                        return
                            (int) $produto['id_categoria'] ===
                            $categoriaId;
                    }
                );
            }

            // Pesquisa por nome, descrição ou categoria
            if ($busca !== '') {

                $produtos = array_filter(
                    $produtos,
                    function ($produto) use ($busca) {

                        $texto =
                            ($produto['nome'] ?? '') . ' ' .
                            ($produto['descricao'] ?? '') . ' ' .
                            ($produto['categoria_nome'] ?? '');

                        return mb_stripos(
                            $texto,
                            $busca,
                            0,
                            'UTF-8'
                        ) !== false;
                    }
                );
            }

            $produtos = array_values($produtos);

        } catch (PDOException $e) {

            error_log(
                'Erro ao carregar a loja: ' .
                $e->getMessage()
            );

            $erro =
                'Não foi possível carregar os produtos.';

            $produtos = [];
        }

        // Exibe a página pública
        require __DIR__ .
            '/../views/loja virtual/index.php';
    }

    // Exibe a página individual de um produto
    public function detalhes(): void
    {
        $produto = null;
        $recomendados = [];
        $categorias = [];
        $erro = null;

        // Identifica exclusivamente os clientes
        $clienteLogado =
            ($_SESSION['perfil'] ?? '') === 'cliente' &&
            !empty($_SESSION['usuario_id']) &&
            !empty($_SESSION['cliente_id']);

        $nomeUsuario = $clienteLogado
            ? ($_SESSION['usuario_nome'] ?? '')
            : '';

        // Valida o ID recebido pela URL
        $id = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($id === false) {

            http_response_code(404);

            $erro = 'Produto não encontrado.';

            require __DIR__ .
                '/../views/loja virtual/produto.php';

            return;
        }

        try {

            $produtoModel = new Produto();
            $categoriaModel = new Categoria();

            // Busca o produto selecionado
            $produto = $produtoModel->buscarPorId($id);

            // Impede a visualização de produtos inativos
            if (
                !$produto ||
                (int) $produto['ativo'] !== 1
            ) {

                http_response_code(404);

                $produto = null;

                $erro =
                    'Este produto não está disponível.';

            } else {

                // Recupera as categorias cadastradas
                $categorias =
                    $categoriaModel->listarTodas();

                // Recupera somente produtos ativos
                $produtosDisponiveis =
                    $produtoModel->listarComCategoria(true);

                $categoriaId =
                    (int) $produto['id_categoria'];

                // Seleciona produtos da mesma categoria
                $recomendados = array_filter(
                    $produtosDisponiveis,
                    function ($item) use (
                        $id,
                        $categoriaId
                    ) {

                        return
                            (int) $item['id_produto'] !== $id &&
                            (int) $item['id_categoria'] ===
                                $categoriaId &&
                            (int) $item['estoque'] > 0;
                    }
                );

                // Limita a quatro recomendações
                $recomendados = array_slice(
                    array_values($recomendados),
                    0,
                    4
                );
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao carregar detalhes do produto: ' .
                $e->getMessage()
            );

            http_response_code(500);

            $produto = null;
            $recomendados = [];

            $erro =
                'Não foi possível carregar este produto.';
        }

        // Exibe a página individual
        require __DIR__ .
            '/../views/loja virtual/produto.php';
    }
}