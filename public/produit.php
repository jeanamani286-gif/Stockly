<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/produits.php';

exiger_permission('products.manage');
$pdo = db();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$produit = $id === false ? null : lire_produit($pdo, $id);
if ($produit === null) {
    page_erreur(404, 'Produit introuvable.');
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = champ($_POST, 'action');
    try {
        if ($action === 'modifier') {
            modifier_produit($pdo, $id, $_POST);
            poser_message('Produit modifié.');
        } elseif ($action === 'desactiver') {
            desactiver_produit($pdo, $id);
            poser_message('Produit désactivé : il n\'est plus vendable.');
        } elseif ($action === 'reactiver') {
            reactiver_produit($pdo, $id);
            poser_message('Produit réactivé.');
        } elseif ($action === 'variante') {
            ajouter_variante($pdo, $id, $_POST['libelle'] ?? '');
            poser_message('Variante ajoutée. Son stock est à 0.');
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        rediriger('produit.php?id=' . $id);
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

// Après une erreur, le formulaire garde ce qui vient d'être saisi.
$saisie = $erreur !== '' && champ($_POST, 'action') === 'modifier' ? $_POST : $produit;
$categories = lister_categories($pdo);
$variantes = lister_variantes($pdo, $id);
$message = prendre_message();

$titre = $produit['nom'];
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="produits.php">&larr; Produits</a></p>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0"><?= e($produit['nom']) ?>
    <?= $produit['actif'] ? '' : '<span class="badge text-bg-secondary">Désactivé</span>' ?></h1>
  <form method="post" action="produit.php?id=<?= e($id) ?>">
    <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
    <?php if ($produit['actif']): ?>
      <input type="hidden" name="action" value="desactiver">
      <button class="btn btn-outline-danger btn-sm" type="submit">Désactiver</button>
    <?php else: ?>
      <input type="hidden" name="action" value="reactiver">
      <button class="btn btn-outline-success btn-sm" type="submit">Réactiver</button>
    <?php endif; ?>
  </form>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-body">
    <h2 class="h5">Informations</h2>
    <form method="post" action="produit.php?id=<?= e($id) ?>" class="row g-3">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="action" value="modifier">
      <div class="col-md-4">
        <label class="form-label" for="reference">Référence</label>
        <input class="form-control" id="reference" name="reference" value="<?= e(champ($saisie, 'reference')) ?>" required>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="nom">Nom</label>
        <input class="form-control" id="nom" name="nom" value="<?= e(champ($saisie, 'nom')) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="categorie_id">Catégorie</label>
        <select class="form-select" id="categorie_id" name="categorie_id">
          <option value="">Aucune</option>
          <?php foreach ($categories as $categorie): ?>
            <option value="<?= e($categorie['id']) ?>" <?= (string) ($saisie['categorie_id'] ?? '') === (string) $categorie['id'] ? 'selected' : '' ?>><?= e($categorie['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="seuil_min">Seuil minimal de stock</label>
        <input class="form-control" id="seuil_min" name="seuil_min" value="<?= e(champ($saisie, 'seuil_min')) ?>" inputmode="numeric">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="prix_achat">Prix d'achat (€)</label>
        <input class="form-control" id="prix_achat" name="prix_achat" value="<?= e(champ($saisie, 'prix_achat')) ?>" inputmode="decimal" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="prix_vente">Prix de vente (€)</label>
        <input class="form-control" id="prix_vente" name="prix_vente" value="<?= e(champ($saisie, 'prix_vente')) ?>" inputmode="decimal" required>
      </div>
      <div class="col-12"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <h2 class="h5">Variantes</h2>
    <table class="table table-sm align-middle">
      <thead><tr><th>Libellé</th><th class="text-end">Stock</th></tr></thead>
      <tbody>
        <?php foreach ($variantes as $variante): ?>
          <tr><td><?= e($variante['libelle']) ?></td><td class="text-end"><?= e($variante['quantite']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <form method="post" action="produit.php?id=<?= e($id) ?>" class="row g-2">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="action" value="variante">
      <div class="col">
        <input class="form-control" name="libelle" placeholder="Nouvelle variante (ex. Taille M)" required>
      </div>
      <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Ajouter</button></div>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
