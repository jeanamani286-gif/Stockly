<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

function stocklyAIContext(): array
{
    // Chiffre d'affaires global
    $global = q("
        SELECT
            COUNT(*) AS nombre_ventes,
            COALESCE(SUM(total), 0) AS chiffre_affaires,
            COALESCE(AVG(total), 0) AS panier_moyen
        FROM ventes
    ")->fetch();

    // Ventes du jour
    $jour = q("
        SELECT
            COUNT(*) AS nombre_ventes,
            COALESCE(SUM(total), 0) AS chiffre_affaires
        FROM ventes
        WHERE DATE(date_vente) = CURRENT_DATE
    ")->fetch();

    // Ventes du mois
    $mois = q("
        SELECT
            COUNT(*) AS nombre_ventes,
            COALESCE(SUM(total), 0) AS chiffre_affaires
        FROM ventes
        WHERE date_vente >= DATE_FORMAT(
            CURRENT_DATE, '%Y-%m-01'
        )
        AND date_vente <= NOW()
    ")->fetch();

    // Évolution des ventes sur 30 jours
    $evolution = q("
        SELECT
            DATE(date_vente) AS jour,
            COUNT(*) AS nombre_ventes,
            SUM(total) AS chiffre_affaires
        FROM ventes
        WHERE date_vente >= CURRENT_DATE - INTERVAL 29 DAY
        AND date_vente <= NOW()
        GROUP BY DATE(date_vente)
        ORDER BY jour ASC
    ")->fetchAll();

    // Situation des stocks avec classification automatique
$stocks = q("
    SELECT
        p.nom AS produit,
        v.reference,
        v.libelle AS variante,
        v.stock,
        v.seuil_min,
        v.seuil_max,
        v.prix_achat,
        v.prix_vente,

        CASE
            WHEN v.stock = 0 THEN 'RUPTURE'
            WHEN v.stock <= v.seuil_min THEN 'STOCK FAIBLE'
            WHEN v.stock > v.seuil_max THEN 'SURSTOCK'
            ELSE 'STOCK NORMAL'
        END AS statut_stock,

        GREATEST(
            v.seuil_min - v.stock, 0
        ) AS quantite_pour_atteindre_seuil_min,

        GREATEST(
            v.stock - v.seuil_max, 0
        ) AS quantite_en_surstock

    FROM variantes v
    JOIN produits p ON p.id = v.produit_id
    WHERE p.actif = 1
    ORDER BY v.stock ASC
    LIMIT 50
")->fetchAll();

    // Produits les plus vendus
    $meilleuresVentes = q("
        SELECT
            p.nom AS produit,
            v.libelle AS variante,
            SUM(l.quantite) AS quantite_vendue,
            SUM(l.quantite * l.prix) AS chiffre_affaires
        FROM lignes_vente l
        JOIN variantes v ON v.id = l.variante_id
        JOIN produits p ON p.id = v.produit_id
        GROUP BY p.id, p.nom, v.id, v.libelle
        ORDER BY quantite_vendue DESC
        LIMIT 10
    ")->fetchAll();

    // Performances des employés
    $employes = q("
        SELECT
            u.nom,
            u.prenoms,
            u.role,
            COUNT(v.id) AS nombre_ventes,
            COALESCE(SUM(v.total), 0) AS chiffre_affaires
        FROM utilisateurs u
        LEFT JOIN ventes v ON v.utilisateur_id = u.id
        WHERE u.role <> 'admin'
        GROUP BY u.id, u.nom, u.prenoms, u.role
        ORDER BY chiffre_affaires DESC
        LIMIT 20
    ")->fetchAll();

    // Calcul des marges commerciales
    $marges = q("
        SELECT
            COALESCE(SUM(quantite * prix), 0) AS recettes,
            COALESCE(SUM(quantite * cout), 0) AS cout_total,
            COALESCE(
                SUM(quantite * (prix - cout)), 0
            ) AS marge_brute
        FROM lignes_vente
    ")->fetch();

    // Fournisseurs actifs
    $fournisseurs = q("
        SELECT
            nom,
            specialite,
            delai_livraison
        FROM fournisseurs
        WHERE actif = 1
        LIMIT 20
    ")->fetchAll();

    return [
        'date_analyse' => date('Y-m-d H:i:s'),
        'statistiques_globales' => $global,
        'ventes_du_jour' => $jour,
        'ventes_du_mois' => $mois,
        'evolution_30_jours' => $evolution,
        'stocks' => $stocks,
        'meilleures_ventes' => $meilleuresVentes,
        'performances_employes' => $employes,
        'marges_commerciales' => $marges,
        'fournisseurs' => $fournisseurs
    ];
}