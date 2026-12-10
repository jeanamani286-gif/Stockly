<?php
// Rubriques de l'application, partagées par le menu latéral et l'accueil.
// Nom => [permission requise, page, description, dessin de l'icône (tracé SVG)].
function menu_stockly()
{
    return [
        'Ventes' => ['sales.create', 'ventes.php', 'Enregistrer une nouvelle vente',
            'M3 3h2l2.4 12h10.8L21 7H6M9 20h.01M17 20h.01'],
        'Historique' => ['sales.view', 'ventes_historique.php', 'Retrouver les ventes passées',
            'M12 8v4l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18'],
        'Produits' => ['products.manage', 'produits.php', 'Catalogue, variantes et catégories',
            'M12 3l8 4v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10'],
        'Stocks' => ['stock.manage', 'stock.php', 'Quantités, ajustements et alertes',
            'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        'Fournisseurs' => ['purchases.manage', 'fournisseurs.php', 'Coordonnées des fournisseurs',
            'M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19h.01M17 19h.01'],
        'Commandes' => ['purchases.manage', 'commandes.php', 'Commander auprès des fournisseurs',
            'M7 4h10v3H7zM7 5H5v16h14V5h-2M9 12h6M9 16h6'],
        'Réceptions' => ['purchases.manage', 'receptions.php', 'Saisir les livraisons reçues',
            'M4 14v6h16v-6M12 4v11M8 11l4 4 4-4'],
        'Statistiques' => ['stats.view', 'tableau_bord.php', 'Chiffre d\'affaires et meilleures ventes',
            'M3 17l6-6 4 4 8-8M15 7h6v6'],
        'Assistant' => ['ai.use', 'assistant.php', 'Poser une question sur la boutique',
            'M4 5h16v11H9l-5 4zM9 10h.01M12 10h.01M15 10h.01'],
        'Comptes' => ['users.manage', 'comptes.php', 'Utilisateurs et rôles',
            'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c0-4 3.6-6 8-6s8 2 8 6'],
    ];
}

function icone($trace)
{
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $trace . '"/></svg>';
}
