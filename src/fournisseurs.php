<?php
// Fournisseurs : création, modification et liste. Une saisie invalide lève
// InvalidArgumentException avec un message affichable.

// Contrôle les champs d'un fournisseur. Téléphone et e-mail sont facultatifs (null si vides).
function verifier_fournisseur($pdo, $donnees, $idActuel = 0)
{
    $nom = is_scalar($donnees['nom'] ?? null) ? trim((string) $donnees['nom']) : '';
    if ($nom === '' || mb_strlen($nom) > 120) {
        throw new InvalidArgumentException('Nom obligatoire (120 caractères au maximum).');
    }

    $requete = $pdo->prepare('SELECT COUNT(*) FROM fournisseurs WHERE LOWER(nom) = LOWER(?) AND id <> ?');
    $requete->execute([$nom, $idActuel]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Un fournisseur porte déjà ce nom.');
    }

    if (isset($donnees['telephone']) && !is_scalar($donnees['telephone'])) {
        throw new InvalidArgumentException('Téléphone invalide.');
    }
    $telephone = trim((string) ($donnees['telephone'] ?? ''));
    if (mb_strlen($telephone) > 30) {
        throw new InvalidArgumentException('Téléphone : 30 caractères au maximum.');
    }

    if (isset($donnees['email']) && !is_scalar($donnees['email'])) {
        throw new InvalidArgumentException('Adresse e-mail invalide.');
    }
    $email = trim((string) ($donnees['email'] ?? ''));
    if ($email !== '' && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 120)) {
        throw new InvalidArgumentException('Adresse e-mail invalide.');
    }

    return [
        'nom' => $nom,
        'telephone' => $telephone === '' ? null : $telephone,
        'email' => $email === '' ? null : $email,
    ];
}

function creer_fournisseur($pdo, $donnees)
{
    $f = verifier_fournisseur($pdo, $donnees);
    $pdo->prepare('INSERT INTO fournisseurs (nom, telephone, email) VALUES (?, ?, ?)')
        ->execute([$f['nom'], $f['telephone'], $f['email']]);
    return (int) $pdo->lastInsertId();
}

function modifier_fournisseur($pdo, $id, $donnees)
{
    if (lire_fournisseur($pdo, $id) === null) {
        throw new InvalidArgumentException('Fournisseur inconnu.');
    }
    $f = verifier_fournisseur($pdo, $donnees, $id);
    $pdo->prepare('UPDATE fournisseurs SET nom = ?, telephone = ?, email = ? WHERE id = ?')
        ->execute([$f['nom'], $f['telephone'], $f['email'], $id]);
}

function lire_fournisseur($pdo, $id)
{
    $requete = $pdo->prepare('SELECT id, nom, telephone, email FROM fournisseurs WHERE id = ?');
    $requete->execute([$id]);
    $fournisseur = $requete->fetch();
    return $fournisseur === false ? null : $fournisseur;
}

function lister_fournisseurs($pdo)
{
    return $pdo->query('SELECT id, nom, telephone, email FROM fournisseurs ORDER BY nom')->fetchAll();
}
