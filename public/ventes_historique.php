<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/ventes.php';

$utilisateur = exiger_permission('sales.view');
$pdo = db();

// Un vendeur ne voit que ses propres ventes (RM-07) ; le responsable voit toutes les ventes.
$vendeurId = $utilisateur['role'] === 'vendeur' ? (int) $utilisateur['id'] : null;
$jour = champ($_GET, 'jour');
$ventes = lister_ventes($pdo, $vendeurId, 100, $jour);

$modes = ['especes' => 'Espèces', 'carte' => 'Carte', 'mobile' => 'Mobile', 'autre' => 'Autre'];

$titre = 'Historique des ventes';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a> · <a href="ventes.php">Nouvelle vente</a></p>
<h1 class="h4 mb-3">Historique des ventes</h1>

<form class="row g-2 mb-3" method="get" action="ventes_historique.php">
  <div class="col-auto">
    <input class="form-control" type="date" name="jour" value="<?= e($jour) ?>" aria-label="Jour">
  </div>
  <div class="col-auto"><button class="btn btn-primary" type="submit">Filtrer</button></div>
  <?php if ($jour !== ''): ?>
    <div class="col-auto"><a class="btn btn-outline-secondary" href="ventes_historique.php">Toutes les dates</a></div>
  <?php endif; ?>
</form>

<div class="table-responsive">
  <table class="table table-sm align-middle bg-white">
    <thead>
      <tr><th>N°</th><th>Date</th><th>Vendeur</th><th>Paiement</th><th class="text-end">HT</th><th class="text-end">TTC</th><th>Détail</th></tr>
    </thead>
    <tbody>
      <?php foreach ($ventes as $vente): ?>
        <tr>
          <td><?= e($vente['id']) ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($vente['date_vente']))) ?></td>
          <td><?= e($vente['vendeur']) ?></td>
          <td><?= e($modes[$vente['mode']] ?? '—') ?></td>
          <td class="text-end"><?= e(number_format((float) $vente['total_ht'], 2, ',', ' ')) ?> €</td>
          <td class="text-end"><?= e(number_format((float) $vente['total_ttc'], 2, ',', ' ')) ?> €</td>
          <td>
            <details>
              <summary>Voir</summary>
              <ul class="small mb-0 mt-1">
                <?php foreach (lignes_vente($pdo, $vente['id']) as $ligne): ?>
                  <li><?= e($ligne['nom']) ?> · <?= e($ligne['libelle']) ?> : <?= e($ligne['quantite']) ?> × <?= e(number_format((float) $ligne['prix_unitaire'], 2, ',', ' ')) ?> €</li>
                <?php endforeach; ?>
              </ul>
            </details>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($ventes === []): ?>
        <tr><td colspan="7" class="text-muted text-center">Aucune vente.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
