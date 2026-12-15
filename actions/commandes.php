<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u || !in_array($u['role'], ['admin', 'responsable'], true)) {
    throw new Exception('Accès refusé.');
}

$operation = $_POST['operation'] ?? '';

$db->beginTransaction();

switch ($operation) {

    case 'create':

        $fid = filter_var(
            $_POST['fournisseur_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $f = q(
            'SELECT * FROM fournisseurs
            WHERE id=? AND actif=1 FOR UPDATE',
            [$fid]
        )->fetch();

        if (!$f) {
            throw new Exception('Fournisseur indisponible.');
        }

        $quantites = [];

        foreach ($_POST['qty'] ?? [] as $vid => $n) {

            if (
                !ctype_digit((string)$vid) ||
                !ctype_digit((string)$n) ||
                (float)$n > 2147483647
            ) {
                throw new Exception('Quantité invalide.');
            }

            if ((int)$n > 0) {
                $quantites[(int)$vid] = (int)$n;
            }
        }

        if (!$quantites) {
            throw new Exception('Sélectionnez au moins un produit.');
        }

        q(
            "INSERT INTO commandes(fournisseur_id,statut)
            VALUES (?,'commandee')",
            [$fid]
        );

        $cid = $db->lastInsertId();

        ksort($quantites);

        foreach ($quantites as $vid => $n) {

            $v = q(
                'SELECT fv.prix_achat
                FROM fournisseurs_variantes fv
                JOIN variantes v ON v.id=fv.variante_id
                JOIN produits p ON p.id=v.produit_id
                WHERE fv.fournisseur_id=?
                AND fv.variante_id=? AND p.actif=1',
                [$fid, $vid]
            )->fetch();

            if (!$v || $v['prix_achat'] === null) {
                throw new Exception('Produit ou tarif indisponible.');
            }

            q(
                'INSERT INTO lignes_commande
                (commande_id,variante_id,quantite,recue,prix_achat)
                VALUES (?,?,?,0,?)',
                [$cid, $vid, $n, $v['prix_achat']]
            );
        }

        logevent($u['id'], 'Création commande fournisseur #' . $cid);

        break;

    case 'receive':

        $cid = filter_var(
            $_POST['commande_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $c = q(
            'SELECT * FROM commandes WHERE id=? FOR UPDATE',
            [$cid]
        )->fetch();

        if (!$c || !in_array($c['statut'], ['commandee', 'partielle'], true)) {
            throw new Exception('Cette commande ne peut pas être réceptionnée.');
        }

        $lignes = q(
            'SELECT * FROM lignes_commande
            WHERE commande_id=?
            ORDER BY variante_id,id FOR UPDATE',
            [$cid]
        )->fetchAll();

        $livraison = $_POST['received'] ?? [];

        $totalRecu = 0;
        $reste = 0;

        foreach ($lignes as $l) {

            $n = filter_var(
                $livraison[$l['id']] ?? 0,
                FILTER_VALIDATE_INT
            );

            $restant = $l['quantite'] - (int)$l['recue'];

            if ($n === false || $n < 0 || $n > $restant) {
                throw new Exception('Quantité réceptionnée invalide.');
            }

            if ($n > 0) {

                $v = q(
                    'SELECT stock FROM variantes WHERE id=? FOR UPDATE',
                    [$l['variante_id']]
                )->fetch();

                if (!$v || $v['stock'] + $n > 2147483647) {
                    throw new Exception('Stock ou produit invalide.');
                }

                q(
                    'UPDATE variantes SET stock=stock+? WHERE id=?',
                    [$n, $l['variante_id']]
                );

                q(
                    'UPDATE lignes_commande
                    SET recue=COALESCE(recue,0)+? WHERE id=?',
                    [$n, $l['id']]
                );

                q(
                    'INSERT INTO mouvements
                    (variante_id,utilisateur_id,quantite,motif)
                    VALUES (?,?,?,?)',
                    [
                        $l['variante_id'],
                        $u['id'],
                        $n,
                        'Réception commande #' . $cid
                    ]
                );
            }

            $totalRecu += $n;
            $reste += $restant - $n;
        }

        if ($totalRecu === 0) {
            throw new Exception('Indiquez les quantités livrées.');
        }

        $statut = $reste === 0 ? 'recue' : 'partielle';

        q(
            'UPDATE commandes SET statut=? WHERE id=?',
            [$statut, $cid]
        );

        logevent(
            $u['id'],
            'Réception commande #' . $cid . ' : ' . $totalRecu . ' unités'
        );

        break;

    case 'cancel':

        $cid = filter_var(
            $_POST['commande_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $c = q(
            'SELECT * FROM commandes WHERE id=? FOR UPDATE',
            [$cid]
        )->fetch();

        if (!$c || $c['statut'] !== 'commandee') {
            throw new Exception('Cette commande ne peut pas être annulée.');
        }

        $recu = q(
            'SELECT COALESCE(SUM(recue),0)
            FROM lignes_commande WHERE commande_id=?',
            [$cid]
        )->fetchColumn();

        if ($recu > 0) {
            throw new Exception('Des marchandises ont déjà été reçues.');
        }

        q(
            "UPDATE commandes SET statut='annulee' WHERE id=?",
            [$cid]
        );

        logevent($u['id'], 'Annulation commande #' . $cid);

        break;

    default:

        throw new Exception('Opération inconnue.');
}

$db->commit();

$url = $admin ? '/admin/index.php' : '/index.php';

header(
    'Location: ' . $url . '?page=suppliers&tab=commandes&success=1',
    true,
    303
);

exit;