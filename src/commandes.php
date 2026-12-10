<?php
// Commandes fournisseur. Une commande ne modifie jamais le stock (RM-04) : le stock n'augmente
// qu'à la réception (tâche suivante). Une saisie invalide lève InvalidArgumentException.

// Crée une commande « commandée ». $lignes : tableau de ['variante_id' => int, 'quantite' => int].
// Le coût d'achat est figé sur chaque ligne au moment de la commande.
function creer_commande($pdo, $fournisseurId, $lignes)
{
    $requete = $pdo->prepare('SELECT COUNT(*) FROM fournisseurs WHERE id = ?');
    $requete->execute([(int) $fournisseurId]);
    if ($requete->fetchColumn() == 0) {
        throw new InvalidArgumentException('Fournisseur inconnu.');
    }
    if (!is_array($lignes) || $lignes === []) {
        throw new InvalidArgumentException('La commande est vide : ajoutez au moins un article.');
    }

    $vues = [];
    $preparees = [];
    foreach ($lignes as $ligne) {
        $quantite = is_scalar($ligne['quantite'] ?? null) ? filter_var($ligne['quantite'], FILTER_VALIDATE_INT) : false;
        if ($quantite === false || $quantite <= 0) {
            throw new InvalidArgumentException('Quantité invalide : un nombre entier supérieur à 0 est attendu.');
        }
        $varianteId = is_scalar($ligne['variante_id'] ?? null) ? (int) $ligne['variante_id'] : 0;
        if (isset($vues[$varianteId])) {
            throw new InvalidArgumentException('Une variante ne peut figurer qu\'une fois dans la commande.');
        }
        $vues[$varianteId] = true;

        $requete = $pdo->prepare('SELECT p.prix_achat FROM variantes v JOIN produits p ON p.id = v.produit_id
            WHERE v.id = ? AND v.actif = 1 AND p.actif = 1');
        $requete->execute([$varianteId]);
        $prix = $requete->fetchColumn();
        if ($prix === false) {
            throw new InvalidArgumentException('Article introuvable ou désactivé.');
        }
        $preparees[] = [$varianteId, $quantite, $prix];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO commandes_fournisseur (fournisseur_id, statut, date_commande) VALUES (?, 'commandee', CURDATE())")
            ->execute([(int) $fournisseurId]);
        $commandeId = (int) $pdo->lastInsertId();
        foreach ($preparees as [$varianteId, $quantite, $prix]) {
            $pdo->prepare('INSERT INTO lignes_commande (commande_id, variante_id, qte_commandee, cout_unitaire)
                VALUES (?, ?, ?, ?)')
                ->execute([$commandeId, $varianteId, $quantite, $prix]);
        }
        $pdo->commit();
        return $commandeId;
    } catch (Throwable $erreur) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}

// Annule une commande qui n'a encore rien reçu (F-17). Le stock n'a pas bougé : rien à défaire.
function annuler_commande($pdo, $commandeId)
{
    $commande = lire_commande($pdo, $commandeId);
    if ($commande === null) {
        throw new InvalidArgumentException('Commande inconnue.');
    }
    if ($commande['statut'] !== 'commandee') {
        throw new InvalidArgumentException('Seule une commande sans réception peut être annulée.');
    }
    $pdo->prepare("UPDATE commandes_fournisseur SET statut = 'annulee' WHERE id = ?")->execute([(int) $commandeId]);
}

// Une commande avec ses lignes et le nom du fournisseur ; null si elle n'existe pas.
function lire_commande($pdo, $commandeId)
{
    $requete = $pdo->prepare('SELECT c.id, c.statut, c.date_commande, f.nom AS fournisseur
        FROM commandes_fournisseur c JOIN fournisseurs f ON f.id = c.fournisseur_id WHERE c.id = ?');
    $requete->execute([(int) $commandeId]);
    $commande = $requete->fetch();
    if ($commande === false) {
        return null;
    }
    $requete = $pdo->prepare('SELECT l.id, l.variante_id, l.qte_commandee, l.qte_recue, l.cout_unitaire,
            p.nom, v.libelle
        FROM lignes_commande l
        JOIN variantes v ON v.id = l.variante_id
        JOIN produits p ON p.id = v.produit_id
        WHERE l.commande_id = ? ORDER BY l.id');
    $requete->execute([(int) $commandeId]);
    $commande['lignes'] = $requete->fetchAll();
    return $commande;
}

// Toutes les commandes, de la plus récente à la plus ancienne.
function lister_commandes($pdo)
{
    return $pdo->query('SELECT c.id, c.statut, c.date_commande, f.nom AS fournisseur,
            (SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = c.id) AS lignes
        FROM commandes_fournisseur c JOIN fournisseurs f ON f.id = c.fournisseur_id
        ORDER BY c.id DESC')->fetchAll();
}

function libelle_statut($statut)
{
    $libelles = [
        'preparation' => 'En préparation',
        'commandee' => 'En attente',
        'partiellement_recue' => 'Partiellement reçue',
        'receptionnee' => 'Reçue',
        'annulee' => 'Annulée',
    ];
    return $libelles[$statut] ?? $statut;
}
