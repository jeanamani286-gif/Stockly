<?php
require_once __DIR__ . '/journal.php';

/**
 * Enregistre une vente : contrôle du stock, paiement et déduction du stock
 * dans une seule transaction. Les quantités d'une même variante sont cumulées
 * avant le contrôle, pour qu'elle ne soit jamais vendue au-delà de son stock.
 * Un refus prévu lève DomainException ; toute autre erreur annule tout et remonte.
 */
function enregistrer_vente($pdo, $vendeurId, $modePaiement, $tauxTaxe, $lignes)
{
    if (!in_array($modePaiement, ['especes', 'carte', 'mobile', 'autre'], true)) {
        throw new DomainException('Mode de paiement inconnu.');
    }
    $taux = filter_var($tauxTaxe, FILTER_VALIDATE_FLOAT);
    if ($taux === false || $taux < 0 || $taux > 100) {
        throw new DomainException('Taux de taxe : un pourcentage entre 0 et 100 est attendu.');
    }

    $demande = [];
    foreach ($lignes as $ligne) {
        $quantite = (int) $ligne['quantite'];
        if ($quantite <= 0) {
            throw new DomainException('Quantité invalide.');
        }
        $varianteId = (int) $ligne['variante_id'];
        $demande[$varianteId] = ($demande[$varianteId] ?? 0) + $quantite;
    }
    if ($demande === []) {
        throw new DomainException('La vente est vide.');
    }

    $pdo->beginTransaction();
    try {
        $ht = 0;
        $articles = [];
        foreach ($demande as $varianteId => $quantite) {
            $requete = $pdo->prepare('SELECT v.id, v.quantite, p.nom, p.prix_vente, p.prix_achat
                FROM variantes v JOIN produits p ON p.id = v.produit_id
                WHERE v.id = ? AND v.actif = 1 AND p.actif = 1 FOR UPDATE');
            $requete->execute([$varianteId]);
            $article = $requete->fetch();
            if (!$article) {
                throw new DomainException('Produit introuvable ou désactivé.');
            }
            if ((int) $article['quantite'] < $quantite) {
                throw new DomainException("Stock insuffisant pour {$article['nom']}.");
            }
            $ht += $quantite * $article['prix_vente'];
            $articles[] = [$article, $quantite];
        }

        $taxe = round($ht * $taux / 100, 2);
        $total = $ht + $taxe;

        $requete = $pdo->prepare('INSERT INTO ventes (vendeur_id, total_ht, total_taxe, total_ttc) VALUES (?, ?, ?, ?)');
        $requete->execute([$vendeurId, $ht, $taxe, $total]);
        $venteId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO paiements (vente_id, mode, montant) VALUES (?, ?, ?)')
            ->execute([$venteId, $modePaiement, $total]);

        foreach ($articles as [$article, $quantite]) {
            $pdo->prepare('INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix_unitaire, cout_unitaire, taux_taxe)
                VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$venteId, $article['id'], $quantite, $article['prix_vente'], $article['prix_achat'], $taux]);
            $pdo->prepare('UPDATE variantes SET quantite = quantite - ? WHERE id = ?')
                ->execute([$quantite, $article['id']]);
            $pdo->prepare('INSERT INTO mouvements_stock (variante_id, type, quantite, motif, ref_type, ref_id, utilisateur_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$article['id'], 'sortie', $quantite, 'Vente', 'vente', $venteId, $vendeurId]);
        }

        $pdo->commit();
        journaliser('vente', $vendeurId, ['vente_id' => $venteId, 'total_ttc' => $total]);
        return ['vente_id' => $venteId, 'total_ttc' => $total];
    } catch (Throwable $erreur) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}

// Ventes, de la plus récente à la plus ancienne. Un vendeur ne voit que les siennes (RM-07).
// $jour (AAAA-MM-JJ) limite aux ventes de ce jour ; une date invalide est ignorée.
function lister_ventes($pdo, $vendeurId = null, $limite = 100, $jour = null)
{
    $limite = max(1, (int) $limite);
    $conditions = [];
    $parametres = [];
    if ($vendeurId !== null) {
        $conditions[] = 'v.vendeur_id = ?';
        $parametres[] = (int) $vendeurId;
    }
    if (is_string($jour) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour) && checkdate(
        (int) substr($jour, 5, 2), (int) substr($jour, 8, 2), (int) substr($jour, 0, 4))) {
        $conditions[] = 'DATE(v.date_vente) = ?';
        $parametres[] = $jour;
    }
    $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
    $requete = $pdo->prepare("SELECT v.id, v.date_vente, v.total_ht, v.total_taxe, v.total_ttc,
            u.nom AS vendeur, pa.mode
        FROM ventes v
        JOIN utilisateurs u ON u.id = v.vendeur_id
        LEFT JOIN paiements pa ON pa.vente_id = v.id
        $where
        ORDER BY v.id DESC
        LIMIT $limite");
    $requete->execute($parametres);
    return $requete->fetchAll();
}

// Lignes d'une vente, pour le détail affiché sur l'historique.
function lignes_vente($pdo, $venteId)
{
    $requete = $pdo->prepare('SELECT p.nom, v.libelle, l.quantite, l.prix_unitaire, l.taux_taxe
        FROM lignes_vente l
        JOIN variantes v ON v.id = l.variante_id
        JOIN produits p ON p.id = v.produit_id
        WHERE l.vente_id = ?
        ORDER BY l.id');
    $requete->execute([$venteId]);
    return $requete->fetchAll();
}
