<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Cliente.php';

class UsuarioController
{
    // ==========================================
    // CADASTRO DE CLIENTES
    // ==========================================

    public function create(): void
    {
        $this->iniciarSessao();

        if ($this->clienteLogado()) {
            $this->redirecionarLoja();
        }

        $csrf = $this->gerarCsrf();

        $nome = '';
        $email = '';
        $cpf = '';
        $telefone = '';
        $erro = null;

        require __DIR__ .
            '/../views/loja virtual/cadastro.php';
    }

    // Realiza o cadastro do cliente
    public function store(): void
    {
        $this->iniciarSessao();

        $this->validarPost();

        if ($this->clienteLogado()) {
            $this->redirecionarLoja();
        }

        $csrf = $this->gerarCsrf();

        $nome = $_POST['nome'] ?? '';
        $email = $_POST['email'] ?? '';
        $cpf = $_POST['cpf'] ?? '';
        $telefone = $_POST['telefone'] ?? '';
        $senha = $_POST['senha'] ?? '';
        $confirmarSenha = $_POST['confirmar_senha'] ?? '';

        // Valida os tipos dos dados recebidos
        if (
            !is_string($nome) ||
            !is_string($email) ||
            !is_string($cpf) ||
            !is_string($telefone) ||
            !is_string($senha) ||
            !is_string($confirmarSenha)
        ) {
            http_response_code(400);

            exit('Dados inválidos.');
        }

        $nome = trim($nome);
        $email = trim($email);
        $cpf = preg_replace('/\D/', '', $cpf);
        $telefone = trim($telefone);

        $erro = null;

        // Valida os campos obrigatórios
        if (
            $nome === '' ||
            $email === '' ||
            $cpf === '' ||
            $senha === '' ||
            $confirmarSenha === ''
        ) {

            $erro = 'Preencha todos os campos obrigatórios.';

        } elseif (mb_strlen($nome) > 100) {

            $erro = 'O nome deve possuir no máximo 100 caracteres.';

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 100
        ) {

            $erro = 'Informe um e-mail válido.';

        } elseif (!$this->validarCpf($cpf)) {

            $erro = 'Informe um CPF válido.';

        } elseif (mb_strlen($telefone) > 20) {

            $erro = 'Informe um telefone válido.';

        } elseif (
            mb_strlen($senha) < 8 ||
            strlen($senha) > 72 ||
            strpos($senha, "\0") !== false
        ) {

            $erro = 'A senha deve possuir pelo menos 8 caracteres e no máximo 72 bytes.';

        } elseif ($senha !== $confirmarSenha) {

            $erro = 'As senhas informadas não coincidem.';
        }

        // Retorna ao cadastro caso exista algum erro
        if ($erro !== null) {

            require __DIR__ .
                '/../views/loja virtual/cadastro.php';

            return;
        }

        try {

            $usuarioModel = new Usuario();
            $clienteModel = new Cliente();

            // Verifica se o e-mail já está cadastrado
            if ($usuarioModel->buscarPorEmail($email)) {

                $erro = 'Este e-mail já está cadastrado.';

                require __DIR__ .
                    '/../views/loja virtual/cadastro.php';

                return;
            }

            // Verifica se o CPF já está cadastrado
            if ($clienteModel->buscarPorCpf($cpf)) {

                $erro = 'Este CPF já está cadastrado.';

                require __DIR__ .
                    '/../views/loja virtual/cadastro.php';

                return;
            }

            // Protege a senha antes de salvar
            $senhaHash = password_hash(
                $senha,
                PASSWORD_DEFAULT
            );

            // Cadastra exclusivamente como cliente
            $idUsuario = $usuarioModel->cadastrar(
                $nome,
                $email,
                $senhaHash,
                'cliente',
                [
                    'cpf' => $cpf,

                    'telefone' => $telefone !== ''
                        ? $telefone
                        : null
                ]
            );

            if (!$idUsuario) {

                $erro = 'Não foi possível realizar o cadastro. Verifique os dados informados.';

                require __DIR__ .
                    '/../views/loja virtual/cadastro.php';

                return;
            }

            // Mensagem de confirmação
            $_SESSION['loja_auth_sucesso'] =
                'Cadastro realizado com sucesso! Entre na sua conta.';

            header(
                'Location: index.php?controller=usuario&action=form'
            );

            exit;

        } catch (Throwable $e) {

            error_log(
                'Erro no cadastro do cliente: ' .
                $e->getMessage()
            );

            $erro = 'Não foi possível realizar o cadastro. Tente novamente.';

            require __DIR__ .
                '/../views/loja virtual/cadastro.php';
        }
    }

    // ==========================================
    // LOGIN DOS CLIENTES
    // ==========================================

    public function form(): void
    {
        $this->iniciarSessao();

        if ($this->clienteLogado()) {
            $this->redirecionarLoja();
        }

        $csrf = $this->gerarCsrf();

        $email = '';
        $erro = null;

        $sucesso =
            $_SESSION['loja_auth_sucesso'] ?? null;

        unset($_SESSION['loja_auth_sucesso']);

        require __DIR__ .
            '/../views/loja virtual/login.php';
    }

