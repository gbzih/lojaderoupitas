<?php

$email = $email ?? '';
$erro = $erro ?? null;
$sucesso = $sucesso ?? null;
$csrf = $csrf ?? '';

function escaparLoginLoja($valor): string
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

    <title>Entrar - Loja Geekies</title>

    <link rel="stylesheet"
          href="public/assets/css/loja.css?v=9">

</head>

<body class="pagina-auth-loja">

    <!-- Cabeçalho compartilhado -->

    <?php require __DIR__ . '/header.php'; ?>

    <!-- Conteúdo principal -->

    <main class="auth-loja-container">

        <section class="auth-loja-card">

            <div class="auth-loja-formulario">

                <div class="auth-loja-titulo">

                    <h1>Bem-vindo de volta!</h1>

                    <p>Entre na sua conta Geekies.</p>

                </div>

                <!-- Mensagem de erro -->

                <?php if (!empty($erro)): ?>

                    <div
                        class="auth-loja-mensagem auth-loja-erro"
                        role="alert">

                        <?= escaparLoginLoja($erro) ?>

                    </div>

                <?php endif; ?>

                <!-- Mensagem de sucesso -->

                <?php if (!empty($sucesso)): ?>

                    <div
                        class="auth-loja-mensagem auth-loja-sucesso"
                        role="status">

                        <?= escaparLoginLoja($sucesso) ?>

                    </div>

                <?php endif; ?>

                <!-- Formulário de login -->

                <form
                    class="auth-loja-form"
                    method="POST"
                    action="index.php?controller=usuario&action=login">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= escaparLoginLoja($csrf) ?>">

                    <!-- E-mail -->

                    <div class="auth-loja-campo">

                        <label for="email">
                            E-mail
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="100"
                            placeholder="Digite seu e-mail"
                            autocomplete="email"
                            value="<?= escaparLoginLoja($email) ?>"
                            required>

                    </div>

                    <!-- Senha -->

                    <div class="auth-loja-campo">

                        <label for="senha">
                            Senha
                        </label>

                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            maxlength="72"
                            placeholder="Digite sua senha"
                            autocomplete="current-password"
                            required>

                    </div>

                    <button
                        class="auth-loja-botao"
                        type="submit">

                        Entrar

                    </button>

                </form>

                <!-- Separador -->

                <div class="auth-loja-separador">

                    <span></span>

                    <small>OU</small>

                    <span></span>

                </div>

                <!-- Criar conta -->

                <div class="auth-loja-cadastro">

                    <p>Ainda não possui uma conta?</p>

                    <a
                        class="auth-loja-botao-secundario"
                        href="index.php?controller=usuario&action=create">

                        Criar minha conta

                    </a>

                </div>

            </div>

        </section>

    </main>

    <!-- Rodapé compartilhado -->

    <?php require __DIR__ . '/footer.php'; ?>

</body>

</html>