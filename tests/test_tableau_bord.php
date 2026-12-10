<?php
// Tableau de bord : indicateurs sur un jeu de ventes connu (T-21), produits, ruptures, surstocks (F-18, F-19).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/stock.php';
require_once dirname(__DIR__) . '/src/tableau_bord.php';

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Chloé', 'chloe@test.test', 'x', 3)");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente, seuil_min, seuil_max, actif) VALUES
    (1, 'REF-A', 'Café', 1, 2, 2, 5, 1),
    (2, 'REF-B', 'Thé', 1, 2, 0, NULL, 1),
    (3, 'REF-C', 'Stylo', 1, 2, 0, 4, 0)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite, actif) VALUES
    (1, 1, 'Standard', 9, 1), (2, 2, 'Standard', 0, 1), (3, 3, 'Standard', 20, 1)");

// Jeu de ventes connu : le 1er décembre, trois ventes (12 + 24 + 36 € TTC) ; le 30 novembre, une vente de 100 €.
// id, date, HT, TTC, variante, quantité
$ventes = [
    [1, '2026-12-01 09:00:00', 10, 12, 1, 1],       // café : 1 unité
    [2, '2026-12-01 14:30:00', 20, 24, 1, 2],       // café : 2 unités
    [3, '2026-12-01 18:00:00', 30, 36, 2, 4],       // thé : 4 unités
    [4, '2026-11-30 10:00:00', 83.33, 100, 1, 5],   // café : hors période
];
foreach ($ventes as [$id, $date, $ht, $ttc, $variante, $quantite]) {
    $pdo->prepare('INSERT INTO ventes (id, vendeur_id, date_vente, total_ht, total_taxe, total_ttc) VALUES (?, 1, ?, ?, ?, ?)')
        ->execute([$id, $date, $ht, round($ttc - $ht, 2), $ttc]);
    $pdo->prepare('INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix_unitaire, cout_unitaire, taux_taxe) VALUES (?, ?, ?, 2, 1, 20)')
        ->execute([$id, $variante, $quantite]);
}

function refuse($fonction, $message)
{
    try {
        $fonction();
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
    throw new RuntimeException("$message : aucun refus");
}

// T-21 : le 1er décembre : 72 € de chiffre d'affaires, 3 ventes, panier moyen de 24 €.
$jour = indicateurs_periode($pdo, '2026-12-01', '2026-12-01');
egal(72.0, $jour['chiffre_affaires'], 'chiffre d\'affaires du jour (T-21) :');
egal(3, $jour['nombre_ventes'], 'nombre de ventes du jour :');
egal(24.0, $jour['panier_moyen'], 'panier moyen du jour :');

// Le mois de novembre : seulement la vente du 30 novembre.
$novembre = indicateurs_periode($pdo, '2026-11-01', '2026-11-30');
egal(100.0, $novembre['chiffre_affaires'], 'chiffre d\'affaires de novembre :');
egal(1, $novembre['nombre_ventes'], 'ventes de novembre :');

// Un jour sans vente : zéro partout, sans division par zéro.
$vide = indicateurs_periode($pdo, '2026-12-02', '2026-12-02');
egal(0.0, $vide['panier_moyen'], 'panier moyen sans vente :');
egal(0, $vide['nombre_ventes'], 'ventes sans vente :');

// Période inversée ou date invalide : refusées.
refuse(function () use ($pdo) { indicateurs_periode($pdo, '2026-12-05', '2026-12-01'); }, 'période inversée');
refuse(function () use ($pdo) { indicateurs_periode($pdo, '2026-13-45', '2026-12-01'); }, 'date invalide');

// F-19 : produits les plus et moins vendus sur le 1er décembre.
$plus = produits_vendus($pdo, '2026-12-01', '2026-12-01', 'desc');
egal(['Thé', 'Café'], array_column($plus, 'nom'), 'les plus vendus :');
egal(4, (int) $plus[0]['quantite'], 'quantité du thé :');
egal(['Café', 'Thé'], array_column(produits_vendus($pdo, '2026-12-01', '2026-12-01', 'asc'), 'nom'), 'les moins vendus :');
egal(3, (int) produits_vendus($pdo, '2026-12-01', '2026-12-01', 'asc')[0]['quantite'], 'quantité du café :');

// F-19 : ruptures et surstocks (seuil maximal facultatif).
egal(['Thé'], array_column(array_filter(alertes_stock($pdo), function ($a) { return $a['niveau'] === 'rupture'; }), 'nom'), 'ruptures :');
egal([1], array_column(lister_surstocks($pdo), 'variante_id'), 'surstocks (seuil maximal dépassé, produit actif) :');
egal(1, count(lister_surstocks($pdo)), 'un seul surstock :');
