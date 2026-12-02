<?php
// Stock : ajustements avec motif, historique des mouvements, alertes.
// Une saisie invalide lève InvalidArgumentException avec un message affichable.

// Ajoute (ou retire, si la différence est négative) du stock et écrit un mouvement.
// Le stock ne peut jamais devenir négatif (RM-03). Renvoie le nouveau stock.
function ajuster_stock($pdo, $varianteId, $difference, $motif, $utilisateurId)
{
    $difference = is_scalar($difference)
        ? filter_var(trim((string) $difference), FILTER_VALIDATE_INT, ['options' => ['min_range' => -1000000, 'max_range' => 1000000]])
        : false;
    if ($difference === false || $difference === 0) {
        throw new InvalidArgumentException('Différence : un nombre entier non nul est attendu.');
    }
    $motif = is_string($motif) ? trim($motif) : '';
    if ($motif === '' || mb_strlen($motif) > 150) {
        throw new InvalidArgumentException('Motif obligatoire (150 caractères au maximum).');
    }

    $pdo->beginTransaction();
    try {
        $requete = $pdo->prepare('SELECT quantite FROM variantes WHERE id = ? FOR UPDATE');
        $requete->execute([$varianteId]);
        $quantite = $requete->fetchColumn();
        if ($quantite === false) {
            throw new InvalidArgumentException('Variante inconnue.');
        }
        $nouveau = (int) $quantite + $difference;
        if ($nouveau < 0) {
            throw new InvalidArgumentException("Stock insuffisant : il reste $quantite unité(s), impossible d'en retirer " . abs($difference) . '.');
        }

        $pdo->prepare('UPDATE variantes SET quantite = ? WHERE id = ?')->execute([$nouveau, $varianteId]);
        $pdo->prepare('INSERT INTO mouvements_stock (variante_id, type, quantite, motif, utilisateur_id)
            VALUES (?, ?, ?, ?, ?)')
            ->execute([$varianteId, 'ajustement', $difference, $motif, $utilisateurId]);
        $pdo->commit();
        return $nouveau;
    } catch (Throwable $erreur) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}

// Mouvements d'une variante, du plus récent au plus ancien (F-08).
function historique_mouvements($pdo, $varianteId, $limite = 50)
{
    $limite = max(1, (int) $limite);
    $requete = $pdo->prepare("SELECT m.id, m.type, m.quantite, m.motif, m.date_mvt, u.nom AS utilisateur
        FROM mouvements_stock m
        LEFT JOIN utilisateurs u ON u.id = m.utilisateur_id
        WHERE m.variante_id = ?
        ORDER BY m.id DESC
        LIMIT $limite");
    $requete->execute([$varianteId]);
    return $requete->fetchAll();
}

// Variantes dont le stock est au seuil minimal du produit ou en dessous (F-10).
// Les ruptures (stock à 0) passent en premier.
function alertes_stock($pdo)
{
    return $pdo->query("SELECT v.id AS variante_id, p.id AS produit_id, p.reference, p.nom, v.libelle,
            v.quantite, p.seuil_min,
            CASE WHEN v.quantite = 0 THEN 'rupture' ELSE 'faible' END AS niveau
        FROM variantes v JOIN produits p ON p.id = v.produit_id
        WHERE v.actif = 1 AND p.actif = 1 AND v.quantite <= p.seuil_min
        ORDER BY (v.quantite = 0) DESC, v.quantite, p.nom, v.id")->fetchAll();
}

// Produit et libellé d'une variante ; null si elle n'existe pas.
function lire_variante($pdo, $varianteId)
{
    $requete = $pdo->prepare('SELECT v.id, v.libelle, v.quantite, p.reference, p.nom
        FROM variantes v JOIN produits p ON p.id = v.produit_id WHERE v.id = ?');
    $requete->execute([$varianteId]);
    $variante = $requete->fetch();
    return $variante === false ? null : $variante;
}

// Stock de toutes les variantes des produits actifs, avec recherche par nom ou référence.
function lister_stock($pdo, $texte = '')
{
    $motif = '%' . addcslashes(trim((string) $texte), '%_\\') . '%';
    $requete = $pdo->prepare('SELECT v.id AS variante_id, p.id AS produit_id, p.reference, p.nom, v.libelle,
            v.quantite, p.seuil_min
        FROM variantes v JOIN produits p ON p.id = v.produit_id
        WHERE v.actif = 1 AND p.actif = 1 AND (p.nom LIKE ? OR p.reference LIKE ?)
        ORDER BY p.nom, v.id');
    $requete->execute([$motif, $motif]);
    return $requete->fetchAll();
}
