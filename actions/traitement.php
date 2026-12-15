<?php

// Protection contre les accès directs au fichier
if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Accepter uniquement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

try {

    // Vérification du jeton de sécurité CSRF
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        throw new Exception('Session invalide.');   
    }

    // Récupération de l'action demandée
    $act = $_POST['action'] ?? '';

    // Vérification de la connexion
    if ($act !== 'login' && !$u) {
        throw new Exception('Connexion requise.');
    }

    // Liste des actions autorisées
    $actions = [
        'login'  => 'connexion.php',
        'logout' => 'deconnexion.php',
        'sale'   => 'ventes.php',
        'adjust' => 'stocks.php',
        'user'   => 'utilisateurs.php',
        'toggle' => 'activation.php',
        'delete' => 'suppression.php',
        'supplier' => 'fournisseurs.php',
        'order' => 'commandes.php',
        'assistant' => 'assistant.php',
        'conversation' => 'conversations.php',
    ];

    // Vérification de l'existence de l'action
    if (!isset($actions[$act])) {
        throw new Exception('Action inconnue.');
    }

    // Exécution de l'action demandée
    require __DIR__ . '/' . $actions[$act];

} catch (Throwable $e) {

    // Annulation de la transaction en cas d'erreur
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // Gestion des erreurs de base de données
    if ($e instanceof PDOException) {

        error_log('[Stockly] ' . $e->getMessage());

        $err = 'Erreur de base de données. Consultez le terminal PHP.';

    } else {

        // Affichage des autres erreurs
        $err = $e->getMessage();
    }
}