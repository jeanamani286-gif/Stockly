<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/produits.php';

exiger_permission('products.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    try {
        $id = creer_produit($pdo, $_POST);
        poser_message('Produit créé.');
        rediriger('produit.php?id=' . $id);
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$recherche = champ($_GET, 'q');
$produits = rechercher_produits($pdo, $recherche);
$categories = lister_categories($pdo);
$message = prendre_message();

$titre = 'Produits';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Produits</h1>
  <a class="btn btn-outline-primary btn-sm" href="categories.php">Catégories</a>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get" action="produits.php">
  <div class="col">
    <input class="form-control" type="search" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par nom ou référence">
  </div>
  <div class="col-auto"><button class="btn btn-primary" type="submit">Rechercher</button></div>
</form>

<div class="table-responsive mb-4">
  <table class="table table-sm align-middle bg-white">
    <thead>
      <tr><th>Référence</th><th>Nom</th><th>Catégorie</th><th class="text-end">Prix de vente</th><th class="text-end">Stock</th><th>État</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($produits as $produit): ?>
        <tr>
          <td><?= e($produit['reference']) ?></td>
          <td><?= e($produit['nom']) ?></td>
          <td><?= e($produit['categorie'] ?? '—') ?></td>
          <td class="text-end"><?= e(number_format((float) $produit['prix_vente'], 2, ',', ' ')) ?> €</td>
          <td class="text-end"><?= e($produit['stock']) ?></td>
          <td><?= $produit['actif'] ? '<span class="badge text-bg-success">Actif</span>' : '<span class="badge text-bg-secondary">Désactivé</span>' ?></td>
          <td class="text-end"><a href="produit.php?id=<?= e($produit['id']) ?>">Ouvrir</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($produits === []): ?>
        <tr><td colspan="7" class="text-muted text-center">Aucun produit.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-body">
    <h2 class="h5">Nouveau produit</h2>
    <?php if ($erreur !== ''): ?>
      <div class="alert alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>
    <form method="post" action="produits.php" class="row g-3">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <div class="col-md-4">
        <label class="form-label" for="reference">Référence</label>
        <input class="form-control" id="reference" name="reference" value="<?= e(champ($_POST, 'reference')) ?>" required>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="nom">Nom</label>
        <input class="form-control" id="nom" name="nom" value="<?= e(champ($_POST, 'nom')) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="categorie_id">Catégorie</label>
        <select class="form-select" id="categorie_id" name="categorie_id">
          <option value="">Aucune</option>
          <?php foreach ($categories as $categorie): ?>
            <option value="<?= e($categorie['id']) ?>" <?= champ($_POST, 'categorie_id') === (string) $categorie['id'] ? 'selected' : '' ?>><?= e($categorie['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="seuil_min">Seuil minimal de stock</label>
        <input class="form-control" id="seuil_min" name="seuil_min" value="<?= e(champ($_POST, 'seuil_min')) ?>" inputmode="numeric" placeholder="0">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="prix_achat">Prix d'achat (€)</label>
        <input class="form-control" id="prix_achat" name="prix_achat" value="<?= e(champ($_POST, 'prix_achat')) ?>" inputmode="decimal" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="prix_vente">Prix de vente (€)</label>
        <input class="form-control" id="prix_vente" name="prix_vente" value="<?= e(champ($_POST, 'prix_vente')) ?>" inputmode="decimal" required>
      </div>
      <div class="col-12"><button class="btn btn-primary" type="submit">Créer le produit</button></div>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
