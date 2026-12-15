<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

$menu = [
    'dashboard' => 'Tableau de bord',
    'sale' => 'Nouvelle vente',
    'history' => 'Historique des ventes',
    'stock' => 'Produits et stocks',
    'suppliers' => 'Fournisseurs',
    'users' => 'Utilisateurs',
    'journal' => 'Journal'
];

// Ajout de Stockly AI pour le responsable
// et l'administrateur uniquement
if ($manager) {
    $menu['assistant'] = 'Stockly AI';
}

?>

<nav>

    <?php foreach ($menu as $k => $label): ?>

        <?php if (in_array($k, $allowed, true)): ?>

            <a
                class="<?= ($page === $k ? 'active' : '') . ($k === 'assistant' ? ' ai-menu' : '') ?>"
                href="?page=<?= h($k) ?>"
            >

                <?php if ($k === 'assistant'): ?>
                    <span class="ai-menu-icon">✦</span>
                <?php endif; ?>

                <?= h($label) ?>

            </a>

        <?php endif; ?>

    <?php endforeach; ?>

</nav>