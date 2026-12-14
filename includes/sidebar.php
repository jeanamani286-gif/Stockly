<?php
if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }
?>
    <nav>
        <?php
        foreach (['dashboard' => 'Tableau de bord', 'sale' => 'Nouvelle vente', 'history' => 'Historique des ventes', 'stock' => 'Produits et stocks', 'suppliers' => 'Fournisseurs', 'users' => 'Utilisateurs', 'journal' => 'Journal'] as $k => $label):if (in_array($k, $allowed)): ?><a class="<?= $page === $k?'active':'' ?>" href="?page=<?= $k ?>"><?= h($label) ?>
    </a>
    <?php
    endif;
    endforeach ?>
</nav>
