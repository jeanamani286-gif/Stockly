<?php
// Usage : php bin/creer_compte.php
if (PHP_SAPI !== 'cli') {
    exit('Ce script se lance en ligne de commande.');
}
require dirname(__DIR__) . '/src/config.php';
require dirname(__DIR__) . '/src/db.php';
require dirname(__DIR__) . '/src/comptes.php';

function demander($question)
{
    echo $question;
    return trim((string) fgets(STDIN));
}

$nom = demander('Nom : ');
$email = demander('E-mail : ');
$role = demander('Rôle (administrateur, responsable, vendeur) : ');
$motDePasse = demander("Mot de passe (visible à l'écran) : ");

try {
    $id = creer_compte(db(), $nom, $email, $role, $motDePasse);
    echo "Compte créé (n° $id).\n";
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
} catch (PDOException $e) {
    fwrite(STDERR, "Base inaccessible : vérifie config/config.php et que la base boutique existe.\n");
    exit(1);
}
