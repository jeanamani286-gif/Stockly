<?php
// Assistant à questions prédéfinies (F-28). Il ne devine rien : une question reconnue
// déclenche une fonction du lot concerné, et tout le reste reçoit une limite explicite (T-26).
require_once __DIR__ . '/tableau_bord.php';
require_once __DIR__ . '/stock.php';
require_once __DIR__ . '/commandes.php';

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

    if (contient_un_mot($q, ['plus vendu', 'meilleur', 'meilleure'])) {
        $debut = date('Y-m-01');
        $fin = date('Y-m-t');
        $liste = produits_vendus($pdo, $debut, $fin, 'desc', 1);
        if ($liste === []) {
            return 'Aucune vente ce mois-ci.';
        }
        return 'Le produit le plus vendu ce mois-ci : ' . $liste[0]['nom'] . ' (' . $liste[0]['quantite'] . ' unités).';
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

    if (contient_un_mot($q, ['chiffre', 'ca', 'ventes', 'vente', 'aujourd', 'jour'])) {
        $jour = date('Y-m-d');
        $ind = indicateurs_periode($pdo, $jour, $jour);
        return 'Aujourd\'hui : ' . number_format($ind['chiffre_affaires'], 2, ',', ' ') . ' € TTC, '
            . $ind['nombre_ventes'] . ' vente(s), panier moyen ' . number_format($ind['panier_moyen'], 2, ',', ' ') . ' €.';
    }

    return 'Je ne sais pas répondre à cette question. Je connais : le chiffre d\'affaires du jour, '
        . 'les ruptures, les surstocks, le produit le plus vendu du mois et la dernière commande.';
}
