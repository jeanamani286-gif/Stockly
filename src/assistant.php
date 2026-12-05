<?php
// Assistant à questions prédéfinies (F-28). Il ne devine rien : une question reconnue
// déclenche une fonction du lot concerné, et tout le reste reçoit une limite explicite (T-26).
require_once __DIR__ . '/tableau_bord.php';
require_once __DIR__ . '/stock.php';
require_once __DIR__ . '/commandes.php';
require_once __DIR__ . '/ventes.php';
require_once __DIR__ . '/fournisseurs.php';

const LONGUEUR_MAX_QUESTION = 200;

// Minuscules, sans accents ni ponctuation : « Quel est le CA ? » devient « quel est le ca ».
function normaliser_question($texte)
{
    $texte = mb_strtolower(trim($texte));
    $texte = strtr($texte, [
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'à' => 'a', 'â' => 'a', 'ç' => 'c', 'ô' => 'o',
        'û' => 'u', 'ù' => 'u', 'î' => 'i', 'ï' => 'i',
    ]);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $texte));
}

function contient_un_mot($question, $mots)
{
    foreach ($mots as $mot) {
        if (strpos(' ' . $question . ' ', ' ' . $mot . ' ') !== false) {
            return true;
        }
    }
    return false;
}

// Les questions proposées à l'utilisateur (page de l'assistant et réponse à « aide »).
function questions_possibles()
{
    return [
        'Quel est le chiffre d\'affaires du jour ?',
        'Quel est le chiffre d\'affaires d\'hier ?',
        'Quel est le chiffre d\'affaires du mois ?',
        'Quelle est la dernière vente ?',
        'Quel est le produit le plus vendu ce mois-ci ?',
        'Quel est le produit le moins vendu ce mois-ci ?',
        'Quel est le stock du café ?',
        'Quelles sont les ruptures ?',
        'Quels produits sont en stock faible ?',
        'Quels sont les surstocks ?',
        'Quelle est la valeur du stock ?',
        'Combien de produits y a-t-il ?',
        'Quelle est la dernière commande ?',
        'Combien de commandes en attente ?',
        'Liste des fournisseurs',
    ];
}

function euros($montant)
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

function phrase_indicateurs($pdo, $intitule, $debut, $fin)
{
    $ind = indicateurs_periode($pdo, $debut, $fin);
    return $intitule . ' : ' . euros($ind['chiffre_affaires']) . ' TTC, ' . $ind['nombre_ventes']
        . ' vente(s), panier moyen ' . euros($ind['panier_moyen']) . '.';
}

// $ordre : 'desc' pour le plus vendu du mois, 'asc' pour le moins vendu.
function phrase_produit_vendu($pdo, $intitule, $ordre)
{
    $liste = produits_vendus($pdo, date('Y-m-01'), date('Y-m-t'), $ordre, 1);
    if ($liste === []) {
        return 'Aucune vente ce mois-ci.';
    }
    return $intitule . ' : ' . $liste[0]['nom'] . ' (' . $liste[0]['quantite'] . ' unités).';
}

// Stock des produits dont un mot du nom (3 lettres au moins) figure dans la question.
function phrase_stock_produit($pdo, $question)
{
    $trouves = [];
    foreach (lister_stock($pdo) as $ligne) {
        foreach (explode(' ', normaliser_question($ligne['nom'])) as $mot) {
            if (strlen($mot) >= 3 && contient_un_mot($question, [$mot])) {
                $trouves[] = $ligne['nom'] . ' · ' . $ligne['libelle'] . ' : ' . $ligne['quantite'];
                break;
            }
        }
    }
    if ($trouves === []) {
        return 'Je ne trouve pas ce produit. Essayez avec un mot de son nom, par exemple : stock du café.';
    }
    return 'En stock : ' . implode(', ', array_slice($trouves, 0, 10)) . '.';
}

