<?php
require_once __DIR__ . '/journal.php';

// Même réponse pour mot de passe faux, e-mail inconnu et compte désactivé.
function connecter($pdo, $email, $motDePasse)
{
    $email = email_valide($email);
    $utilisateur = false;
    if ($email !== null && is_string($motDePasse)) {
        $requete = $pdo->prepare('SELECT id, mot_de_passe FROM utilisateurs WHERE email = ? AND actif = 1');
        $requete->execute([$email]);
        $utilisateur = $requete->fetch();
    }

    if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
        journaliser('connexion_echec', null, ['email' => $email]);
        return false;
    }

    // Nouvel identifiant de session : empêche la fixation de session.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['uid'] = (int) $utilisateur['id'];
    journaliser('connexion_reussie', $_SESSION['uid']);
    return true;
}

// Relu en base à chaque appel : un compte désactivé perd l'accès immédiatement.
function utilisateur_courant($pdo)
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $requete = $pdo->prepare('SELECT u.id, u.nom, u.email, u.role_id, r.nom AS role
        FROM utilisateurs u JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? AND u.actif = 1');
    $requete->execute([$_SESSION['uid']]);
    $utilisateur = $requete->fetch();
    if (!$utilisateur) {
        unset($_SESSION['uid']);
        return null;
    }
    return $utilisateur;
}

function a_permission($pdo, $utilisateur, $code)
{
    $requete = $pdo->prepare('SELECT COUNT(*) FROM role_permissions rp
        JOIN permissions p ON p.id = rp.permission_id
        WHERE rp.role_id = ? AND p.code = ?');
    $requete->execute([$utilisateur['role_id'], $code]);
    return $requete->fetchColumn() > 0;
}

function deconnecter()
{
    $id = $_SESSION['uid'] ?? null;
    $_SESSION = [];
    journaliser('deconnexion', $id);
}
