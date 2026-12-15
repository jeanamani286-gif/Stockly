<?php

// Nouveau mot de passe administrateur
$mot_de_passe = "admin12";

// Génération du hachage bcrypt
$hash = password_hash($mot_de_passe, PASSWORD_BCRYPT, [
    'cost' => 12
]);

// Affichage du hachage
echo $hash . PHP_EOL;