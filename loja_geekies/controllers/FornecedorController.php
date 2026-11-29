<?php

require_once __DIR__ . '/../models/Fornecedor.php';
require_once __DIR__ . '/AuthController.php';

class FornecedorController
{
    // Exibe a página de fornecedores
    public function index(): void
    {
        $this->onlyAdmin();

        $fornecedorModel = new Fornecedor();

        $busca = $_GET['busca'] ?? '';

        $busca = is_string($busca)
            ? trim($busca)
            : '';

        $fornecedores = $fornecedorModel->listarTodos($busca);

        $totalFornecedores =
            $fornecedorModel->totalFornecedores();

        $totalAtivos =
            $fornecedorModel->totalAtivos();

        $totalInativos =
            $fornecedorModel->totalInativos();

        $editar = null;

        $fornecedorHistorico = null;

        $historico = [];

        // Busca fornecedor para edição
        if (isset($_GET['id'])) {

            $id = (int) $_GET['id'];

            if ($id > 0) {

                $editar = $fornecedorModel->buscarPorId($id);
            }
        }

        // Consulta histórico de fornecimento
        if (isset($_GET['historico'])) {

            $id = (int) $_GET['historico'];

            if ($id > 0) {

                $fornecedorHistorico =
                    $fornecedorModel->buscarPorId($id);

                if ($fornecedorHistorico) {

                    $historico =
                        $fornecedorModel->listarHistorico($id);
                }
            }
        }

        // Recupera mensagens
        $erro = $_SESSION['fornecedor_erro'] ?? null;

        $sucesso = $_SESSION['fornecedor_sucesso'] ?? null;

        unset(
            $_SESSION['fornecedor_erro'],
            $_SESSION['fornecedor_sucesso']
        );

        // Token de segurança
        if (empty($_SESSION['fornecedor_csrf'])) {

            $_SESSION['fornecedor_csrf'] =
                bin2hex(random_bytes(32));
        }

        $csrf = $_SESSION['fornecedor_csrf'];

        require_once __DIR__ . '/../views/fornecedores.php';
    }

