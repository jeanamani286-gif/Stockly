<?php
require __DIR__ . '/outils.php';
require dirname(__DIR__) . '/src/comptes.php';
require dirname(__DIR__) . '/src/auth.php';

$journal = sys_get_temp_dir() . '/stockly_auth_test.log';
@unlink($journal);
putenv('STOCKLY_JOURNAL=' . $journal);
$_SESSION = [];

$pdo = base_test();
recreer_base($pdo);

$admin = creer_compte($pdo, 'Alice', 'alice@boutique.test', 'administrateur', 'MotDePasse1');
$resp = creer_compte($pdo, 'Bruno', 'bruno@boutique.test', 'responsable', 'MotDePasse2');
$vendeur = creer_compte($pdo, 'Chloé', 'chloe@boutique.test', 'vendeur', 'MotDePasse3');

// Les trois rôles se connectent.
verifier(connecter($pdo, 'alice@boutique.test', 'MotDePasse1'), 'administrateur refusé');
egal('administrateur', utilisateur_courant($pdo)['role'], 'rôle administrateur :');
$_SESSION = [];
verifier(connecter($pdo, 'bruno@boutique.test', 'MotDePasse2'), 'responsable refusé');
egal('responsable', utilisateur_courant($pdo)['role'], 'rôle responsable :');
$_SESSION = [];
verifier(connecter($pdo, 'chloe@boutique.test', 'MotDePasse3'), 'vendeur refusé');
egal('vendeur', utilisateur_courant($pdo)['role'], 'rôle vendeur :');

// Mauvais mot de passe : refusé, journalisé, sans le mot de passe.
$_SESSION = [];
verifier(!connecter($pdo, 'bruno@boutique.test', 'mauvais'), 'mauvais mot de passe accepté');
verifier(!isset($_SESSION['uid']), 'session ouverte après un échec');
$texte = file_get_contents($journal);
verifier(strpos($texte, 'connexion_echec') !== false, 'échec non journalisé');
verifier(strpos($texte, 'mauvais') === false, 'mot de passe écrit dans le journal');

// E-mail inconnu, et saisie qui n'est pas une chaîne.
verifier(!connecter($pdo, 'inconnu@boutique.test', 'MotDePasse1'), 'e-mail inconnu accepté');
verifier(!connecter($pdo, ['tableau'], 'MotDePasse1'), 'saisie en tableau acceptée');

// Compte désactivé : refusé, et la session ouverte est coupée.
$pdo->exec("UPDATE utilisateurs SET actif = 0 WHERE id = $vendeur");
$_SESSION = [];
verifier(!connecter($pdo, 'chloe@boutique.test', 'MotDePasse3'), 'compte désactivé accepté');
$pdo->exec("UPDATE utilisateurs SET actif = 1 WHERE id = $vendeur");

$_SESSION = [];
verifier(connecter($pdo, 'chloe@boutique.test', 'MotDePasse3'), 'vendeur refusé avant désactivation');
$pdo->exec("UPDATE utilisateurs SET actif = 0 WHERE id = $vendeur");
egal(null, utilisateur_courant($pdo), 'session encore ouverte après désactivation :');
$pdo->exec("UPDATE utilisateurs SET actif = 1 WHERE id = $vendeur");

// Permissions : le vendeur ne gère ni les produits ni les comptes.
$liste = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ?');
$liste->execute([$vendeur]);
$vendeurLigne = $liste->fetch();
$liste->execute([$resp]);
$respLigne = $liste->fetch();
verifier(a_permission($pdo, $vendeurLigne, 'sales.create'), 'vendeur sans sales.create');
verifier(!a_permission($pdo, $vendeurLigne, 'products.manage'), 'vendeur gère les produits');
verifier(!a_permission($pdo, $vendeurLigne, 'users.manage'), 'vendeur gère les comptes');
verifier(a_permission($pdo, $respLigne, 'products.manage'), 'responsable sans products.manage');
verifier(!a_permission($pdo, $respLigne, 'users.manage'), 'responsable gère les comptes');

// Le mot de passe est haché.
$hash = $pdo->query("SELECT mot_de_passe FROM utilisateurs WHERE id = $admin")->fetchColumn();
verifier($hash !== 'MotDePasse1' && password_verify('MotDePasse1', $hash), 'mot de passe non haché');

// Création de compte : les refus.
attendre_erreur(function () use ($pdo) {
    creer_compte($pdo, '  ', 'vide@boutique.test', 'vendeur', 'MotDePasse1');
}, 'InvalidArgumentException');
attendre_erreur(function () use ($pdo) {
    creer_compte($pdo, 'Nom', 'pas-un-email', 'vendeur', 'MotDePasse1');
}, 'InvalidArgumentException');
attendre_erreur(function () use ($pdo) {
    creer_compte($pdo, 'Doublon', 'ALICE@boutique.test', 'vendeur', 'MotDePasse1');
}, 'InvalidArgumentException');
attendre_erreur(function () use ($pdo) {
    creer_compte($pdo, 'Nom', 'nouveau@boutique.test', 'directeur', 'MotDePasse1');
}, 'InvalidArgumentException');
attendre_erreur(function () use ($pdo) {
    creer_compte($pdo, 'Nom', 'court@boutique.test', 'vendeur', 'court');
}, 'InvalidArgumentException');

// Déconnexion.
$_SESSION = [];
connecter($pdo, 'alice@boutique.test', 'MotDePasse1');
deconnecter();
egal(null, utilisateur_courant($pdo), 'après déconnexion :');

unlink($journal);
echo "auth : OK\n";
