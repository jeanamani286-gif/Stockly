<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Récupération de l'utilisateur connecté
$u = isset($_SESSION['uid'])
    ? q(
        'SELECT * FROM utilisateurs WHERE id=? AND actif=1',
        [$_SESSION['uid']]
    )->fetch()
    : false;

// Vérification du portail de connexion
if ($u && (($u['role'] === 'admin') !== $admin)) {
    $u = false;
}

// Navigation
$page = $_GET['page'] ?? 'dashboard';

// Vérification du rôle
$manager = $u && in_array(
    $u['role'],
    ['responsable', 'admin'],
    true
);

// Pages accessibles aux utilisateurs connectés
$allowed = [
    'dashboard',
    'sale',
    'history'
];

// Pages réservées au responsable et à l'administrateur
if ($manager) {
    $allowed = array_merge($allowed, [
        'stock',
        'suppliers',
        'assistant'
    ]);
}

// Pages réservées à l'administrateur
if ($admin && $u && $u['role'] === 'admin') {
    $allowed = array_merge($allowed, [
        'users',
        'journal'
    ]);
}

// Protection contre les accès non autorisés
if ($u && !in_array($page, $allowed, true)) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Restriction des données selon le rôle
$where = $manager
    ? '1=1'
    : 'utilisateur_id=' . (int)($u['id'] ?? 0);