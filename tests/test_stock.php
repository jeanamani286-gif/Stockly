<?php
// Stock : ajustements, historique, alertes (T-14, T-23, RM-03, F-08, F-10).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/stock.php';

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Bruno', 'bruno@test.test', 'x', 2)");
// Produit A (seuil 5) : trois variantes. Produit B (seuil 0) : rupture. Produit C désactivé.
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente, seuil_min, actif) VALUES
    (1, 'REF-A', 'Produit A', 1, 2, 5, 1), (2, 'REF-B', 'Produit B', 1, 2, 0, 1), (3, 'REF-C', 'Produit C', 1, 2, 5, 0)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite) VALUES
    (1, 1, 'Grand', 10), (2, 1, 'Moyen', 5), (3, 1, 'Petit', 3), (4, 2, 'Standard', 0), (5, 3, 'Standard', 1)");

function stock($pdo, $variante)
{
    return (int) $pdo->query("SELECT quantite FROM variantes WHERE id = $variante")->fetchColumn();
}

function nombre($pdo, $sql)
{
    return (int) $pdo->query($sql)->fetchColumn();
}

function refuse($fonction, $message)
{
    try {
        $fonction();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException("$message : aucun refus");
}

// Ajustements : un mouvement est écrit à chaque fois, avec la différence signée.
egal(15, ajuster_stock($pdo, 1, 5, 'Inventaire', 1), 'nouveau stock après +5 :');
egal(12, ajuster_stock($pdo, 1, '-3', 'Casse', 1), 'nouveau stock après -3 :');
egal(12, stock($pdo, 1), 'stock en base :');
$vus = [];
foreach (array_reverse(historique_mouvements($pdo, 1)) as $mouvement) {
    $vus[] = $mouvement['type'] . ' ' . $mouvement['quantite'] . ' ' . $mouvement['motif'];
}
egal(['ajustement 5 Inventaire', 'ajustement -3 Casse'], $vus, 'mouvements :');
egal('Bruno', historique_mouvements($pdo, 1)[0]['utilisateur'], 'auteur du mouvement :');

// T-14 : un stock de 4 ne peut pas être ajusté de -6 ; le stock et l'historique ne bougent pas.
$pdo->exec('UPDATE variantes SET quantite = 4 WHERE id = 2');
refuse(function () use ($pdo) { ajuster_stock($pdo, 2, -6, 'Erreur de saisie', 1); }, 'ajustement sous zéro (T-14)');
egal(4, stock($pdo, 2), 'stock après refus (T-14) :');
egal(0, nombre($pdo, 'SELECT COUNT(*) FROM mouvements_stock WHERE variante_id = 2'), 'mouvements après refus :');
egal(0, ajuster_stock($pdo, 2, -4, 'Vente en magasin', 1), 'passer exactement à 0 est permis :');

// Saisies invalides.
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, 0, 'Rien', 1); }, 'différence nulle');
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, 'abc', 'Texte', 1); }, 'différence en texte');
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, '1.5', 'Décimale', 1); }, 'différence décimale');
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, [1], 'Tableau', 1); }, 'différence en tableau');
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, 1, '   ', 1); }, 'motif vide');
refuse(function () use ($pdo) { ajuster_stock($pdo, 1, 1, str_repeat('x', 151), 1); }, 'motif trop long');
refuse(function () use ($pdo) { ajuster_stock($pdo, 999, 1, 'Inconnue', 1); }, 'variante inconnue');
egal(12, stock($pdo, 1), 'stock après les refus :');

// F-08 : l'historique est du plus récent au plus ancien et peut être limité.
ajuster_stock($pdo, 1, 1, 'Un', 1);
ajuster_stock($pdo, 1, 1, 'Deux', 1);
egal('Deux', historique_mouvements($pdo, 1)[0]['motif'], 'dernier mouvement :');
egal(2, count(historique_mouvements($pdo, 1, 2)), 'historique limité :');

// T-23 : une variante au seuil ou en dessous est signalée ; ni les produits désactivés ni les stocks suffisants.
$pdo->exec('UPDATE variantes SET quantite = 5 WHERE id = 2');
$pdo->exec('UPDATE variantes SET quantite = 4 WHERE id = 3');
$alertes = alertes_stock($pdo);
egal([4, 3, 2], array_column($alertes, 'variante_id'), 'variantes en alerte (rupture d\'abord) :');
egal(['rupture', 'faible', 'faible'], array_column($alertes, 'niveau'), 'niveaux :');
$pdo->exec('UPDATE variantes SET quantite = 6 WHERE id = 2');
egal([4, 3], array_column(alertes_stock($pdo), 'variante_id'), 'au-dessus du seuil : plus d\'alerte :');

// Nom d'une variante pour l'affichage de son historique.
egal('Produit A', lire_variante($pdo, 1)['nom'], 'nom du produit de la variante :');
egal('Grand', lire_variante($pdo, 1)['libelle'], 'libellé de la variante :');
egal(null, lire_variante($pdo, 999), 'variante inconnue :');

// Liste du stock avec recherche.
egal(4, count(lister_stock($pdo)), 'variantes des produits actifs :');
egal(['Produit B'], array_column(lister_stock($pdo, 'ref-b'), 'nom'), 'recherche dans le stock :');
egal(0, count(lister_stock($pdo, '%')), 'le signe % n\'est pas un joker :');
