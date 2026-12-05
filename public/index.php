<?php
require dirname(__DIR__) . '/src/web.php';

$utilisateur = exiger_connexion();
$pdo = db();

// Rubrique => [permission requise, page]. Une page vide veut dire « pas encore construite ».
$rubriques = [
    'Ventes' => ['sales.create', 'ventes.php'],
    'Produits' => ['products.manage', 'produits.php'],
    'Stocks' => ['stock.manage', 'stock.php'],
    'Fournisseurs' => ['purchases.manage', 'fournisseurs.php'],
    'Commandes' => ['purchases.manage', 'commandes.php'],
    'Réceptions' => ['purchases.manage', 'receptions.php'],
    'Assistant' => ['ai.use', 'assistant.php'],
    'Statistiques' => ['stats.view', 'tableau_bord.php'],
    'Comptes' => ['users.manage', 'comptes.php'],
];

$titre = 'Accueil';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h4 mb-1">Bonjour <?= e($utilisateur['nom']) ?></h1>
    <span class="badge text-bg-secondary"><?= e($utilisateur['role']) ?></span>
  </div>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
    <button class="btn btn-outline-secondary" type="submit">Se déconnecter</button>
  </form>
</div>

<ul class="list-group">
  <?php foreach ($rubriques as $nom => [$permission, $page]): ?>
    <?php if (a_permission($pdo, $utilisateur, $permission)): ?>
      <?php if ($page !== ''): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e($page) ?>">
          <span><?= e($nom) ?></span>
          <span class="text-muted">&rsaquo;</span>
        </a>
      <?php else: ?>
        <li class="list-group-item d-flex justify-content-between">
          <span><?= e($nom) ?></span>
          <span class="text-muted">bientôt</span>
        </li>
      <?php endif; ?>
    <?php endif; ?>
  <?php endforeach; ?>
</ul>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
