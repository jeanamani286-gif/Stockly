<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérification des permissions
if (
    !$u ||
    !in_array($u['role'], ['admin', 'responsable'], true)
) {
    throw new Exception('Accès refusé.');
}

// Récupération des données
$id = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);

$quantite = filter_var(
    $_POST['quantite'] ?? '',
    FILTER_VALIDATE_INT
);

$operation = $_POST['operation'] ?? '';
$motif = trim($_POST['motif'] ?? '');

// Validation des données
if (
    $id === false ||
    $id <= 0 ||
    $quantite === false ||
    $quantite <= 0 ||
    !in_array($operation, ['entree', 'sortie'], true) ||
    $motif === ''
) {
    throw new Exception('Ajustement invalide.');
}

// Motif personnalisé
if ($motif === 'Autre') {

    $motif = trim($_POST['motif_autre'] ?? '');

    if ($motif === '') {
        throw new Exception('Veuillez préciser le motif.');
    }
}

if (mb_strlen($motif) > 150) {
    throw new Exception('Le motif est trop long.');
}

// Calcul du mouvement
$n = $operation === 'entree'
    ? $quantite
    : -$quantite;

// Démarrage de la transaction
$db->beginTransaction();

// Verrouillage du stock
$v = q(
    'SELECT stock FROM variantes WHERE id=? FOR UPDATE',
    [$id]
)->fetch();

if (!$v) {
    throw new Exception('Produit introuvable.');
}

// Calcul du nouveau stock
$nouveauStock = (int)$v['stock'] + $n;

// Protection contre les stocks négatifs
if ($nouveauStock < 0) {
    throw new Exception('Stock insuffisant.');
}

// Mise à jour du stock
q(
    'UPDATE variantes SET stock=? WHERE id=?',
    [$nouveauStock, $id]
);

// Enregistrement du mouvement
q(
    'INSERT INTO mouvements
    (variante_id, utilisateur_id, quantite, motif)
    VALUES (?,?,?,?)',
    [$id, $u['id'], $n, $motif]
);

// Enregistrement dans le journal
logevent(
    $u['id'],
    'Ajustement du stock : variante ' . $id .
    ' | Mouvement : ' . ($n > 0 ? '+' : '') . $n .
    ' | Motif : ' . $motif
);

// Validation de la transaction
$db->commit();

// Message de confirmation
$_SESSION['stock_notice'] =
    'Stock ajusté avec succès. Nouveau stock : ' .
    $nouveauStock . ' unité(s).';

// Redirection pour éviter les doublons après F5
if ($admin) {
    header(
        'Location: /admin/index.php?page=stock',
        true,
        303
    );
} else {
    header(
        'Location: /index.php?page=stock',
        true,
        303
    );
}

exit;