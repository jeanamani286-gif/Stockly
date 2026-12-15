<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérifier les droits de l'utilisateur connecté
if (!$admin || !$u || $u['role'] !== 'admin') {
    throw new Exception('Accès refusé.');
}

// Récupérer l'identifiant du compte à supprimer
$id = (int) ($_POST['id'] ?? 0);

// Rechercher l'utilisateur
$utilisateur = q(
    'SELECT * FROM utilisateurs WHERE id = ?',
    [$id]
)->fetch();

// Vérifier que le compte existe
if (!$utilisateur) {
    throw new Exception('Utilisateur introuvable.');
}

// Protéger les comptes administrateurs
if ($utilisateur['role'] === 'admin') {
    throw new Exception(
        'Impossible de supprimer un administrateur.'
    );
}

// Vérifier si l'utilisateur possède un historique
$ventes = q(
    'SELECT COUNT(*) FROM ventes WHERE utilisateur_id = ?',
    [$id]
)->fetchColumn();

$mouvements = q(
    'SELECT COUNT(*) FROM mouvements WHERE utilisateur_id = ?',
    [$id]
)->fetchColumn();

$journal = q(
    'SELECT COUNT(*) FROM journal WHERE utilisateur_id = ?',
    [$id]
)->fetchColumn();

// Protéger les données historiques
if ($ventes > 0 || $mouvements > 0 || $journal > 0) {
    throw new Exception(
        'Cet utilisateur possède un historique. '
        . 'Veuillez désactiver son compte.'
    );
}

// Démarrer la transaction
$db->beginTransaction();

// Supprimer le compte
q(
    "DELETE FROM utilisateurs WHERE id = ? AND role <> 'admin'",
    [$id]
);

// Enregistrer la suppression dans le journal
logevent(
    $u['id'],
    'Suppression du compte ' . $utilisateur['identifiant']
);

// Valider la transaction
$db->commit();

// Redirection pour éviter la répétition de l'action
header(
    'Location: /admin/index.php?page=users&deleted=1',
    true,
    303
);

exit;