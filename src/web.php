<?php
// À inclure en tête de chaque page : erreurs, session et contrôles d'accès.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function rediriger($url)
{
    header('Location: ' . $url);
    exit;
}

// Valeur d'un champ en texte ; vide si absent ou si ce n'est pas un texte ou un nombre
// (par exemple un tableau envoyé à la place d'une saisie).
function champ($donnees, $cle)
{
    return is_scalar($donnees[$cle] ?? null) ? (string) $donnees[$cle] : '';
}

// Message affiché une seule fois, sur la page suivante.
function poser_message($texte)
{
    $_SESSION['message'] = $texte;
}

function prendre_message()
{
    $texte = $_SESSION['message'] ?? '';
    unset($_SESSION['message']);
    return $texte;
}

function repondre_json($code, $donnees)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

// Les fichiers de public/api/ définissent REPONSE_JSON : leurs erreurs sortent en JSON.
function page_erreur($code, $message)
{
    if (defined('REPONSE_JSON')) {
        repondre_json($code, ['erreur' => $message]);
    }
    http_response_code($code);
    $titre = 'Erreur';
    require __DIR__ . '/vues/entete.php';
    echo '<div class="alert alert-danger">' . e($message) . '</div>';
    echo '<a href="index.php">Retour à l\'accueil</a>';
    require __DIR__ . '/vues/pied.php';
    exit;
}

function demarrer_session()
{
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Jeton CSRF : prouve que le formulaire vient bien de notre site.
function jeton_csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifier_csrf()
{
    $recu = $_POST['csrf'] ?? '';
    if (!is_string($recu) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $recu)) {
        page_erreur(403, 'Formulaire expiré, rechargez la page.');
    }
}

function exiger_connexion()
{
    $utilisateur = utilisateur_courant(db());
    if ($utilisateur === null) {
        if (defined('REPONSE_JSON')) {
            page_erreur(401, 'Non authentifié.');
        }
        rediriger('login.php');
    }
    return $utilisateur;
}

function exiger_permission($code)
{
    $utilisateur = exiger_connexion();
    if (!a_permission(db(), $utilisateur, $code)) {
        journaliser('acces_refuse', $utilisateur['id'], ['permission' => $code]);
        page_erreur(403, 'Accès refusé.');
    }
    return $utilisateur;
}

date_default_timezone_set('Europe/Paris');
ini_set('display_errors', '0');

// Erreur imprévue : le détail va dans le journal, l'écran reste neutre.
set_exception_handler(function ($erreur) {
    journaliser('erreur', $_SESSION['uid'] ?? null, [
        'message' => $erreur->getMessage(),
        'fichier' => $erreur->getFile(),
        'ligne' => $erreur->getLine(),
    ]);
    page_erreur(500, 'Une erreur est survenue.');
});

charger_config();
demarrer_session();
