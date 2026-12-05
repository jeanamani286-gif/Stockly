<?php
// Assistant à questions prédéfinies (F-28, T-26).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/ventes.php';
require_once dirname(__DIR__) . '/src/commandes.php';
require_once dirname(__DIR__) . '/src/assistant.php';

$journal = sys_get_temp_dir() . '/stockly_assistant_test.log';
@unlink($journal);
putenv('STOCKLY_JOURNAL=' . $journal);

$pdo = base_test();
recreer_base($pdo);
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id) VALUES (1, 'Bruno', 'bruno@test.test', 'x', 2)");
$pdo->exec("INSERT INTO fournisseurs (id, nom) VALUES (1, 'Grossiste')");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente, seuil_min, seuil_max, actif) VALUES
    (1, 'REF-A', 'Café', 5, 10, 2, 5, 1), (2, 'REF-B', 'Thé', 1, 2, 0, NULL, 1)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite, actif) VALUES
    (1, 1, 'Standard', 6, 1), (2, 2, 'Standard', 0, 1)");

// Une vente du jour de 3 cafés : 30 € HT, 36 € TTC avec 20 % de taxe.
enregistrer_vente($pdo, 1, 'carte', 20, [['variante_id' => 1, 'quantite' => 3]]);
// Une commande en attente chez le grossiste.
creer_commande($pdo, 1, [['variante_id' => 1, 'quantite' => 4]]);
// Après la vente, il reste 3 cafés : on remonte le stock à 9 pour avoir un surstock (maximum 5).
$pdo->exec('UPDATE variantes SET quantite = 9 WHERE id = 1');

function contient($texte, $morceau, $message)
{
    if (strpos($texte, $morceau) === false) {
        throw new RuntimeException("$message : « $morceau » absent de « $texte »");
    }
}

// Chaque intention renvoie la bonne information.
contient(repondre($pdo, "Quel est le chiffre d'affaires du jour ?"), '36,00', 'chiffre d\'affaires du jour');
contient(repondre($pdo, 'Combien de ventes aujourd\'hui ?'), '1 vente', 'nombre de ventes du jour');
contient(repondre($pdo, 'Y a-t-il des ruptures ?'), 'Thé', 'ruptures');
contient(repondre($pdo, 'RUPTURES !!'), 'Thé', 'ruptures, majuscules et ponctuation');
contient(repondre($pdo, 'Quels sont les surstocks ?'), 'Café (9 en stock, maximum 5)', 'surstocks');
contient(repondre($pdo, 'Quel est le produit le plus vendu ce mois-ci ?'), 'Café (3 unités)', 'produit le plus vendu');
contient(repondre($pdo, 'Quelle est la dernière commande ?'), 'n° 1', 'dernière commande');
contient(repondre($pdo, 'Quelle est la dernière commande ?'), 'Grossiste', 'fournisseur de la dernière commande');

// T-26 : une question hors liste reçoit la limite, pas une réponse inventée.
contient(repondre($pdo, 'Quelle est la capitale de la France ?'), 'Je ne sais pas répondre', 'question hors liste (T-26)');
if (strpos(repondre($pdo, 'Quelle est la capitale de la France ?'), '36,00') !== false) {
    throw new RuntimeException('question hors liste : un chiffre inventé apparaît');
}

// Les accents ne comptent pas : « commandé » est reconnu comme « commande ».
contient(repondre($pdo, 'Quelle est la dernière commandé ?'), 'n° 1', 'accent sur un mot-clé');

// Saisies vides ou trop longues.
contient(repondre($pdo, '   '), 'Posez une question', 'question vide');
contient(repondre($pdo, str_repeat('a', 201)), 'trop longue', 'question trop longue');

@unlink($journal);
