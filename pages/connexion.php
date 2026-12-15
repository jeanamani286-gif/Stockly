<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

?>

<main class="login">

    <section class="brand">

        <div class="logo">
            ▥ <b>Stockly</b>
        </div>

        <p>
            <?= $admin ? 'Portail administration' : 'Votre espace professionnel' ?>
        </p>

    </section>

    <section class="loginbox">

        <h1>
            <?= $admin ? 'Administration' : 'Bienvenue !' ?>
        </h1>

        <p>Connectez-vous pour accéder à votre espace</p>

        <?php if ($err): ?>

            <div class="error">
                <?= h($err) ?>
            </div>

        <?php endif; ?>

        <form method="post" autocomplete="off">

            <?php token('login'); ?>

            <label>
                Numéro d’identifiant

                <input
                    type="text"
                    name="identifiant"
                    required
                    autocomplete="off"
                    placeholder="Saisissez votre identifiant"
                >

            </label>

            <label>
                Mot de passe

                <div class="pw">

                    <input
                        id="pw"
                        name="password"
                        type="password"
                        required
                        autocomplete="off"
                        placeholder="Votre mot de passe"
                    >

                    <button
                        type="button"
                        onclick="afficherMotDePasse()"
                    >
                        ◉
                    </button>

                </div>

            </label>

            <button class="primary">
                Se connecter
            </button>

        </form>

        <footer>🔒 Accès sécurisé</footer>

    </section>

</main>