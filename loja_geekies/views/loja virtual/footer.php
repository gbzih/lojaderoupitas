<?php

$categorias = $categorias ?? [];

?>

<footer class="loja-footer">

    <div class="loja-footer-conteudo">

        <!-- Identidade da loja -->

        <div class="loja-footer-marca">

            <img
                src="public/assets/img/logo-geekies.png"
                alt="Loja Geekies">

            <p>
                O universo geek em um só lugar.
                Encontre histórias para todas
                as suas aventuras!
            </p>

        </div>

        <!-- Navegação -->

        <div class="loja-footer-coluna">

            <h3>Explore a Geekies</h3>

            <a href="index.php?controller=loja&action=index">

                Catálogo completo

            </a>

            <a href="index.php?controller=loja&action=index&ofertas=1">

                Ofertas

            </a>

        </div>

        <!-- Categorias -->

        <div class="loja-footer-coluna">

            <h3>Categorias</h3>

            <?php foreach ($categorias as $categoria): ?>

                <a href="index.php?controller=loja&action=index&categoria=<?= (int) $categoria['id_categoria'] ?>">

                    <?= htmlspecialchars(
                        $categoria['nome'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

    <div class="loja-footer-final">

        &copy; <?= date('Y') ?> Loja Geekies.

    </div>

</footer>