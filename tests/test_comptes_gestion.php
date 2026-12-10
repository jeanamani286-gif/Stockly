<?php
// Gestion des comptes : modification, activation, dernier administrateur (F-02, F-03, RM-09, T-03, T-04).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/comptes.php';
require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/comptes_gestion.php';

$pdo = base_test();
recreer_base($pdo);
$admin = creer_compte($pdo, 'Alice', 'alice@boutique.test', 'administrateur', 'MotDePasse1');
$resp = creer_compte($pdo, 'Bruno', 'bruno@boutique.test', 'responsable', 'MotDePasse2');
$vendeur = creer_compte($pdo, 'Chloé', 'chloe@boutique.test', 'vendeur', 'MotDePasse3');

function refuse($fonction, $message)
{
    try {
        $fonction();
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
    throw new RuntimeException("$message : aucun refus");
}

function role_de($pdo, $id)
{
    return $pdo->query("SELECT r.nom FROM utilisateurs u JOIN roles r ON r.id = u.role_id WHERE u.id = $id")->fetchColumn();
}

// Modification : nom, e-mail et rôle.
modifier_compte($pdo, $resp, ['nom' => 'Bruno Martin', 'email' => 'bruno.martin@boutique.test', 'role' => 'vendeur']);
egal('vendeur', role_de($pdo, $resp), 'rôle modifié :');
egal('Bruno Martin', $pdo->query("SELECT nom FROM utilisateurs WHERE id = $resp")->fetchColumn(), 'nom modifié :');

// T-04 : une adresse déjà prise est refusée, casse ignorée ; le compte garde sa propre adresse.
refuse(function () use ($pdo, $resp) { modifier_compte($pdo, $resp, ['nom' => 'B', 'email' => 'ALICE@boutique.test', 'role' => 'vendeur']); }, 'e-mail déjà pris');
modifier_compte($pdo, $resp, ['nom' => 'Bruno Martin', 'email' => 'bruno.martin@boutique.test', 'role' => 'vendeur']);
egal('bruno.martin@boutique.test', $pdo->query("SELECT email FROM utilisateurs WHERE id = $resp")->fetchColumn(), 'garder sa propre adresse est permis :');

// Saisies invalides.
refuse(function () use ($pdo, $resp) { modifier_compte($pdo, $resp, ['nom' => '  ', 'email' => 'b@boutique.test', 'role' => 'vendeur']); }, 'nom vide');
refuse(function () use ($pdo, $resp) { modifier_compte($pdo, $resp, ['nom' => 'B', 'email' => 'pas-une-adresse', 'role' => 'vendeur']); }, 'e-mail invalide');
refuse(function () use ($pdo, $resp) { modifier_compte($pdo, $resp, ['nom' => 'B', 'email' => 'b@boutique.test', 'role' => 'directeur']); }, 'rôle inconnu');
refuse(function () use ($pdo) { modifier_compte($pdo, 999, ['nom' => 'X', 'email' => 'x@boutique.test', 'role' => 'vendeur']); }, 'compte inconnu');
egal('vendeur', role_de($pdo, $resp), 'rôle inchangé après les refus :');

// T-03 : un compte désactivé ne peut plus se connecter ; il se réactive.
changer_etat_compte($pdo, $resp, 0);
egal(false, connecter($pdo, 'bruno.martin@boutique.test', 'MotDePasse2'), 'compte désactivé (T-03) :');
changer_etat_compte($pdo, $resp, 1);
egal(true, connecter($pdo, 'bruno.martin@boutique.test', 'MotDePasse2'), 'compte réactivé :');
$_SESSION = [];

// RM-09 : le compte n'est pas supprimé.
egal(3, (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn(), 'comptes conservés :');

// Dernier administrateur actif : protégé contre la désactivation et la rétrogradation.
$message = refuse(function () use ($pdo, $admin) { changer_etat_compte($pdo, $admin, 0); }, 'désactivation du dernier administrateur');
egal(true, strpos($message, 'administrateur') !== false, 'message sur le dernier administrateur :');
refuse(function () use ($pdo, $admin) { modifier_compte($pdo, $admin, ['nom' => 'Alice', 'email' => 'alice@boutique.test', 'role' => 'responsable']); }, 'rétrogradation du dernier administrateur');
egal('administrateur', role_de($pdo, $admin), 'administrateur toujours administrateur :');

// Avec un second administrateur, le premier peut être désactivé.
$second = creer_compte($pdo, 'Denis', 'denis@boutique.test', 'administrateur', 'MotDePasse4');
changer_etat_compte($pdo, $admin, 0);
egal(0, (int) $pdo->query("SELECT actif FROM utilisateurs WHERE id = $admin")->fetchColumn(), 'premier administrateur désactivé :');
refuse(function () use ($pdo, $second) { changer_etat_compte($pdo, $second, 0); }, 'désactivation du dernier administrateur actif');
changer_etat_compte($pdo, $admin, 1);

// Liste des comptes pour l'écran de gestion.
egal(['Alice', 'Denis', 'Bruno Martin', 'Chloé'], array_column(lister_comptes($pdo), 'nom'), 'liste : administrateurs, puis vendeurs (par nom) :');
egal('administrateur', lister_comptes($pdo)[0]['role'], 'rôle affiché dans la liste :');
