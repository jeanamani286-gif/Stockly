<?php
// Tableau de bord du responsable : chiffre d'affaires, ventes, produits (F-18, F-19).
// Les dates sont au format AAAA-MM-JJ, bornes incluses.

function verifier_periode($debut, $fin)
{
    foreach ([$debut, $fin] as $date) {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate(
            (int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new InvalidArgumentException('Date invalide : le format attendu est AAAA-MM-JJ.');
        }
    }
    if ($debut > $fin) {
        throw new InvalidArgumentException('La date de début doit précéder la date de fin.');
    }
}

// Chiffre d'affaires TTC, nombre de ventes et panier moyen sur une période.
function indicateurs_periode($pdo, $debut, $fin)
{
    verifier_periode($debut, $fin);
    $requete = $pdo->prepare('SELECT COALESCE(SUM(total_ttc), 0) AS ca, COUNT(*) AS nombre
        FROM ventes WHERE DATE(date_vente) BETWEEN ? AND ?');
    $requete->execute([$debut, $fin]);
    $ligne = $requete->fetch();
    $ca = (float) $ligne['ca'];
    $nombre = (int) $ligne['nombre'];
    return [
        'chiffre_affaires' => $ca,
        'nombre_ventes' => $nombre,
        'panier_moyen' => $nombre === 0 ? 0.0 : round($ca / $nombre, 2),
    ];
}

// Produits vendus sur une période, classés par quantité : 'desc' pour les plus vendus, 'asc' pour les moins vendus.
function produits_vendus($pdo, $debut, $fin, $ordre, $limite = 10)
{
    verifier_periode($debut, $fin);
    if ($ordre !== 'desc' && $ordre !== 'asc') {
        throw new InvalidArgumentException('Ordre de tri inconnu.');
    }
    $limite = max(1, (int) $limite);
    $requete = $pdo->prepare("SELECT p.id, p.nom, SUM(l.quantite) AS quantite
        FROM lignes_vente l
        JOIN ventes v ON v.id = l.vente_id
        JOIN variantes va ON va.id = l.variante_id
        JOIN produits p ON p.id = va.produit_id
        WHERE DATE(v.date_vente) BETWEEN ? AND ?
        GROUP BY p.id, p.nom
        ORDER BY quantite $ordre, p.nom
        LIMIT $limite");
    $requete->execute([$debut, $fin]);
    return $requete->fetchAll();
}

// Variantes dont le stock dépasse le seuil maximal de leur produit (surstock).
// Un produit sans seuil maximal n'a pas de surstock.
function lister_surstocks($pdo)
{
    return $pdo->query('SELECT v.id AS variante_id, p.nom, v.libelle, v.quantite, p.seuil_max
        FROM variantes v JOIN produits p ON p.id = v.produit_id
        WHERE v.actif = 1 AND p.actif = 1 AND p.seuil_max IS NOT NULL AND v.quantite > p.seuil_max
        ORDER BY v.quantite DESC, p.nom')->fetchAll();
}
