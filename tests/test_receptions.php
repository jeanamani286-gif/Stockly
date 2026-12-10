<?php
// Réceptions : quantités reçues, stock, statut, journal (T-16 à T-18, T-22, RM-05, RM-16).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/comptes.php';
require_once dirname(__DIR__) . '/src/commandes.php';
require_once dirname(__DIR__) . '/src/receptions.php';
require_once dirname(__DIR__) . '/src/ventes.php';

$journal = tempnam(sys_get_temp_dir(), 'stockly_recep_');
putenv('STOCKLY_JOURNAL=' . $journal);

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Bruno', 'bruno@test.test', 'x', 2)");
$pdo->exec("INSERT INTO fournisseurs (id, nom) VALUES (1, 'Grossiste')");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente) VALUES (1, 'REF-A', 'Café', 2.10, 4.50)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite) VALUES (1, 1, 'Standard', 10), (2, 1, 'Grand', 5)");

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

$commande = creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 10]]);
$ligne = lire_commande($pdo, $commande)['lignes'][0]['id'];

// T-16 : on reçoit 4 sur 10 : stock +4, partiellement reçue, reste 6.
egal('partiellement_recue', enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => 4]], 1), 'statut après 4 reçus (T-16) :');
egal(14, stock($pdo, 1), 'stock après réception (T-16) :');
egal(4, (int) lire_commande($pdo, $commande)['lignes'][0]['qte_recue'], 'quantité reçue sur la ligne :');

// T-17 : 7 sur un reste de 6 est refusé, rien ne bouge.
refuse(function () use ($pdo, $commande, $ligne) { enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => 7]], 1); }, 'réception au-delà du reste (T-17)');
egal(14, stock($pdo, 1), 'stock après refus (T-17) :');
egal(1, (int) $pdo->query('SELECT COUNT(*) FROM receptions')->fetchColumn(), 'réceptions après refus :');

// Saisies invalides.
refuse(function () use ($pdo, $commande, $ligne) { enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => 'deux']], 1); }, 'quantité en texte');
refuse(function () use ($pdo, $commande, $ligne) { enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => -1]], 1); }, 'quantité négative');
refuse(function () use ($pdo, $commande) { enregistrer_reception($pdo, $commande, [['ligne_id' => 999, 'qte_recue' => 1]], 1); }, 'ligne inconnue');
refuse(function () use ($pdo) { enregistrer_reception($pdo, 999, [['ligne_id' => 1, 'qte_recue' => 1]], 1); }, 'commande inconnue');
refuse(function () use ($pdo, $commande) { enregistrer_reception($pdo, $commande, [], 1); }, 'réception vide');

// T-18 : le reste (6) : statut réceptionnée, stock +6.
egal('receptionnee', enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => 6]], 1), 'statut après réception complète (T-18) :');
egal(20, stock($pdo, 1), 'stock après réception complète (T-18) :');
refuse(function () use ($pdo, $commande, $ligne) { enregistrer_reception($pdo, $commande, [['ligne_id' => $ligne, 'qte_recue' => 1]], 1); }, 'commande déjà reçue');
egal(2, (int) $pdo->query('SELECT COUNT(*) FROM receptions')->fetchColumn(), 'deux réceptions enregistrées :');
egal(2, (int) $pdo->query("SELECT COUNT(*) FROM mouvements_stock WHERE type = 'entree'")->fetchColumn(), 'deux mouvements d\'entrée :');

// Une ligne d'une autre commande ne peut pas être reçue ici.
$autre = creer_commande($pdo, 1, [['variante_id' => 2, 'quantite' => 3]]);
$ligneAutre = lire_commande($pdo, $autre)['lignes'][0]['id'];
$cible = creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 5]]);
egal('Ligne inconnue pour cette commande.', refuse(function () use ($pdo, $cible, $ligneAutre) { enregistrer_reception($pdo, $cible, [['ligne_id' => $ligneAutre, 'qte_recue' => 1]], 1); }, 'ligne d\'une autre commande'), 'ligne d\'une autre commande (message exact) :');
egal(5, stock($pdo, 2), 'stock de l\'autre article inchangé :');

// T-22 : le journal garde une réception et une vente, sans mot de passe.
enregistrer_reception($pdo, $autre, [['ligne_id' => lire_commande($pdo, $autre)['lignes'][0]['id'], 'qte_recue' => 3]], 1);
enregistrer_vente($pdo, 1, 'carte', 0, [['variante_id' => 2, 'quantite' => 1]]);
$contenu = file_get_contents($journal);
egal(3, substr_count($contenu, '"type":"reception"'), 'événements de réception (T-16, T-18, autre commande) :');
egal(1, substr_count($contenu, '"type":"vente"'), 'événements de vente dans le journal :');
egal(0, substr_count($contenu, 'MotDePasse'), 'aucun mot de passe dans le journal :');
unlink($journal);
