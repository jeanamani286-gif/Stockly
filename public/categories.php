<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/produits.php';

exiger_permission('products.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    try {
        creer_categorie($pdo, $_POST['nom'] ?? '');
        poser_message('Catégorie créée.');
        rediriger('categories.php');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$categories = lister_categories($pdo);
$message = prendre_message();

$titre = 'Catégories';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="produits.php">&larr; Produits</a></p>
<h1 class="h4 mb-3">Catégories</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>

<ul class="list-group mb-4">
  <?php foreach ($categories as $categorie): ?>
    <li class="list-group-item"><?= e($categorie['nom']) ?></li>
  <?php endforeach; ?>
  <?php if ($categories === []): ?>
    <li class="list-group-item text-muted">Aucune catégorie.</li>
  <?php endif; ?>
</ul>

<div class="card">
  <div class="card-body">
    <h2 class="h5">Nouvelle catégorie</h2>
    <?php if ($erreur !== ''): ?>
      <div class="alert alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>
    <form method="post" action="categories.php" class="row g-2">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <div class="col">
        <input class="form-control" name="nom" value="<?= e(champ($_POST, 'nom')) ?>" placeholder="Nom de la catégorie" required>
      </div>
      <div class="col-auto"><button class="btn btn-primary" type="submit">Créer</button></div>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
