<?php
require dirname(__DIR__) . '/src/web.php';

$utilisateur = exiger_connexion();
$pdo = db();

$rubriques = [
    'Ventes' => 'sales.create',
    'Produits' => 'products.manage',
    'Stocks' => 'stock.manage',
    'Fournisseurs' => 'purchases.manage',
    'Statistiques' => 'stats.view',
    'Comptes' => 'users.manage',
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
  <?php foreach ($rubriques as $nom => $permission): ?>
    <?php if (a_permission($pdo, $utilisateur, $permission)): ?>
      <li class="list-group-item d-flex justify-content-between">
        <span><?= e($nom) ?></span>
        <span class="text-muted">bientôt</span>
      </li>
    <?php endif; ?>
  <?php endforeach; ?>
</ul>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
