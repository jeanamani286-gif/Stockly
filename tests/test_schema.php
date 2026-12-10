<?php
// Tests du schéma : la base doit refuser elle-même les données incohérentes.
require __DIR__ . '/outils.php';

/**
 * Vérifie que MySQL refuse la requête pour la raison attendue.
 * 1048 = valeur obligatoire, 1062 = doublon, 1452 = référence inconnue, 3819 = contrainte CHECK.
 */
function attendre_refus($pdo, $sql, $codeAttendu, $message)
{
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        egal($codeAttendu, $e->errorInfo[1], "$message :");
        return;
    }
    throw new RuntimeException("$message : la base a accepté");
}

/** Retourne la première valeur du résultat, en nombre entier. */
function compter($pdo, $sql)
{
    return (int) $pdo->query($sql)->fetchColumn();
}

$pdo = base_test();
recreer_base($pdo);

// 1. Toutes les tables acceptent les transactions et les clés étrangères.
$autres = $pdo->query("SELECT table_name FROM information_schema.tables
    WHERE table_schema = DATABASE() AND engine <> 'InnoDB'")->fetchAll(PDO::FETCH_COLUMN);
egal([], $autres, 'tables hors InnoDB :');

// 2. Le paiement a sa propre table.
$colonnes = "SELECT column_name FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position";
$requete = $pdo->prepare($colonnes);
$requete->execute(['paiements']);
egal(['id', 'vente_id', 'mode', 'montant'], $requete->fetchAll(PDO::FETCH_COLUMN), 'colonnes de paiements :');
$requete->execute(['ventes']);
verifier(!in_array('mode_paiement', $requete->fetchAll(PDO::FETCH_COLUMN)), 'ventes contient encore mode_paiement');

// 3. Index demandés par le cahier des charges.
foreach ([['ventes', 'date_vente'], ['lignes_vente', 'variante_id']] as [$table, $colonne]) {
    $nombre = compter($pdo, "SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = '$table' AND column_name = '$colonne'");
    verifier($nombre > 0, "index absent sur $table.$colonne");
}

// Jeu minimal de données valides.
$pdo->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe, role_id)
    VALUES (1, 'Test', 'test@example.test', 'x', 3)");
$pdo->exec("INSERT INTO produits (id, reference, nom, prix_achat, prix_vente) VALUES (1, 'REF-001', 'Produit', 5, 10)");
$pdo->exec("INSERT INTO variantes (id, produit_id, libelle, quantite) VALUES (1, 1, 'Standard', 10)");
$pdo->exec("INSERT INTO ventes (id, vendeur_id, total_ht, total_taxe, total_ttc) VALUES (1, 1, 10, 2, 12)");
$pdo->exec("INSERT INTO paiements (vente_id, mode, montant) VALUES (1, 'carte', 12)");
$pdo->exec("INSERT INTO fournisseurs (id, nom) VALUES (1, 'Fournisseur')");
$pdo->exec("INSERT INTO commandes_fournisseur (id, fournisseur_id, statut) VALUES (1, 1, 'commandee')");
$pdo->exec("INSERT INTO lignes_commande (id, commande_id, variante_id, qte_commandee, cout_unitaire)
    VALUES (1, 1, 1, 10, 5)");

// 4. T-17 : on ne reçoit pas plus que la quantité commandée.
attendre_refus($pdo, 'UPDATE lignes_commande SET qte_recue = 11 WHERE id = 1', 3819, 'réception de 11 sur 10');
$pdo->exec('UPDATE lignes_commande SET qte_recue = 10 WHERE id = 1');

// 5. Valeurs négatives ou nulles refusées.
attendre_refus($pdo, 'UPDATE produits SET prix_vente = -1 WHERE id = 1', 3819, 'prix de vente négatif');
attendre_refus($pdo, 'UPDATE produits SET seuil_min = -1 WHERE id = 1', 3819, 'seuil négatif');
attendre_refus($pdo, 'UPDATE variantes SET quantite = -1 WHERE id = 1', 3819, 'stock négatif');
attendre_refus($pdo, "INSERT INTO paiements (vente_id, mode, montant) VALUES (1, 'carte', -1)", 3819, 'paiement négatif');
attendre_refus($pdo, 'UPDATE lignes_commande SET qte_commandee = 0, qte_recue = 0 WHERE id = 1', 3819, 'commande de 0');
attendre_refus($pdo, 'INSERT INTO receptions (commande_id, ligne_id, qte_recue) VALUES (1, 1, 0)', 3819, 'réception de 0');
attendre_refus($pdo, 'UPDATE utilisateurs SET actif = NULL WHERE id = 1', 1048, 'compte sans état');

// 6. T-05 : la référence d'un produit est unique.
attendre_refus($pdo, "INSERT INTO produits (reference, nom, prix_achat, prix_vente)
    VALUES ('REF-001', 'Doublon', 1, 2)", 1062, 'référence en double');

// 7. Références inconnues refusées.
attendre_refus($pdo, "INSERT INTO paiements (vente_id, mode, montant) VALUES (999, 'carte', 1)", 1452, 'vente inconnue');
attendre_refus($pdo, 'INSERT INTO receptions (commande_id, ligne_id, qte_recue) VALUES (1, 999, 1)', 1452, 'ligne inconnue');
attendre_refus($pdo, "INSERT INTO mouvements_stock (variante_id, type, quantite, motif, utilisateur_id)
    VALUES (1, 'entree', 1, 'Test', 999)", 1452, 'utilisateur inconnu');

// 8. Permissions de chaque rôle.
$droits = 'SELECT COUNT(*) FROM role_permissions rp JOIN roles r ON r.id = rp.role_id WHERE r.nom = ';
egal(8, compter($pdo, $droits . "'administrateur'"), 'administrateur :');
egal(7, compter($pdo, $droits . "'responsable'"), 'responsable :');
$vendeur = $pdo->query("SELECT p.code FROM role_permissions rp
    JOIN roles r ON r.id = rp.role_id JOIN permissions p ON p.id = rp.permission_id
    WHERE r.nom = 'vendeur' ORDER BY p.code")->fetchAll(PDO::FETCH_COLUMN);
egal(['sales.create', 'sales.view'], $vendeur, 'vendeur :');

// 9. Données de démonstration, sur une base neuve.
recreer_base($pdo);
executer_sql($pdo, dirname(__DIR__) . '/sql/seed.sql');
verifier(compter($pdo, 'SELECT COUNT(*) FROM produits') >= 10, 'moins de 10 produits');
egal(0, compter($pdo, 'SELECT COUNT(*) FROM produits p
    LEFT JOIN variantes v ON v.produit_id = p.id WHERE v.id IS NULL'), 'produits sans variante :');
verifier(compter($pdo, 'SELECT COUNT(*) FROM (SELECT produit_id FROM variantes
    GROUP BY produit_id HAVING COUNT(*) >= 2) AS t') > 0, 'aucun produit à deux variantes');
verifier(compter($pdo, 'SELECT COUNT(*) FROM variantes v
    JOIN produits p ON p.id = v.produit_id WHERE v.quantite <= p.seuil_min') > 0, 'aucun stock faible');
verifier(compter($pdo, 'SELECT COUNT(*) FROM fournisseurs') > 0, 'aucun fournisseur');
egal(0, compter($pdo, 'SELECT COUNT(*) FROM utilisateurs'), 'comptes dans les données :');

echo "schema : OK\n";
