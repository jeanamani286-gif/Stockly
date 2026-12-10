<?php
// Produits, catégories, variantes (T-05 à T-08, RM-01, RM-11).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/produits.php';
require_once dirname(__DIR__) . '/src/ventes.php';

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Chloé', 'chloe@test.test', 'x', 3)");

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

$produit = ['reference' => 'REF-001', 'nom' => 'T-shirt', 'categorie_id' => null,
    'prix_achat' => '4.50', 'prix_vente' => '12', 'seuil_min' => '5'];

// Catégories.
$categorie = creer_categorie($pdo, 'Textile');
refuse(function () use ($pdo) { creer_categorie($pdo, 'textile'); }, 'catégorie en double');
refuse(function () use ($pdo) { creer_categorie($pdo, '   '); }, 'catégorie sans nom');
egal(['Textile'], array_column(lister_categories($pdo), 'nom'), 'catégories :');

// Création d'un produit : une variante « Standard » à 0 est créée avec lui.
$produit['categorie_id'] = $categorie;
$id = creer_produit($pdo, $produit);
egal(1, nombre($pdo, "SELECT COUNT(*) FROM variantes WHERE produit_id = $id AND libelle = 'Standard' AND quantite = 0"), 'variante par défaut :');

// T-05 : une référence déjà prise est refusée (casse ignorée).
refuse(function () use ($pdo, $produit) { creer_produit($pdo, $produit); }, 'référence en double (T-05)');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'ref-001'])); }, 'référence en double, autre casse');

// T-06 : prix négatif, texte ou nom vide refusés.
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'prix_vente' => '-1'])); }, 'prix de vente négatif (T-06)');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'prix_achat' => '-0.01'])); }, 'prix d\'achat négatif');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'prix_vente' => 'abc'])); }, 'prix en texte');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'nom' => ' '])); }, 'nom vide');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'categorie_id' => 999])); }, 'catégorie inconnue');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'categorie_id' => [1]])); }, 'catégorie en tableau');
refuse(function () use ($pdo, $produit) { creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'seuil_min' => '-1'])); }, 'seuil négatif');
egal(1, nombre($pdo, 'SELECT COUNT(*) FROM produits'), 'produits après les refus :');

// T-07 : recherche par nom, par référence, et les caractères joker sont des lettres.
creer_produit($pdo, array_merge($produit, ['reference' => 'REF-002', 'nom' => 'Café moulu', 'categorie_id' => null]));
egal(['T-shirt'], array_column(rechercher_produits($pdo, 'shirt'), 'nom'), 'recherche par nom :');
egal(['Café moulu'], array_column(rechercher_produits($pdo, 'ref-002'), 'nom'), 'recherche par référence :');
egal(2, count(rechercher_produits($pdo, '')), 'recherche vide :');
egal(0, count(rechercher_produits($pdo, '%')), 'le signe % n\'est pas un joker :');

// Modification : la référence peut rester la même, mais pas celle d'un autre produit.
modifier_produit($pdo, $id, array_merge($produit, ['nom' => 'T-shirt blanc', 'prix_vente' => '13']));
egal('T-shirt blanc', $pdo->query("SELECT nom FROM produits WHERE id = $id")->fetchColumn(), 'nom modifié :');
refuse(function () use ($pdo, $id, $produit) { modifier_produit($pdo, $id, array_merge($produit, ['reference' => 'REF-002'])); }, 'référence d\'un autre produit');

// Variantes (T-08) : deux variantes de stock 5 et 5, on vend 2 de la première.
$m = ajouter_variante($pdo, $id, 'Taille M');
$l = ajouter_variante($pdo, $id, 'Taille L');
refuse(function () use ($pdo, $id) { ajouter_variante($pdo, $id, 'taille m'); }, 'variante en double');
refuse(function () use ($pdo, $id) { ajouter_variante($pdo, $id, ''); }, 'variante sans libellé');
refuse(function () use ($pdo) { ajouter_variante($pdo, 999, 'X'); }, 'produit inconnu');
$pdo->exec("UPDATE variantes SET quantite = 5 WHERE id IN ($m, $l)");
enregistrer_vente($pdo, 1, 'especes', 0, [['variante_id' => $m, 'quantite' => 2]]);
egal([3, 5], [
    (int) $pdo->query("SELECT quantite FROM variantes WHERE id = $m")->fetchColumn(),
    (int) $pdo->query("SELECT quantite FROM variantes WHERE id = $l")->fetchColumn(),
], 'stocks après la vente (T-08) :');
egal(3, count(lister_variantes($pdo, $id)), 'variantes du produit :');

// RM-11 : un produit se désactive, il ne se supprime pas ; il n'est plus vendable ; on peut le réactiver.
desactiver_produit($pdo, $id);
egal(0, nombre($pdo, "SELECT actif FROM produits WHERE id = $id"), 'produit désactivé :');
egal(2, nombre($pdo, 'SELECT COUNT(*) FROM produits'), 'produits conservés :');
attendre_erreur(function () use ($pdo, $m) {
    enregistrer_vente($pdo, 1, 'especes', 0, [['variante_id' => $m, 'quantite' => 1]]);
}, 'DomainException');
reactiver_produit($pdo, $id);
egal(1, nombre($pdo, "SELECT actif FROM produits WHERE id = $id"), 'produit réactivé :');
