<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/stock.php';

$utilisateur = exiger_permission('stock.manage');
$pdo = db();

$recherche = champ($_GET, 'q');
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $recherche = champ($_POST, 'q');
    try {
        $nouveau = ajuster_stock($pdo, (int) champ($_POST, 'variante_id'), $_POST['difference'] ?? '',
            $_POST['motif'] ?? '', $utilisateur['id']);
        poser_message("Stock ajusté : $nouveau unité(s) en stock.");
        rediriger('stock.php' . ($recherche !== '' ? '?q=' . urlencode($recherche) : ''));
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$alertes = alertes_stock($pdo);
$stock = lister_stock($pdo, $recherche);
$message = prendre_message();

// Historique d'une variante, si on a cliqué sur « Historique ».
$varianteId = filter_var($_GET['variante'] ?? '', FILTER_VALIDATE_INT);
$variante = $varianteId === false ? null : lire_variante($pdo, $varianteId);
$mouvements = $variante === null ? [] : historique_mouvements($pdo, $varianteId);

// Variation affichée : une sortie retire du stock, une entrée en ajoute, un ajustement porte son signe.
function variation($mouvement)
{
    if ($mouvement['type'] === 'sortie') {
        return '-' . $mouvement['quantite'];
    }
    return ($mouvement['quantite'] > 0 ? '+' : '') . $mouvement['quantite'];
}

$titre = 'Stock';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<h1 class="h4 mb-3">Stock</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-body">
    <h2 class="h5">Alertes</h2>
    <?php if ($alertes === []): ?>
      <p class="text-muted mb-0">Aucune alerte : tous les stocks sont au-dessus de leur seuil.</p>
    <?php else: ?>
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Produit</th><th>Variante</th><th class="text-end">Stock</th><th class="text-end">Seuil</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($alertes as $alerte): ?>
            <tr>
              <td><?= e($alerte['reference']) ?> · <?= e($alerte['nom']) ?></td>
              <td><?= e($alerte['libelle']) ?></td>
              <td class="text-end"><?= e($alerte['quantite']) ?></td>
              <td class="text-end"><?= e($alerte['seuil_min']) ?></td>
              <td><?= $alerte['niveau'] === 'rupture' ? '<span class="badge text-bg-danger">Rupture</span>' : '<span class="badge text-bg-warning">Stock faible</span>' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<form class="row g-2 mb-3" method="get" action="stock.php">
  <div class="col">
    <input class="form-control" type="search" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par nom ou référence">
  </div>
  <div class="col-auto"><button class="btn btn-primary" type="submit">Rechercher</button></div>
</form>

<div class="table-responsive mb-4">
  <table class="table table-sm align-middle bg-white">
    <thead>
      <tr><th>Produit</th><th>Variante</th><th class="text-end">Stock</th><th class="text-end">Seuil</th><th>Ajuster le stock</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($stock as $ligne): ?>
        <tr>
          <td><?= e($ligne['reference']) ?> · <?= e($ligne['nom']) ?></td>
          <td><?= e($ligne['libelle']) ?></td>
          <td class="text-end"><?= e($ligne['quantite']) ?></td>
          <td class="text-end"><?= e($ligne['seuil_min']) ?></td>
          <td>
            <form class="d-flex gap-1" method="post" action="stock.php">
              <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
              <input type="hidden" name="variante_id" value="<?= e($ligne['variante_id']) ?>">
              <input type="hidden" name="q" value="<?= e($recherche) ?>">
              <input class="form-control form-control-sm" style="width: 5rem" name="difference" placeholder="+5 ou -2" inputmode="numeric" required>
              <input class="form-control form-control-sm" name="motif" placeholder="Motif (obligatoire)" required>
              <button class="btn btn-outline-primary btn-sm" type="submit">Ajuster</button>
            </form>
          </td>
          <td><a href="stock.php?variante=<?= e($ligne['variante_id']) ?><?= $recherche !== '' ? '&amp;q=' . e(urlencode($recherche)) : '' ?>">Historique</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($stock === []): ?>
        <tr><td colspan="6" class="text-muted text-center">Aucune variante.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($variante !== null): ?>
  <div class="card">
    <div class="card-body">
      <h2 class="h5">Historique : <?= e($variante['nom']) ?> · <?= e($variante['libelle']) ?></h2>
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Date</th><th>Type</th><th class="text-end">Variation</th><th>Motif</th><th>Par</th></tr></thead>
        <tbody>
          <?php foreach ($mouvements as $mouvement): ?>
            <tr>
              <td><?= e(date('d/m/Y H:i', strtotime($mouvement['date_mvt']))) ?></td>
              <td><?= e($mouvement['type']) ?></td>
              <td class="text-end"><?= e(variation($mouvement)) ?></td>
              <td><?= e($mouvement['motif']) ?></td>
              <td><?= e($mouvement['utilisateur'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($mouvements === []): ?>
            <tr><td colspan="5" class="text-muted text-center">Aucun mouvement.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
