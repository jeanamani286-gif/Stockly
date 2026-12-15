<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Version automatique du CSS pour éviter
// les problèmes de cache du navigateur
$assistantCss = __DIR__ . '/../assets/css/assistant.css';

$assistantCssVersion = is_file($assistantCss)
    ? filemtime($assistantCss)
    : 1;

?>

<!doctype html>
<html lang="fr">

<head>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width,initial-scale=1">

    <title>Stockly</title>

    <link
        rel="stylesheet"
        href="<?= h($base) ?>assets/css/style.css"
    >

    <?php if ($page === 'assistant' && $manager): ?>

        <link
            rel="stylesheet"
            href="<?= h($base) ?>assets/css/assistant.css?v=<?= (int) $assistantCssVersion ?>"
        >

    <?php endif; ?>

</head>

<body class="<?= $admin ? 'admin' : '' ?>">