    // Cadastra ou atualiza um fornecedor
    public function salvar(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        $this->validarCsrf();

        $id = filter_var(
            $_POST['id_fornecedor'] ?? 0,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($id === false) {

            $this->erro('Fornecedor inválido.');
        }

        $nome = $_POST['nome'] ?? '';

        $cnpj = $_POST['cnpj'] ?? '';

        $email = $_POST['email'] ?? '';

        $telefone = $_POST['telefone'] ?? '';

        // Verifica os tipos dos dados
        if (
            !is_string($nome) ||
            !is_string($cnpj) ||
            !is_string($email) ||
            !is_string($telefone)
        ) {

            $this->erro('Dados inválidos.', $id);
        }

        $nome = trim($nome);

        $cnpj = preg_replace('/\D/', '', $cnpj);

        $email = trim($email);

        $telefone = trim($telefone);

        // Validação do nome
        if (
            $nome === '' ||
            mb_strlen($nome) > 150
        ) {

            $this->erro(
                'Informe um nome válido para o fornecedor.',
                $id
            );
        }

        // Validação do CNPJ numérico
        if (!$this->validarCnpj($cnpj)) {

            $this->erro(
                'Informe um CNPJ válido.',
                $id
            );
        }

        // Validação do e-mail
        if (
            $email !== '' &&
            (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                mb_strlen($email) > 100
            )
        ) {

            $this->erro(
                'Informe um e-mail válido.',
                $id
            );
        }

        // Validação do telefone
        if (mb_strlen($telefone) > 20) {

            $this->erro(
                'Informe um telefone válido.',
                $id
            );
        }

        $fornecedorModel = new Fornecedor();

        try {

            // Verifica duplicidade de CNPJ
            if ($fornecedorModel->cnpjExiste($cnpj, $id)) {

                $this->erro(
                    'Já existe um fornecedor com esse CNPJ.',
                    $id
                );
            }

            if ($id > 0) {

                // Verifica se o fornecedor existe
                if (!$fornecedorModel->buscarPorId($id)) {

                    $this->erro(
                        'Fornecedor não encontrado.'
                    );
                }

                // Atualiza fornecedor
                $fornecedorModel->atualizar(
                    $id,
                    $nome,
                    $cnpj,
                    $email !== '' ? $email : null,
                    $telefone !== '' ? $telefone : null
                );

                $_SESSION['fornecedor_sucesso'] =
                    'Fornecedor atualizado com sucesso!';

            } else {

                // Cadastra fornecedor
                $fornecedorModel->inserir(
                    $nome,
                    $cnpj,
                    $email !== '' ? $email : null,
                    $telefone !== '' ? $telefone : null
                );

                $_SESSION['fornecedor_sucesso'] =
                    'Fornecedor cadastrado com sucesso!';
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao salvar fornecedor: ' .
                $e->getMessage()
            );

            if ((string) $e->getCode() === '23000') {

                $this->erro(
                    'Não foi possível salvar. Verifique se o CNPJ já está cadastrado.',
                    $id
                );
            }

            $this->erro(
                'Não foi possível salvar o fornecedor.',
                $id
            );

        } catch (RuntimeException $e) {

            $this->erro(
                $e->getMessage(),
                $id
            );
        }

        $this->redirecionar();
    }

    // Ativa ou inativa um fornecedor
    public function toggle(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        $this->validarCsrf();

        $id = (int) ($_POST['id_fornecedor'] ?? 0);

        $ativo = $_POST['ativo'] ?? '';

        if (
            $id <= 0 ||
            !in_array($ativo, ['0', '1'], true)
        ) {

            $this->erro('Dados inválidos.');
        }

        $fornecedorModel = new Fornecedor();

        try {

            if (!$fornecedorModel->buscarPorId($id)) {

                $this->erro(
                    'Fornecedor não encontrado.'
                );
            }

            $fornecedorModel->setAtivo(
                $id,
                $ativo === '1'
            );

        } catch (PDOException $e) {

            error_log(
                'Erro ao alterar fornecedor: ' .
                $e->getMessage()
            );

            $this->erro(
                'Não foi possível alterar a situação do fornecedor.'
            );
        }

        $_SESSION['fornecedor_sucesso'] =
            $ativo === '1'
                ? 'Fornecedor ativado com sucesso!'
                : 'Fornecedor inativado com sucesso!';

        $this->redirecionar();
    }

    // Exclui um fornecedor
    public function deletar(): void
    {
        $this->onlyAdmin();

        $this->exigirPost();

        $this->validarCsrf();

        $id = (int) ($_POST['id_fornecedor'] ?? 0);

        if ($id <= 0) {

            $this->erro('Fornecedor inválido.');
        }

        $fornecedorModel = new Fornecedor();

        try {

            if (!$fornecedorModel->buscarPorId($id)) {

                $this->erro(
                    'Fornecedor não encontrado.'
                );
            }

            if ($fornecedorModel->possuiEntradas($id)) {

                $this->erro(
                    'Este fornecedor possui entradas vinculadas. Utilize a opção Inativar.'
                );
            }

            if (!$fornecedorModel->deletar($id)) {

                $this->erro(
                    'Não foi possível excluir o fornecedor.'
                );
            }

        } catch (PDOException $e) {

            error_log(
                'Erro ao excluir fornecedor: ' .
                $e->getMessage()
            );

            if ((string) $e->getCode() === '23000') {

                $this->erro(
                    'O fornecedor possui registros vinculados e não pode ser excluído.'
                );
            }

            $this->erro(
                'Não foi possível excluir o fornecedor.'
            );

        } catch (RuntimeException $e) {

            $this->erro($e->getMessage());
        }

        $_SESSION['fornecedor_sucesso'] =
            'Fornecedor excluído com sucesso!';

        $this->redirecionar();
    }

    // Valida o CNPJ numérico
    private function validarCnpj(string $cnpj): bool
    {
        if (
            strlen($cnpj) !== 14 ||
            !ctype_digit($cnpj) ||
            preg_match('/^(\d)\1{13}$/', $cnpj)
        ) {

            return false;
        }

        $pesos = [
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
        ];

        foreach ($pesos as $indice => $listaPesos) {

            $soma = 0;

            foreach ($listaPesos as $i => $peso) {

                $soma += (int) $cnpj[$i] * $peso;
            }

            $resto = $soma % 11;

            $digito = $resto < 2
                ? 0
                : 11 - $resto;

            if ((int) $cnpj[12 + $indice] !== $digito) {

                return false;
            }
        }

        return true;
    }

    // Restringe o acesso aos administradores
    private function onlyAdmin(): void
    {
        $auth = new AuthController();

        $auth->onlyAdmin();
    }

    // Permite somente requisições POST
    private function exigirPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);

            exit('Método não permitido.');
        }
    }

    // Valida o token de segurança
    private function validarCsrf(): void
    {
        $token = $_POST['csrf'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['fornecedor_csrf']) ||
            !hash_equals(
                $_SESSION['fornecedor_csrf'],
                $token
            )
        ) {

            http_response_code(403);

            exit('Requisição inválida.');
        }
    }

    // Armazena mensagens de erro
    private function erro(
        string $mensagem,
        int $id = 0
    ): void {

        $_SESSION['fornecedor_erro'] = $mensagem;

        $this->redirecionar($id);
    }

    // Redireciona para a página de fornecedores
    private function redirecionar(int $id = 0): void
    {
        $url =
            'index.php?controller=fornecedor&action=index';

        if ($id > 0) {

            $url .= '&id=' . $id;
        }

        header('Location: ' . $url);

        exit;
    }
}