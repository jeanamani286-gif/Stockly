<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Identification du portail
$isAdminPortal = defined('ADMIN_PORTAL') && ADMIN_PORTAL;

// Séparation des sessions administrateur et employé
if ($isAdminPortal) {
    session_name('STOCKLY_ADMIN');
} else {
    session_name('STOCKLY_EMPLOYE');
}

// Configuration sécurisée des cookies
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off'
]);

// Démarrage de la session
session_start();

// Protection CSRF
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));

// Initialisation des messages
$err = '';
$notice = '';

// Expiration après 15 minutes d'inactivité
if (
    isset($_SESSION['last']) &&
    time() - $_SESSION['last'] > 900
) {
    unset($_SESSION['uid']);
}

// Actualisation de la dernière activité
$_SESSION['last'] = time();