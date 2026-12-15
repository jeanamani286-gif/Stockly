<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u) {
    throw new Exception('Connexion requise.');
}

// ========================================
// VERIFICATION DU MODE DE PAIEMENT
// ========================================

$mode = $_POST['mode'] ?? '';

if (!in_array($mode, ['carte', 'especes'], true)) {
    throw new Exception('Paiement invalide.');
}

// ========================================
// VERIFICATION DU PANIER
// ========================================

$qty = [];

$quantites = $_POST['qty'] ?? [];

if (!is_array($quantites)) {
    throw new Exception('Panier invalide.');
}

foreach ($quantites as $id => $n) {

    $idValide = filter_var(
        $id,
        FILTER_VALIDATE_INT
    );

    $quantiteValide = filter_var(
        $n,
        FILTER_VALIDATE_INT
    );

    if (
        $idValide === false ||
        $idValide <= 0 ||
        $quantiteValide === false ||
        $quantiteValide < 0 ||
        $quantiteValide > 2147483647
    ) {
        throw new Exception('Quantité invalide.');
    }

    if ($quantiteValide > 0) {

        $qty[$idValide] = $quantiteValide;

    }
}

if (!$qty) {
    throw new Exception('Le panier est vide.');
}

ksort($qty);

// ========================================
// DEMARRAGE DE LA TRANSACTION
// ========================================

$db->beginTransaction();

$total = 0;
$rows = [];

// ========================================
// VERIFICATION DES PRODUITS ET DES STOCKS
// ========================================

foreach ($qty as $id => $n) {

    $v = q("
        SELECT v.*, p.nom
        FROM variantes v
        JOIN produits p ON p.id = v.produit_id
        WHERE v.id = ?
        AND p.actif = 1
        FOR UPDATE
    ", [$id])->fetch();

    if (!$v) {

        throw new Exception('Produit introuvable.');

    }

    if ($v['stock'] < $n) {

        throw new Exception(
            'Stock insuffisant pour : ' . $v['nom']
        );

    }

    // Calcul en centimes

    $prixCentimes = (int)round(
        $v['prix_vente'] * 100
    );

    $total += $prixCentimes * $n;

    $rows[] = [$v, $n];

}

// ========================================
// VERIFICATION DU PAIEMENT EN ESPECES
// ========================================

$monnaie = 0;

if ($mode === 'especes') {

    $montantRecu = $_POST['montant_recu'] ?? '';

    if (
        !is_string($montantRecu) ||
        !preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $montantRecu)
    ) {

        throw new Exception(
            'Montant reçu invalide.'
        );

    }

    $recuCentimes = (int)round(
        (float)$montantRecu * 100
    );

    if ($recuCentimes < $total) {

        throw new Exception(
            'Le montant reçu est insuffisant.'
        );

    }

    $monnaie = $recuCentimes - $total;

}

// ========================================
// ENREGISTREMENT DE LA VENTE
// ========================================

q(
    'INSERT INTO ventes(utilisateur_id, total)
     VALUES (?, ?)',
    [
        $u['id'],
        $total / 100
    ]
);

$sid = $db->lastInsertId();

// ========================================
// ENREGISTREMENT DES ARTICLES
// ========================================

foreach ($rows as [$v, $n]) {

    q(
        'INSERT INTO lignes_vente
        (vente_id, variante_id, quantite, prix, cout)
        VALUES (?, ?, ?, ?, ?)',
        [
            $sid,
            $v['id'],
            $n,
            $v['prix_vente'],
            $v['prix_achat']
        ]
    );

    // Diminution du stock

    q(
        'UPDATE variantes
         SET stock = stock - ?
         WHERE id = ?',
        [
            $n,
            $v['id']
        ]
    );

    // Historique des mouvements

    q(
        'INSERT INTO mouvements
        (variante_id, utilisateur_id, quantite, motif)
        VALUES (?, ?, ?, ?)',
        [
            $v['id'],
            $u['id'],
            -$n,
            'Vente ' . $sid
        ]
    );

}

// ========================================
// ENREGISTREMENT DU PAIEMENT
// ========================================

q(
    'INSERT INTO paiements
    (vente_id, mode, montant)
    VALUES (?, ?, ?)',
    [
        $sid,
        $mode,
        $total / 100
    ]
);

// ========================================
// JOURNAL DES EVENEMENTS
// ========================================

logevent(
    $u['id'],
    'Vente ' . $sid
);

// Validation de la transaction

$db->commit();

// ========================================
// MESSAGE DE CONFIRMATION
// ========================================

$_SESSION['sale_notice'] =

    'Vente n°' . $sid .

    ' enregistrée avec succès. Total : ' .

    number_format($total / 100, 2, ',', ' ') .

    ' €';

// Monnaie à rendre

if ($mode === 'especes') {

    $_SESSION['sale_notice'] .=

        ' | Monnaie à rendre : ' .

        number_format($monnaie / 100, 2, ',', ' ') .

        ' €';

}

// ========================================
// REDIRECTION POUR EVITER LES DOUBLONS
// ========================================

if ($admin) {

    header(
        'Location: /admin/index.php?page=sale',
        true,
        303
    );

} else {

    header(
        'Location: /index.php?page=sale',
        true,
        303
    );

}

exit;