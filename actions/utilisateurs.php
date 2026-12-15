<?php

// Protection contre les accès directs
if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérification des droits administrateur
if (!$admin || !$u || $u['role'] !== 'admin') {
    throw new Exception('Accès refusé.');
}

// Récupération des informations du formulaire
$nom = trim($_POST['nom'] ?? '');
$pr = trim($_POST['prenoms'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

// Vérification des informations
if (
    !$nom ||
    !$pr ||
    strlen($password) < 8 ||
    !in_array($role, ['vendeur', 'responsable'], true)
) {
    throw new Exception('Données invalides.');
}

// Verrouillage temporaire pour éviter les créations simultanées
$verrou = q(
    "SELECT GET_LOCK('stockly_creation_utilisateur', 10)"
)->fetchColumn();

if ((int) $verrou !== 1) {
    throw new Exception('Veuillez réessayer.');
}

try {

    // Démarrage de la transaction
    $db->beginTransaction();

    // Vérification des comptes déjà existants
    $existe = q(
        'SELECT COUNT(*) FROM utilisateurs
         WHERE nom = ? AND prenoms = ?',
        [$nom, $pr]
    )->fetchColumn();

    if ($existe > 0) {
        throw new Exception(
            'Un utilisateur portant ce nom et ces prénoms existe déjà.'
        );
    }

    // Récupération des identifiants existants
    $utilisateurs = q(
        'SELECT identifiant FROM utilisateurs'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Numéros réservés
    // 0000 : administrateur
    // 0006 : ancien emplacement technique de l'administrateur
    $numerosUtilises = [0 => true, 6 => true];

    // Recherche des numéros déjà attribués
    foreach ($utilisateurs as $utilisateur) {

        if (preg_match(
            '/(\d+)$/',
            $utilisateur['identifiant'],
            $resultat
        )) {

            $numero = (int) $resultat[1];

            $numerosUtilises[$numero] = true;
        }
    }

    // Recherche du premier numéro disponible
    $numero = 1;

    while (isset($numerosUtilises[$numero])) {
        $numero++;
    }

    // Récupération des initiales
    $initiales = mb_strtoupper(
        mb_substr($nom, 0, 1) .
        mb_substr($pr, 0, 1)
    );

    // Génération de l'identifiant professionnel
    $ident = $initiales . str_pad(
        $numero,
        4,
        '0',
        STR_PAD_LEFT
    );

    // Hachage du mot de passe
    $hash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Enregistrement du nouvel utilisateur
    q(
        'INSERT INTO utilisateurs
        (nom, prenoms, identifiant, mot_de_passe, role)
        VALUES (?, ?, ?, ?, ?)',
        [$nom, $pr, $ident, $hash, $role]
    );

    // Validation de la transaction
    $db->commit();

} catch (Throwable $e) {

    // Annulation en cas d'erreur
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    throw $e;

} finally {

    // Libération du verrou
    q("SELECT RELEASE_LOCK('stockly_creation_utilisateur')");
}

// Redirection pour éviter les doublons lors de l'actualisation
header('Location: /admin/index.php?page=users', true, 303);
exit;