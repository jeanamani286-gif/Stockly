<?php
// Commandes fournisseur : création sans stock (RM-04, T-15), annulation (F-17).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/commandes.php';

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO fournisseurs (id, nom) VALUES (1, 'Grossiste Démo')");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente, actif) VALUES
    (1, 'REF-A', 'T-shirt', 2.10, 4.50, 1), (2, 'REF-B', 'Café', 1.20, 3.00, 0)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite, actif) VALUES
    (1, 1, 'Taille M', 10, 1), (2, 1, 'Taille L', 0, 0), (3, 2, 'Standard', 4, 1), (4, 1, 'Taille S', 4, 1)");

function refuse($fonction, $message)
{
    try {
        $fonction();
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
    throw new RuntimeException("$message : aucun refus");
}

function stock($pdo, $variante)
{
    return (int) $pdo->query("SELECT quantite FROM variantes WHERE id = $variante")->fetchColumn();
}

// T-15 : une commande de 10 unités ne touche pas au stock ; elle est « commandée ».
$commande = creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 10]]);
egal(10, stock($pdo, 1), 'stock inchangé après commande (T-15) :');
$detail = lire_commande($pdo, $commande);
egal('commandee', $detail['statut'], 'statut :');
egal('Grossiste Démo', $detail['fournisseur'], 'fournisseur :');
egal(1, count($detail['lignes']), 'nombre de lignes :');
egal(10, (int) $detail['lignes'][0]['qte_commandee'], 'quantité commandée :');
egal(0, (int) $detail['lignes'][0]['qte_recue'], 'rien reçu à la création :');
egal(2.1, (float) $detail['lignes'][0]['cout_unitaire'], 'coût figé au prix d\'achat :');

// Saisies invalides : rien n'est créé.
refuse(function () use ($pdo) { creer_commande($pdo, 999, [['variante_id' => 1, 'quantite' => 1]]); }, 'fournisseur inconnu');
refuse(function () use ($pdo) { creer_commande($pdo, 1, []); }, 'commande vide');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 0]]); }, 'quantité nulle');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 'beaucoup']]); }, 'quantité en texte');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 999, 'quantite' => 1]]); }, 'variante inconnue');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 2, 'quantite' => 1]]); }, 'variante désactivée');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 3, 'quantite' => 1]]); }, 'produit désactivé');
refuse(function () use ($pdo) { creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 1], ['variante_id' => 1, 'quantite' => 2]]); }, 'même variante deux fois');
egal(1, (int) $pdo->query('SELECT COUNT(*) FROM commandes_fournisseur')->fetchColumn(), 'commandes après les refus :');

// F-17 : une commande sans réception s'annule ; son stock ne change pas.
annuler_commande($pdo, $commande);
egal('annulee', lire_commande($pdo, $commande)['statut'], 'statut après annulation :');
egal(10, stock($pdo, 1), 'stock inchangé après annulation :');
refuse(function () use ($pdo, $commande) { annuler_commande($pdo, $commande); }, 'annulation d\'une commande déjà annulée');

// Une commande déjà partiellement reçue ne s'annule plus.
$recue = creer_commande($pdo, 1, [['variante_id' => 4, 'quantite' => 6]]);
$pdo->exec("UPDATE lignes_commande SET qte_recue = 2 WHERE commande_id = $recue");
$pdo->exec("UPDATE commandes_fournisseur SET statut = 'partiellement_recue' WHERE id = $recue");
refuse(function () use ($pdo, $recue) { annuler_commande($pdo, $recue); }, 'annulation après réception');
egal('partiellement_recue', lire_commande($pdo, $recue)['statut'], 'statut après refus d\'annulation :');

// Liste : la plus récente en premier, avec le fournisseur.
egal([$recue, $commande], array_column(lister_commandes($pdo), 'id'), 'liste, la plus récente d\'abord :');
egal('Grossiste Démo', lister_commandes($pdo)[0]['fournisseur'], 'fournisseur dans la liste :');
egal('En attente', libelle_statut('commandee'), 'libellé « commandée » :');
