<?php

// ==========================================
// IDENTIFICAÇÃO DA ROTA
// ==========================================

$controller = $_GET['controller'] ?? 'auth';

$action = $_GET['action'] ??
    ($controller === 'auth' || $controller === 'usuario'
        ? 'form'
        : 'index');

if (!is_string($controller) || !is_string($action)) {

    http_response_code(400);

    exit('Rota inválida.');
}

// ==========================================
// COMPATIBILIDADE DA ROTA DE PAGAMENTO
// ==========================================

if (
    $controller === 'pagamento' &&
    $action === 'checkout'
) {

    $action = 'finalizar';

    $_GET['action'] = 'finalizar';

    $_GET['id'] = $_GET['id_pedido'] ?? null;
}

// ==========================================
// CONTROLLERS E AÇÕES DISPONÍVEIS
// ==========================================

$rotas = [

    'loja' => [
        'classe' => 'LojaController',
        'acoes' => [
            'index',
            'detalhes'
        ]
    ],

    'usuario' => [
        'classe' => 'UsuarioController',
        'acoes' => [
            'create',
            'store',
            'form',
            'login',
            'logout'
        ]
    ],

    'carrinho' => [
        'classe' => 'CarrinhoController',
        'acoes' => [
            'index',
            'adicionar',
            'atualizar',
            'remover',
            'limpar'
        ]
    ],

    'auth' => [
        'classe' => 'AuthController',
        'acoes' => [
            'form',
            'login',
            'dashboard',
            'relatorio',
            'logout'
        ]
    ],

    'produto' => [
        'classe' => 'ProdutoController',
        'acoes' => [
            'index',
            'salvar',
            'deletar',
            'toggle',
            'removerImagem'
        ]
    ],

    'categoria' => [
        'classe' => 'CategoriaController',
        'acoes' => [
            'index',
            'salvar',
            'deletar'
        ]
    ],

    'estoque' => [
        'classe' => 'EstoqueController',
        'acoes' => [
            'index',
            'salvar',
            'movimentar'
        ]
    ],

    'entrada' => [
        'classe' => 'EntradaController',
        'acoes' => [
            'index',
            'salvar'
        ]
    ],

    'fornecedor' => [
        'classe' => 'FornecedorController',
        'acoes' => [
            'index',
            'salvar',
            'toggle',
            'deletar'
        ]
    ],

    'venda' => [
        'classe' => 'VendaController',
        'acoes' => [
            'index'
        ]
    ],

    'pedido' => [
        'classe' => 'PedidoController',
        'acoes' => [

            // Área administrativa
            'index',
            'atualizarStatus',
            'notaFiscalAdmin',

            // Loja virtual - compra
            'checkout',
            'comprarAgora',
            'confirmar',

            // Loja virtual - meus pedidos
            'meusPedidos',
            'detalhesPedido',
            'notaFiscal',

            // Cancelamento pelo cliente
            'cancelarPedido'
        ]
    ],

    'pagamento' => [
        'classe' => 'PagamentoController',
        'acoes' => [

            // Área administrativa
            'index',

            // Loja virtual
            'finalizar',
            'confirmar',
            'sucesso'
        ]
    ],

    'cliente' => [
        'classe' => 'ClienteController',
        'acoes' => [
            'index',
            'salvar',
            'excluir'
        ]
    ]

];

// Verifica se o controller existe
if (!isset($rotas[$controller])) {

    http_response_code(404);

    exit('Controller inválido.');
}

// Verifica se a ação está autorizada
if (!in_array(
    $action,
    $rotas[$controller]['acoes'],
    true
)) {

    http_response_code(404);

    exit('Ação inválida.');
}

// ==========================================
// ROTAS PÚBLICAS
// ==========================================

$rotasPublicas = [

    'loja' => [
        'index',
        'detalhes'
    ],

    'usuario' => [
        'create',
        'store',
        'form',
        'login'
    ],

    'auth' => [
        'form',
        'login'
    ]

];

// ==========================================
// ROTAS EXCLUSIVAS DOS CLIENTES
// ==========================================

