<?php
// Produits, catégories et variantes. Une saisie invalide lève InvalidArgumentException
// avec un message affichable à l'utilisateur.

function creer_categorie($pdo, $nom)
{
    $nom = is_string($nom) ? trim($nom) : '';
    if ($nom === '' || mb_strlen($nom) > 80) {
        throw new InvalidArgumentException('Nom de catégorie obligatoire (80 caractères au maximum).');
    }
    $requete = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE LOWER(nom) = LOWER(?)');
    $requete->execute([$nom]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Cette catégorie existe déjà.');
    }
    $pdo->prepare('INSERT INTO categories (nom) VALUES (?)')->execute([$nom]);
    return (int) $pdo->lastInsertId();
}

function lister_categories($pdo)
{
    return $pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
}

// Contrôle les champs d'un produit et les renvoie propres (prix arrondis, textes sans espaces).
function verifier_produit($pdo, $donnees, $idActuel = 0)
{
    $reference = is_string($donnees['reference'] ?? null) ? trim($donnees['reference']) : '';
    if ($reference === '' || mb_strlen($reference) > 50) {
        throw new InvalidArgumentException('Référence obligatoire (50 caractères au maximum).');
    }
    $nom = is_string($donnees['nom'] ?? null) ? trim($donnees['nom']) : '';
    if ($nom === '' || mb_strlen($nom) > 120) {
        throw new InvalidArgumentException('Nom obligatoire (120 caractères au maximum).');
    }

    $requete = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE LOWER(reference) = LOWER(?) AND id <> ?');
    $requete->execute([$reference, $idActuel]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Cette référence existe déjà.');
    }

    $categorieId = $donnees['categorie_id'] ?? null;
    if ($categorieId === '' || $categorieId === null) {
        $categorieId = null;
    } elseif (!is_scalar($categorieId)) {
        throw new InvalidArgumentException('Catégorie inconnue.');
    } else {
        $requete = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $requete->execute([(int) $categorieId]);
        if ($requete->fetchColumn() == 0) {
            throw new InvalidArgumentException('Catégorie inconnue.');
        }
        $categorieId = (int) $categorieId;
    }

    $prix = [];
    foreach (['prix_achat' => 'Prix d\'achat', 'prix_vente' => 'Prix de vente'] as $champ => $libelle) {
        $valeur = str_replace(',', '.', trim((string) ($donnees[$champ] ?? '')));
        if (!is_numeric($valeur) || $valeur < 0 || $valeur > 9999999999) {
            throw new InvalidArgumentException("$libelle : un nombre positif ou nul est attendu.");
        }
        $prix[$champ] = round((float) $valeur, 2);
    }

    $seuil = trim((string) ($donnees['seuil_min'] ?? ''));
    $seuil = $seuil === '' ? 0 : filter_var($seuil, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    if ($seuil === false) {
        throw new InvalidArgumentException('Seuil minimal : un nombre entier positif ou nul est attendu.');
    }

    return ['reference' => $reference, 'nom' => $nom, 'categorie_id' => $categorieId,
        'prix_achat' => $prix['prix_achat'], 'prix_vente' => $prix['prix_vente'], 'seuil_min' => $seuil];
}

// Crée le produit avec une variante « Standard » au stock de 0 : le stock ne bouge que par des mouvements.
function creer_produit($pdo, $donnees)
{
    $p = verifier_produit($pdo, $donnees);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO produits (reference, nom, categorie_id, prix_achat, prix_vente, seuil_min)
            VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$p['reference'], $p['nom'], $p['categorie_id'], $p['prix_achat'], $p['prix_vente'], $p['seuil_min']]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO variantes (produit_id, libelle, quantite) VALUES (?, 'Standard', 0)")->execute([$id]);
        $pdo->commit();
        return $id;
    } catch (Throwable $erreur) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}

function lire_produit($pdo, $id)
{
    $requete = $pdo->prepare('SELECT * FROM produits WHERE id = ?');
    $requete->execute([$id]);
    $produit = $requete->fetch();
    return $produit === false ? null : $produit;
}

function modifier_produit($pdo, $id, $donnees)
{
    if (lire_produit($pdo, $id) === null) {
        throw new InvalidArgumentException('Produit inconnu.');
    }
    $p = verifier_produit($pdo, $donnees, $id);
    $pdo->prepare('UPDATE produits SET reference = ?, nom = ?, categorie_id = ?, prix_achat = ?, prix_vente = ?, seuil_min = ?
        WHERE id = ?')
        ->execute([$p['reference'], $p['nom'], $p['categorie_id'], $p['prix_achat'], $p['prix_vente'], $p['seuil_min'], $id]);
}

// Un produit ne se supprime pas (RM-11) : il devient inactif et n'est plus vendable.
function desactiver_produit($pdo, $id)
{
    definir_etat_produit($pdo, $id, 0);
}

function reactiver_produit($pdo, $id)
{
    definir_etat_produit($pdo, $id, 1);
}

function definir_etat_produit($pdo, $id, $actif)
{
    if (lire_produit($pdo, $id) === null) {
        throw new InvalidArgumentException('Produit inconnu.');
    }
    $pdo->prepare('UPDATE produits SET actif = ? WHERE id = ?')->execute([$actif, $id]);
}

// Recherche par nom ou référence ; % et _ sont cherchés comme de simples caractères.
function rechercher_produits($pdo, $texte = '')
{
    $motif = '%' . addcslashes(trim((string) $texte), '%_\\') . '%';
    $requete = $pdo->prepare('SELECT p.id, p.reference, p.nom, c.nom AS categorie, p.prix_achat, p.prix_vente,
            p.seuil_min, p.actif, COALESCE(SUM(v.quantite), 0) AS stock
        FROM produits p
        LEFT JOIN categories c ON c.id = p.categorie_id
        LEFT JOIN variantes v ON v.produit_id = p.id
        WHERE p.nom LIKE ? OR p.reference LIKE ?
        GROUP BY p.id, c.nom
        ORDER BY p.nom');
    $requete->execute([$motif, $motif]);
    return $requete->fetchAll();
}

function lister_variantes($pdo, $produitId)
{
    $requete = $pdo->prepare('SELECT id, libelle, quantite, actif FROM variantes WHERE produit_id = ? ORDER BY id');
    $requete->execute([$produitId]);
    return $requete->fetchAll();
}

// Une nouvelle variante démarre à 0 : son stock se règle ensuite par un ajustement.
function ajouter_variante($pdo, $produitId, $libelle)
{
    if (lire_produit($pdo, $produitId) === null) {
        throw new InvalidArgumentException('Produit inconnu.');
    }
    $libelle = is_string($libelle) ? trim($libelle) : '';
    if ($libelle === '' || mb_strlen($libelle) > 80) {
        throw new InvalidArgumentException('Libellé de variante obligatoire (80 caractères au maximum).');
    }
    $requete = $pdo->prepare('SELECT COUNT(*) FROM variantes WHERE produit_id = ? AND LOWER(libelle) = LOWER(?)');
    $requete->execute([$produitId, $libelle]);
    if ($requete->fetchColumn() > 0) {
        throw new InvalidArgumentException('Ce produit a déjà une variante de ce nom.');
    }
    $pdo->prepare('INSERT INTO variantes (produit_id, libelle, quantite) VALUES (?, ?, 0)')->execute([$produitId, $libelle]);
    return (int) $pdo->lastInsertId();
}
