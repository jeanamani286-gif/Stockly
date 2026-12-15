<?php

// Point d'entrée : charge les modules et affiche la page autorisée.
define('STOCKLY_APP', true);

require __DIR__ . '/includes/session.php';
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/actions/traitement.php';

// Liste des pages de Stockly
$pages = [
    'dashboard' => 'dashboard.php',
    'sale' => 'ventes.php',
    'history' => 'historique.php',
    'stock' => 'stocks.php',
    'suppliers' => 'fournisseurs.php',
    'users' => 'utilisateurs.php',
    'journal' => 'journal.php',
    'assistant' => 'assistant.php'
];

require __DIR__ . '/includes/head.php';

if (!$u) {

    require __DIR__ . '/pages/connexion.php';

} else {

    require __DIR__ . '/includes/header.php';

    echo '<div class="layout">';

    require __DIR__ . '/includes/sidebar.php';

    echo '<main class="content">';

    if ($err) {
        echo '<div class="error">' . h($err) . '</div>';
    }

    if ($notice) {
        echo '<div class="notice">' . h($notice) . '</div>';
    }

    require __DIR__ . '/pages/' . $pages[$page];

    echo '</main></div>';
}

require __DIR__ . '/includes/footer.php';