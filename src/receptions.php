<?php
require_once __DIR__ . '/journal.php';

// Enregistre une réception sur une commande (RM-05) : la quantité reçue ajoute au stock,
// ne dépasse jamais le reste à recevoir, et tout se fait dans une seule transaction.
// $receptions : tableau de ['ligne_id' => int, 'qte_recue' => int]. Renvoie le nouveau statut.
function enregistrer_reception($pdo, $commandeId, $receptions, $utilisateurId)
{
    if (!is_array($receptions) || $receptions === []) {
        throw new InvalidArgumentException('Aucune quantité reçue à enregistrer.');
    }

    $pdo->beginTransaction();
    try {
        $requete = $pdo->prepare('SELECT statut FROM commandes_fournisseur WHERE id = ? FOR UPDATE');
        $requete->execute([(int) $commandeId]);
        $statut = $requete->fetchColumn();
        if ($statut === false) {
            throw new InvalidArgumentException('Commande inconnue.');
        }
        if (!in_array($statut, ['commandee', 'partiellement_recue'], true)) {
            throw new InvalidArgumentException('Cette commande ne peut plus être réceptionnée.');
        }

        $detail = [];
        foreach ($receptions as $reception) {
            $quantite = is_scalar($reception['qte_recue'] ?? null) ? filter_var($reception['qte_recue'], FILTER_VALIDATE_INT) : false;
            if ($quantite === false || $quantite < 0) {
                throw new InvalidArgumentException('Quantité reçue invalide : un entier positif ou nul est attendu.');
            }
            if ($quantite === 0) {
                continue;
            }
            $ligneId = is_scalar($reception['ligne_id'] ?? null) ? (int) $reception['ligne_id'] : 0;

            $requete = $pdo->prepare('SELECT variante_id, qte_commandee, qte_recue FROM lignes_commande
                WHERE id = ? AND commande_id = ? FOR UPDATE');
            $requete->execute([$ligneId, (int) $commandeId]);
            $ligne = $requete->fetch();
            if ($ligne === false) {
                throw new InvalidArgumentException('Ligne inconnue pour cette commande.');
            }
            $reste = (int) $ligne['qte_commandee'] - (int) $ligne['qte_recue'];
            if ($quantite > $reste) {
                throw new InvalidArgumentException("Quantité reçue supérieure au reste à recevoir ($reste).");
            }

            $pdo->prepare('UPDATE lignes_commande SET qte_recue = qte_recue + ? WHERE id = ?')->execute([$quantite, $ligneId]);
            $pdo->prepare('INSERT INTO receptions (commande_id, ligne_id, qte_recue, utilisateur_id) VALUES (?, ?, ?, ?)')
                ->execute([(int) $commandeId, $ligneId, $quantite, $utilisateurId]);
            $pdo->prepare('UPDATE variantes SET quantite = quantite + ? WHERE id = ?')->execute([$quantite, $ligne['variante_id']]);
            $pdo->prepare('INSERT INTO mouvements_stock (variante_id, type, quantite, motif, ref_type, ref_id, utilisateur_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$ligne['variante_id'], 'entree', $quantite, 'Réception fournisseur', 'commande', (int) $commandeId, $utilisateurId]);
            $detail[] = ['ligne' => $ligneId, 'quantite' => $quantite];
        }
        if ($detail === []) {
            throw new InvalidArgumentException('Aucune quantité reçue à enregistrer.');
        }

        $requete = $pdo->prepare('SELECT COUNT(*) FROM lignes_commande WHERE commande_id = ? AND qte_recue < qte_commandee');
        $requete->execute([(int) $commandeId]);
        $nouveau = $requete->fetchColumn() == 0 ? 'receptionnee' : 'partiellement_recue';
        $pdo->prepare('UPDATE commandes_fournisseur SET statut = ? WHERE id = ?')->execute([$nouveau, (int) $commandeId]);

        $pdo->commit();
        journaliser('reception', $utilisateurId, ['commande' => (int) $commandeId, 'lignes' => $detail, 'statut' => $nouveau]);
        return $nouveau;
    } catch (Throwable $erreur) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}