$rotasCliente = [

    'usuario' => [
        'logout'
    ],

    'carrinho' => [
        'index',
        'adicionar',
        'atualizar',
        'remover',
        'limpar'
    ],

    'pedido' => [

        // Processo de compra
        'checkout',
        'comprarAgora',
        'confirmar',

        // Histórico de pedidos
        'meusPedidos',
        'detalhesPedido',
        'notaFiscal',

        // Cancelamento pelo cliente
        'cancelarPedido'
    ],

    'pagamento' => [
        'finalizar',
        'confirmar',
        'sucesso'
    ]

];

// ==========================================
// CLASSIFICAÇÃO DAS ROTAS
// ==========================================

// Identifica se a rota é pública
$rotaPublica = isset($rotasPublicas[$controller]) &&
    in_array(
        $action,
        $rotasPublicas[$controller],
        true
    );

// Identifica se a rota é exclusiva dos clientes
$rotaCliente = isset($rotasCliente[$controller]) &&
    in_array(
        $action,
        $rotasCliente[$controller],
        true
    );

// ==========================================
// IDENTIFICAÇÃO DO AMBIENTE
// ==========================================

$controllersLoja = [

    'loja',
    'usuario',
    'carrinho'

];

// Considera o controller e a ação solicitada
$ambienteLoja =

    in_array(
        $controller,
        $controllersLoja,
        true
    )

    || $rotaCliente;

// ==========================================
// SESSÕES INDEPENDENTES
// ==========================================

if (session_status() === PHP_SESSION_NONE) {

    // Configurações de segurança
    ini_set('session.use_strict_mode', '1');

    ini_set('session.use_only_cookies', '1');

    // Identifica se a conexão utiliza HTTPS
    $https = !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off';

    // Configura os cookies das sessões
    session_set_cookie_params([

        'lifetime' => 0,

        'path' => '/',

        'secure' => $https,

        'httponly' => true,

        'samesite' => 'Lax'

    ]);

    // Seleciona a sessão correspondente
    if ($ambienteLoja) {

        // Sessão exclusiva dos clientes
        session_name('GEEKIESCLIENTE');

    } else {

        // Sessão exclusiva dos administradores
        session_name('GEEKIESADMIN');
    }

    session_start();
}

// ==========================================
// CONEXÃO COM O BANCO DE DADOS
// ==========================================

require_once __DIR__ . '/config/db.php';

Database::getConnection();

// ==========================================
// VERIFICAÇÃO DAS PERMISSÕES
// ==========================================

// Identifica se existe um cliente autenticado
$clienteLogado =

    $ambienteLoja &&

    !empty($_SESSION['usuario_id']) &&

    ($_SESSION['perfil'] ?? '') === 'cliente' &&

    !empty($_SESSION['cliente_id']);

// Identifica se existe um administrador autenticado
$adminLogado =

    !$ambienteLoja &&

    !empty($_SESSION['usuario_id']) &&

    ($_SESSION['perfil'] ?? '') === 'admin' &&

    !empty($_SESSION['administrador_id']);

// ==========================================
// PROTEÇÃO DAS ROTAS
// ==========================================

if (!$rotaPublica) {

    // ==========================================
    // PROTEÇÃO DAS ROTAS DOS CLIENTES
    // ==========================================

    if ($rotaCliente) {

        if (!$clienteLogado) {

            header(
                'Location: index.php?controller=usuario&action=form'
            );

            exit;
        }

    } else {

        // ==========================================
        // PROTEÇÃO DAS ROTAS ADMINISTRATIVAS
        // ==========================================

        if (empty($_SESSION['usuario_id'])) {

            header(
                'Location: index.php?controller=auth&action=form'
            );

            exit;
        }

        if (!$adminLogado) {

            http_response_code(403);

            exit('Acesso negado.');
        }
    }
}

// ==========================================
// CARREGAMENTO DO CONTROLLER
// ==========================================

$classe = $rotas[$controller]['classe'];

$arquivo = __DIR__
    . '/controllers/'
    . $classe
    . '.php';

// Verifica se o arquivo existe
if (!is_file($arquivo)) {

    http_response_code(404);

    exit('Controller ainda não implementado.');
}

// Carrega o arquivo
require_once $arquivo;

// Verifica se a classe existe
if (!class_exists($classe)) {

    http_response_code(500);

    exit('Classe do controller não encontrada.');
}

// Instancia o controller
$c = new $classe();

// Verifica se o método pode ser executado
if (!is_callable([$c, $action])) {

    http_response_code(404);

    exit('Ação inválida.');
}

// Executa a ação
$c->$action();