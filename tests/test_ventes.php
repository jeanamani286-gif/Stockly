<?php
// Vente : stock, cumul par variante, paiement, prix figés (T-09 à T-13).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/ventes.php';
putenv('STOCKLY_JOURNAL=' . sys_get_temp_dir() . '/stockly_ventes_test.log');

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Chloé', 'chloe@test.test', 'x', 3)");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente) VALUES (1, 'REF-001', 'Produit', 5, 10)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite) VALUES (1, 1, 'Standard', 10), (2, 1, 'Grand', 2), (3, 1, 'Petit', 3)");

function stock($pdo, $variante)
{
    return (int) $pdo->query("SELECT quantite FROM variantes WHERE id = $variante")->fetchColumn();
}

function nombre($pdo, $sql)
{
    return (int) $pdo->query($sql)->fetchColumn();
}

// T-09 : une vente de 3 sur un stock de 10.
$vente = enregistrer_vente($pdo, 1, 'especes', 20, [['variante_id' => 1, 'quantite' => 3]]);
egal(7, stock($pdo, 1), 'stock après la vente :');
egal(1, nombre($pdo, 'SELECT COUNT(*) FROM paiements'), 'paiements :');
egal(1, nombre($pdo, 'SELECT COUNT(*) FROM mouvements_stock'), 'mouvements :');
egal(36.0, round($vente['total_ttc'], 2), 'total TTC (3 × 10 € + 20 %) :');

// T-10 : une vente de 3 sur un stock de 2 est refusée.
attendre_erreur(function () use ($pdo) {
    enregistrer_vente($pdo, 1, 'carte', 0, [['variante_id' => 2, 'quantite' => 3]]);
}, 'DomainException');
egal(2, stock($pdo, 2), 'stock refusé (T-10) :');

// T-11 : deux lignes de 2 sur la même variante (stock 3) : le cumul 4 dépasse le stock.
attendre_erreur(function () use ($pdo) {
    enregistrer_vente($pdo, 1, 'carte', 0, [
        ['variante_id' => 3, 'quantite' => 2],
        ['variante_id' => 3, 'quantite' => 2],
    ]);
}, 'DomainException');
egal(3, stock($pdo, 3), 'stock après cumul refusé (T-11) :');
egal(1, nombre($pdo, 'SELECT COUNT(*) FROM ventes'), 'ventes après les refus :');

// T-12 : le paiement échoue : rien n'est enregistré, stock inchangé.
$pdo->exec('RENAME TABLE paiements TO paiements_absente');
attendre_erreur(function () use ($pdo) {
    enregistrer_vente($pdo, 1, 'carte', 0, [['variante_id' => 1, 'quantite' => 1]]);
}, 'Throwable');
$pdo->exec('RENAME TABLE paiements_absente TO paiements');
egal(7, stock($pdo, 1), 'stock après paiement en échec (T-12) :');
egal(1, nombre($pdo, 'SELECT COUNT(*) FROM ventes'), 'ventes après paiement en échec :');

// T-13 : un changement de prix n'modifie pas une vente déjà faite.
$pdo->exec('UPDATE produits SET prix_vente = 12 WHERE id = 1');
$ligne = $pdo->query("SELECT prix_unitaire FROM lignes_vente WHERE vente_id = {$vente['vente_id']}")->fetchColumn();
egal(10.0, (float) $ligne, 'prix figé sur la ligne (T-13) :');

// Taux de taxe : entre 0 et 100 %, sinon refusé.
attendre_erreur(function () use ($pdo) {
    enregistrer_vente($pdo, 1, 'carte', 150, [['variante_id' => 1, 'quantite' => 1]]);
}, 'DomainException');
egal(7, stock($pdo, 1), 'stock après taux refusé :');

// T-19 : un vendeur ne voit que ses ventes ; sans filtre (responsable), toutes les ventes (RM-07, F-13).
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (2, 'Denis', 'denis@test.test', 'x', 3)");
$venteDenis = enregistrer_vente($pdo, 2, 'carte', 0, [['variante_id' => 1, 'quantite' => 1]]);
egal(1, count(lister_ventes($pdo, 1)), 'ventes de Chloé :');
egal(1, count(lister_ventes($pdo, 2)), 'ventes de Denis :');
egal(2, count(lister_ventes($pdo)), 'toutes les ventes (responsable) :');
egal([$venteDenis['vente_id'], $vente['vente_id']], array_column(lister_ventes($pdo), 'id'), 'plus récente en premier :');
egal('Denis', lister_ventes($pdo, 2)[0]['vendeur'], 'nom du vendeur affiché :');
egal('carte', lister_ventes($pdo, 2)[0]['mode'], 'mode de paiement affiché :');
egal(2, count(lister_ventes($pdo, null, 100, date('Y-m-d'))), 'filtre par jour (aujourd\'hui, les deux ventes) :');
egal(0, count(lister_ventes($pdo, null, 100, '2000-01-01')), 'filtre par jour (passé) :');
egal(2, count(lister_ventes($pdo, null, 100, '2026-13-45')), 'date invalide ignorée (pas de filtre) :');
