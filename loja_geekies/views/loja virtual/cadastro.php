<?php

$nome = $nome ?? '';
$email = $email ?? '';
$cpf = $cpf ?? '';
$telefone = $telefone ?? '';
$erro = $erro ?? null;
$sucesso = $sucesso ?? null;
$csrf = $csrf ?? '';

function escaparCadastroLoja($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Criar conta - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=9">

</head>

<body class="pagina-auth-loja pagina-cadastro-loja">

    <!-- Cabeçalho compartilhado -->

    <?php require __DIR__ . '/header.php'; ?>

    <!-- Conteúdo principal -->

    <main class="auth-loja-container">

        <section class="auth-loja-card auth-loja-card-cadastro">

            <div class="auth-loja-formulario">

                <!-- Título -->

                <div class="auth-loja-titulo">

                    <h1>Crie sua conta</h1>

                    <p>Faça parte da Loja Geekies.</p>

                </div>

                <!-- Mensagem de erro -->

                <?php if (!empty($erro)): ?>

                    <div
                        class="auth-loja-mensagem auth-loja-erro"
                        role="alert">

                        <?= escaparCadastroLoja($erro) ?>

                    </div>

                <?php endif; ?>

                <!-- Mensagem de sucesso -->

                <?php if (!empty($sucesso)): ?>

                    <div
                        class="auth-loja-mensagem auth-loja-sucesso"
                        role="status">

                        <?= escaparCadastroLoja($sucesso) ?>

                    </div>

                <?php endif; ?>

                <!-- Formulário de cadastro -->

                <form
                    class="auth-loja-form"
                    method="POST"
                    action="index.php?controller=usuario&action=store">

                    <!-- Token de segurança -->

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= escaparCadastroLoja($csrf) ?>">

                    <!-- Nome completo -->

                    <div class="auth-loja-campo">

                        <label for="nome">
                            Nome completo *
                        </label>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            maxlength="100"
                            placeholder="Digite seu nome completo"
                            autocomplete="name"
                            value="<?= escaparCadastroLoja($nome) ?>"
                            required>

                    </div>

                    <!-- E-mail -->

                    <div class="auth-loja-campo">

                        <label for="email">
                            E-mail *
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="100"
                            placeholder="Digite seu e-mail"
                            autocomplete="email"
                            value="<?= escaparCadastroLoja($email) ?>"
                            required>

                    </div>

                    <!-- CPF -->

                    <div class="auth-loja-campo">

                        <label for="cpf">
                            CPF *
                        </label>

                        <input
                            type="text"
                            id="cpf"
                            name="cpf"
                            inputmode="numeric"
                            minlength="11"
                            maxlength="14"
                            pattern="[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2}"
                            placeholder="000.000.000-00"
                            value="<?= escaparCadastroLoja($cpf) ?>"
                            required>

                    </div>

                    <!-- Telefone -->

                    <div class="auth-loja-campo">

                        <label for="telefone">
                            Telefone (opcional)
                        </label>

                        <input
                            type="tel"
                            id="telefone"
                            name="telefone"
                            maxlength="20"
                            placeholder="(00) 00000-0000"
                            autocomplete="tel"
                            value="<?= escaparCadastroLoja($telefone) ?>">

                    </div>

                    <!-- Senha -->

                    <div class="auth-loja-campo">

                        <label for="senha">
                            Senha *
                        </label>

                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            minlength="8"
                            maxlength="72"
                            placeholder="Crie uma senha"
                            autocomplete="new-password"
                            required>

                        <small class="auth-loja-ajuda">

                            Mínimo de 8 caracteres.

                        </small>

                    </div>

                    <!-- Confirmação de senha -->

                    <div class="auth-loja-campo">

                        <label for="confirmar_senha">
                            Confirmar senha *
                        </label>

                        <input
                            type="password"
                            id="confirmar_senha"
                            name="confirmar_senha"
                            minlength="8"
                            maxlength="72"
                            placeholder="Repita sua senha"
                            autocomplete="new-password"
                            required>

                    </div>

                    <p class="auth-loja-obrigatorios">

                        * Campos obrigatórios.

                    </p>

                    <!-- Botão de cadastro -->

                    <button
                        class="auth-loja-botao"
                        type="submit">

                        Criar minha conta

                    </button>

                </form>

                <!-- Acesso ao login -->

                <div class="auth-loja-cadastro">

                    <p>

                        Já possui uma conta?

                        <a
                            class="auth-loja-link"
                            href="index.php?controller=usuario&action=form">

                            Entrar

                        </a>

                    </p>

                </div>

            </div>

        </section>

    </main>

    <!-- Rodapé compartilhado -->

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>