    // Autentica exclusivamente os clientes
    public function login(): void
    {
        $this->iniciarSessao();

        $this->validarPost();

        if ($this->clienteLogado()) {
            $this->redirecionarLoja();
        }

        $csrf = $this->gerarCsrf();

        $email = $_POST['email'] ?? '';
        $senha = $_POST['senha'] ?? '';

        $erro = null;
        $sucesso = null;

        if (
            !is_string($email) ||
            !is_string($senha)
        ) {
            http_response_code(400);

            exit('Dados inválidos.');
        }

        $email = trim($email);

        // Validação dos campos
        if ($email === '' || $senha === '') {

            $erro = 'Preencha todos os campos.';

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 100
        ) {

            $erro = 'Informe um e-mail válido.';

        } elseif (
            strlen($senha) > 72 ||
            strpos($senha, "\0") !== false
        ) {

            $erro = 'E-mail ou senha incorretos.';
        }

        if ($erro !== null) {

            require __DIR__ .
                '/../views/loja virtual/login.php';

            return;
        }

        try {

            $usuarioModel = new Usuario();

            // Busca o usuário pelo e-mail
            $usuario =
                $usuarioModel->buscarPorEmail($email);

            // Verifica a senha
            if (
                !$usuario ||
                !password_verify(
                    $senha,
                    $usuario['senha']
                )
            ) {

                $erro = 'E-mail ou senha incorretos.';

                require __DIR__ .
                    '/../views/loja virtual/login.php';

                return;
            }

            $idUsuario =
                (int) $usuario['id_usuario'];

            // Verifica o perfil do usuário
            $cliente =
                $usuarioModel->buscarCliente(
                    $idUsuario
                );

            $administrador =
                $usuarioModel->buscarAdministrador(
                    $idUsuario
                );

            // Impede o login administrativo na loja
            if (!$cliente || $administrador) {

                $erro = 'Esta conta não possui acesso como cliente.';

                require __DIR__ .
                    '/../views/loja virtual/login.php';

                return;
            }

            // Renova a sessão por segurança
            session_regenerate_id(true);

            $_SESSION = [];

            // Armazena os dados do cliente
            $_SESSION['usuario_id'] =
                $idUsuario;

            $_SESSION['usuario_nome'] =
                $usuario['nome'];

            $_SESSION['perfil'] =
                'cliente';

            $_SESSION['cliente_id'] =
                (int) $cliente['id_cliente'];

            // Gera um novo token de segurança
            $_SESSION['loja_auth_csrf'] =
                bin2hex(random_bytes(32));

            // Retorna para a loja virtual
            $this->redirecionarLoja();

        } catch (Throwable $e) {

            error_log(
                'Erro no login do cliente: ' .
                $e->getMessage()
            );

            $erro = 'Não foi possível realizar o login. Tente novamente.';

            require __DIR__ .
                '/../views/loja virtual/login.php';
        }
    }

    // ==========================================
    // LOGOUT DO CLIENTE
    // ==========================================

    public function logout(): void
    {
        $this->iniciarSessao();

        $this->validarPost();

        // Impede que esta rota encerre uma sessão administrativa
        if (!$this->clienteLogado()) {
            $this->redirecionarLoja();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        $this->redirecionarLoja();
    }

    // ==========================================
    // MÉTODOS AUXILIARES
    // ==========================================

    // Inicia a sessão
    private function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {

            session_start();
        }
    }

    // Verifica se existe um cliente autenticado
    private function clienteLogado(): bool
    {
        return
            ($_SESSION['perfil'] ?? '') === 'cliente' &&
            !empty($_SESSION['usuario_id']) &&
            !empty($_SESSION['cliente_id']);
    }

    // Gera um token de segurança
    private function gerarCsrf(): string
    {
        if (empty($_SESSION['loja_auth_csrf'])) {

            $_SESSION['loja_auth_csrf'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['loja_auth_csrf'];
    }

    // Valida o método POST e o token de segurança
    private function validarPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);

            exit('Método não permitido.');
        }

        $token = $_POST['csrf'] ?? '';

        $tokenSessao =
            $_SESSION['loja_auth_csrf'] ?? '';

        if (
            !is_string($token) ||
            !is_string($tokenSessao) ||
            $tokenSessao === '' ||
            !hash_equals($tokenSessao, $token)
        ) {

            http_response_code(403);

            exit('Solicitação inválida.');
        }
    }

    // Valida os dígitos verificadores do CPF
    private function validarCpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11) {

            return false;
        }

        if (!ctype_digit($cpf)) {

            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $cpf)) {

            return false;
        }

        for ($t = 9; $t < 11; $t++) {

            $soma = 0;

            for ($i = 0; $i < $t; $i++) {

                $soma +=
                    (int) $cpf[$i] *
                    (($t + 1) - $i);
            }

            $digito =
                ((10 * $soma) % 11) % 10;

            if ((int) $cpf[$t] !== $digito) {

                return false;
            }
        }

        return true;
    }

    // Redireciona para a página inicial
    private function redirecionarLoja(): void
    {
        header(
            'Location: index.php?controller=loja&action=index'
        );

        exit;
    }
}