<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if ($act === 'login') {

    // Récupération de l'identifiant et du mot de passe
    $id = strtoupper(trim($_POST['identifiant'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Vérification du blocage temporaire
    if (($_SESSION['blocked'] ?? 0) > time()) {
        throw new Exception('Réessayez dans cinq minutes.');
    }

    // Recherche de l'utilisateur actif
    $x = q(
        'SELECT * FROM utilisateurs WHERE identifiant = ? AND actif = 1',
        [$id]
    )->fetch();

    // Vérification des identifiants et du portail
    if (
        !$x ||
        !password_verify($password, $x['mot_de_passe']) ||
        (($x['role'] === 'admin') !== $admin)
    ) {

        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;

        if ($_SESSION['fails'] >= 5) {
            $_SESSION['blocked'] = time() + 300;
            $_SESSION['fails'] = 0;
        }

        logevent(null, 'Connexion refusée');

        throw new Exception(
            'Identifiant ou mot de passe incorrect.'
        );
    }

    // Enregistrement de la connexion dans le journal
    logevent($x['id'], 'Connexion');

    // Création de la session utilisateur
    session_regenerate_id(true);

    $_SESSION['uid'] = $x['id'];
    $_SESSION['fails'] = 0;
    $_SESSION['last'] = time();

    unset($_SESSION['blocked']);

    // Redirection selon le rôle de l'utilisateur
    if ($x['role'] === 'admin') {
        header(
            'Location: /admin/index.php?page=dashboard',
            true,
            303
        );
    } else {
        header(
            'Location: /index.php?page=dashboard',
            true,
            303
        );
    }

    exit;
}