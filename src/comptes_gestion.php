<?php
// Gestion des comptes par l'administrateur. Une saisie invalide lève InvalidArgumentException
// avec un message affichable.

// Modifie le nom, l'e-mail et le rôle d'un compte (le rôle est donné par son nom).
function modifier_compte($pdo, $id, $donnees)
{
    $compte = lire_compte($pdo, $id);
    if ($compte === null) {
        throw new InvalidArgumentException('Compte inconnu.');
    }

    $nom = is_scalar($donnees['nom'] ?? null) ? trim((string) $donnees['nom']) : '';
    if ($nom === '' || mb_strlen($nom) > 80) {
        throw new InvalidArgumentException('Nom obligatoire (80 caractères au maximum).');
    }

    $email = is_string($donnees['email'] ?? null) ? trim($donnees['email']) : '';
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 120) {
        throw new InvalidArgumentException('Adresse e-mail invalide.');
    }
    $requete = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE LOWER(email) = LOWER(?) AND id <> ?');
    $requete->execute([$email, $id]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Cette adresse e-mail existe déjà.');
    }

    $requete = $pdo->prepare('SELECT id FROM roles WHERE nom = ?');
    $requete->execute([is_scalar($donnees['role'] ?? null) ? (string) $donnees['role'] : '']);
    $roleId = $requete->fetchColumn();
    if ($roleId === false) {
        throw new InvalidArgumentException('Rôle inconnu.');
    }

    // Le dernier administrateur actif ne peut pas être rétrogradé.
    if ($compte['role'] === 'administrateur' && $roleId != 1) {
        verifier_dernier_administrateur($pdo, $id, 'Impossible de retirer le rôle au dernier administrateur actif.');
    }

    $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, role_id = ? WHERE id = ?')
        ->execute([$nom, $email, $roleId, $id]);
}

// Active ou désactive un compte. Un compte ne se supprime pas (RM-09).
function changer_etat_compte($pdo, $id, $actif)
{
    $compte = lire_compte($pdo, $id);
    if ($compte === null) {
        throw new InvalidArgumentException('Compte inconnu.');
    }
    if (!$actif && $compte['role'] === 'administrateur' && $compte['actif']) {
        verifier_dernier_administrateur($pdo, $id, 'Impossible de désactiver le dernier administrateur actif.');
    }
    $pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$actif ? 1 : 0, $id]);
}

// Refuse si le compte $id est le seul administrateur actif.
function verifier_dernier_administrateur($pdo, $id, $message)
{
    $requete = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs u JOIN roles r ON r.id = u.role_id
        WHERE r.nom = 'administrateur' AND u.actif = 1 AND u.id <> ?");
    $requete->execute([$id]);
    if ($requete->fetchColumn() == 0) {
        throw new InvalidArgumentException($message);
    }
}

function lire_compte($pdo, $id)
{
    $requete = $pdo->prepare('SELECT u.id, u.nom, u.email, u.actif, r.nom AS role
        FROM utilisateurs u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $requete->execute([$id]);
    $compte = $requete->fetch();
    return $compte === false ? null : $compte;
}

// Tous les comptes, administrateurs d'abord, puis par nom.
function lister_comptes($pdo)
{
    return $pdo->query("SELECT u.id, u.nom, u.email, u.actif, r.nom AS role
        FROM utilisateurs u JOIN roles r ON r.id = u.role_id
        ORDER BY FIELD(r.nom, 'administrateur', 'responsable', 'vendeur'), u.nom")->fetchAll();
}