// Réponse à une question. Renvoie toujours une phrase en texte brut : la page l'échappe.
function repondre($pdo, $question)
{
    if (!is_string($question) || trim($question) === '') {
        return 'Posez une question, par exemple : quelles sont les ruptures ?';
    }
    if (mb_strlen($question) > LONGUEUR_MAX_QUESTION) {
        return 'Question trop longue : essayez plus court.';
    }
    $q = normaliser_question($question);

    // L'ordre compte : les questions les plus précises sont testées en premier.
    if (contient_un_mot($q, ['aide'])) {
        return 'Vous pouvez demander : ' . implode(' ', questions_possibles()) . '.';
    }

    if (contient_un_mot($q, ['stock faible', 'stocks faibles'])) {
        $noms = [];
        foreach (alertes_stock($pdo) as $alerte) {
            if ($alerte['niveau'] === 'faible') {
                $noms[] = $alerte['nom'] . ' · ' . $alerte['libelle'] . ' (' . $alerte['quantite'] . ')';
            }
        }
        return $noms === [] ? 'Aucun stock faible.' : 'Stock faible : ' . implode(', ', $noms) . '.';
    }

    if (contient_un_mot($q, ['valeur'])) {
        $valeur = $pdo->query('SELECT COALESCE(SUM(v.quantite * p.prix_achat), 0)
            FROM variantes v JOIN produits p ON p.id = v.produit_id
            WHERE v.actif = 1 AND p.actif = 1')->fetchColumn();
        return 'Valeur du stock au prix d\'achat : ' . euros((float) $valeur) . '.';
    }

    if (contient_un_mot($q, ['combien de produits', 'nombre de produits'])) {
        $nombre = $pdo->query('SELECT COUNT(*) FROM produits WHERE actif = 1')->fetchColumn();
        return 'La boutique compte ' . $nombre . ' produit(s) actif(s).';
    }

    if (contient_un_mot($q, ['rupture', 'ruptures'])) {
        $noms = [];
        foreach (alertes_stock($pdo) as $alerte) {
            if ($alerte['niveau'] === 'rupture') {
                $noms[] = $alerte['nom'] . ' · ' . $alerte['libelle'];
            }
        }
        return $noms === [] ? 'Aucune rupture de stock.' : 'Ruptures : ' . implode(', ', $noms) . '.';
    }

    if (contient_un_mot($q, ['surstock', 'surstocks'])) {
        $morceaux = [];
        foreach (lister_surstocks($pdo) as $surstock) {
            $morceaux[] = $surstock['nom'] . ' (' . $surstock['quantite'] . ' en stock, maximum ' . $surstock['seuil_max'] . ')';
        }
        return $morceaux === [] ? 'Aucun surstock.' : 'Surstocks : ' . implode(', ', $morceaux) . '.';
    }

    // Après les ruptures et surstocks : « stock du café ».
    if (contient_un_mot($q, ['stock'])) {
        return phrase_stock_produit($pdo, $q);
    }

    if (contient_un_mot($q, ['plus vendu', 'meilleur', 'meilleure'])) {
        return phrase_produit_vendu($pdo, 'Le produit le plus vendu ce mois-ci', 'desc');
    }

    if (contient_un_mot($q, ['moins vendu'])) {
        return phrase_produit_vendu($pdo, 'Le produit le moins vendu ce mois-ci', 'asc');
    }

    if (contient_un_mot($q, ['en attente'])) {
        $nombre = 0;
        foreach (lister_commandes($pdo) as $commande) {
            if ($commande['statut'] === 'commandee' || $commande['statut'] === 'partiellement_recue') {
                $nombre++;
            }
        }
        return $nombre . ' commande(s) en attente de réception.';
    }

    if (contient_un_mot($q, ['commande', 'commandes'])) {
        $commandes = lister_commandes($pdo);
        if ($commandes === []) {
            return 'Aucune commande fournisseur.';
        }
        $derniere = $commandes[0];
        return 'La dernière commande est la n° ' . $derniere['id'] . ', chez ' . $derniere['fournisseur']
            . ' (statut : ' . libelle_statut($derniere['statut']) . ').';
    }

    if (contient_un_mot($q, ['fournisseur', 'fournisseurs'])) {
        $noms = array_column(lister_fournisseurs($pdo), 'nom');
        return $noms === [] ? 'Aucun fournisseur enregistré.' : 'Fournisseurs : ' . implode(', ', $noms) . '.';
    }

    if (contient_un_mot($q, ['derniere vente'])) {
        $ventes = lister_ventes($pdo, null, 1);
        if ($ventes === []) {
            return 'Aucune vente enregistrée.';
        }
        return 'La dernière vente est la n° ' . $ventes[0]['id'] . ' : ' . euros((float) $ventes[0]['total_ttc'])
            . ' TTC, par ' . $ventes[0]['vendeur'] . ', le ' . date('d/m/Y à H:i', strtotime($ventes[0]['date_vente'])) . '.';
    }

    if (contient_un_mot($q, ['hier'])) {
        $hier = date('Y-m-d', strtotime('-1 day'));
        return phrase_indicateurs($pdo, 'Hier', $hier, $hier);
    }

    if (contient_un_mot($q, ['mois'])) {
        return phrase_indicateurs($pdo, 'Ce mois-ci', date('Y-m-01'), date('Y-m-t'));
    }

    if (contient_un_mot($q, ['chiffre', 'ca', 'ventes', 'vente', 'aujourd', 'jour'])) {
        return phrase_indicateurs($pdo, 'Aujourd\'hui', date('Y-m-d'), date('Y-m-d'));
    }

    return 'Je ne sais pas répondre à cette question. Tapez « aide » pour voir ce que je connais.';
}
