<?php
require_once __DIR__ . '/journal.php';

function creer_compte($pdo, $nom, $email, $role, $motDePasse)
{
    $nom = trim($nom);
    if ($nom === '' || mb_strlen($nom) > 80) {
        throw new InvalidArgumentException('Nom obligatoire (80 caractères au maximum).');
    }
    if (email_valide($email) === null || strlen($email) > 120) {
        throw new InvalidArgumentException('Adresse e-mail invalide.');
    }

    $requete = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE LOWER(email) = LOWER(?)');
    $requete->execute([$email]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Cette adresse e-mail existe déjà.');
    }

    $requete = $pdo->prepare('SELECT id FROM roles WHERE nom = ?');
    $requete->execute([$role]);
    $roleId = $requete->fetchColumn();
    if ($roleId === false) {
        throw new InvalidArgumentException('Rôle inconnu.');
    }
    if (strlen($motDePasse) < 8) {
        throw new InvalidArgumentException('Mot de passe : 8 caractères au minimum.');
    }

    $requete = $pdo->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, role_id) VALUES (?, ?, ?, ?)');
    $requete->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT), $roleId]);
    return (int) $pdo->lastInsertId();
}
