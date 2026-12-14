<?php
if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Stockly</title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body class="<?= $admin ? 'admin' : '' ?>">
