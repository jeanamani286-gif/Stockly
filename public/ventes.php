<?php
require dirname(__DIR__) . '/src/web.php';

exiger_permission('sales.create');
$pdo = db();

// Taux unique de cette version : le serveur le vérifie aussi (entre 0 et 100).
define('TAUX_TAXE', 20);

// Seules les variantes en stock peuvent être vendues.
$variantes = $pdo->query("SELECT v.id, v.libelle, v.quantite, p.nom, p.prix_vente
    FROM variantes v JOIN produits p ON p.id = v.produit_id
    WHERE v.actif = 1 AND p.actif = 1 AND v.quantite > 0
    ORDER BY p.nom, v.libelle")->fetchAll();

$titre = 'Vente';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a> · <a href="ventes_historique.php">Historique des ventes</a></p>
<h1 class="h4 mb-3">Nouvelle vente</h1>

<div id="message" class="alert" role="status" hidden></div>

<div class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-md-7">
        <label class="form-label" for="variante">Produit</label>
        <select class="form-select" id="variante">
          <?php foreach ($variantes as $variante):
            $prix = number_format((float) $variante['prix_vente'], 2, '.', '');
            $libelle = $variante['nom'] . ' · ' . $variante['libelle'];
          ?>
            <option value="<?= e($variante['id']) ?>"
              data-prix="<?= e($prix) ?>"
              data-stock="<?= e($variante['quantite']) ?>"
              data-label="<?= e($libelle) ?>"><?= e($libelle) ?> (<?= e(number_format((float) $variante['prix_vente'], 2, ',', ' ')) ?> €, stock <?= e($variante['quantite']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <?php if ($variantes === []): ?>
          <div class="form-text">Aucun produit en stock à vendre.</div>
        <?php endif; ?>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="quantite">Quantité</label>
        <input class="form-control" id="quantite" type="number" min="1" step="1" value="1">
      </div>
      <div class="col-md-3">
        <button class="btn btn-outline-primary w-100" id="ajouter" type="button">Ajouter</button>
      </div>
    </div>
  </div>
</div>

<div class="table-responsive mb-3">
  <table class="table align-middle bg-white">
    <thead><tr><th>Article</th><th class="text-end">Quantité</th><th class="text-end">Montant HT</th><th></th></tr></thead>
    <tbody id="lignes"></tbody>
  </table>
</div>

<div class="row g-3 align-items-end">
  <div class="col-md-4">
    <label class="form-label" for="mode">Mode de paiement</label>
    <select class="form-select" id="mode">
      <option value="especes">Espèces</option>
      <option value="carte">Carte</option>
      <option value="mobile">Mobile</option>
      <option value="autre">Autre</option>
    </select>
  </div>
  <div class="col-md-4">
    <div class="small text-muted">Total HT : <span id="total-ht">0,00 €</span></div>
    <div class="fw-bold">Total TTC (TVA <?= e(TAUX_TAXE) ?> %) : <span id="total-ttc">0,00 €</span></div>
  </div>
  <div class="col-md-4">
    <button class="btn btn-primary btn-lg w-100" id="valider" type="button">Valider la vente</button>
  </div>
</div>
<input type="hidden" id="taux" value="<?= e(TAUX_TAXE) ?>">

<script src="js/vente.js" defer></script>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
