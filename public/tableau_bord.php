<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/stock.php';
require dirname(__DIR__) . '/src/tableau_bord.php';
require dirname(__DIR__) . '/src/assistant.php';

$utilisateur = exiger_permission('stats.view');
$pdo = db();

// Assistant, sous les statistiques : visible seulement avec la permission ai.use.
$peutAssistant = a_permission($pdo, $utilisateur, 'ai.use');
$questionAssistant = champ($_GET, 'q');
$reponseAssistant = $peutAssistant && isset($_GET['q']) ? repondre($pdo, $questionAssistant) : '';

$erreur = '';
$jour = champ($_GET, 'jour') !== '' ? champ($_GET, 'jour') : date('Y-m-d');
$mois = substr($jour, 0, 7) . '-01';
$finMois = date('Y-m-t', strtotime($mois));
try {
    $duJour = indicateurs_periode($pdo, $jour, $jour);
    $duMois = indicateurs_periode($pdo, $mois, $finMois);
    $plus = produits_vendus($pdo, $mois, $finMois, 'desc', 5);
    $moins = produits_vendus($pdo, $mois, $finMois, 'asc', 5);
} catch (InvalidArgumentException $e) {
    $erreur = $e->getMessage();
    $jour = date('Y-m-d');
    $mois = substr($jour, 0, 7) . '-01';
    $finMois = date('Y-m-t', strtotime($mois));
    $duJour = indicateurs_periode($pdo, $jour, $jour);
    $duMois = indicateurs_periode($pdo, $mois, $finMois);
    $plus = produits_vendus($pdo, $mois, $finMois, 'desc', 5);
    $moins = produits_vendus($pdo, $mois, $finMois, 'asc', 5);
}

$ruptures = array_filter(alertes_stock($pdo), function ($a) { return $a['niveau'] === 'rupture'; });
$surstocks = lister_surstocks($pdo);

$titre = 'Tableau de bord';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h1 class="h4 mb-0">Tableau de bord</h1>
  <form class="d-flex gap-2" method="get" action="tableau_bord.php">
    <input class="form-control form-control-sm" type="date" name="jour" value="<?= e($jour) ?>" aria-label="Jour">
    <button class="btn btn-outline-primary btn-sm" type="submit">Afficher</button>
  </form>
</div>

<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-muted">Le <?= e(date('d/m/Y', strtotime($jour))) ?></h2>
      <div class="fs-4 fw-bold"><?= e(number_format($duJour['chiffre_affaires'], 2, ',', ' ')) ?> € TTC</div>
      <div class="small text-muted"><?= e($duJour['nombre_ventes']) ?> vente(s) · panier moyen <?= e(number_format($duJour['panier_moyen'], 2, ',', ' ')) ?> €</div>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-muted">Le mois de <?= e(date('m/Y', strtotime($mois))) ?></h2>
      <div class="fs-4 fw-bold"><?= e(number_format($duMois['chiffre_affaires'], 2, ',', ' ')) ?> € TTC</div>
      <div class="small text-muted"><?= e($duMois['nombre_ventes']) ?> vente(s) · panier moyen <?= e(number_format($duMois['panier_moyen'], 2, ',', ' ')) ?> €</div>
    </div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Les plus vendus (mois)</h2>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($plus as $p): ?>
          <tr><td><?= e($p['nom']) ?></td><td class="text-end"><?= e($p['quantite']) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($plus === []): ?><tr><td class="text-muted">Aucune vente ce mois-ci.</td></tr><?php endif; ?>
      </tbody></table>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Les moins vendus (mois)</h2>
      <table class="table table-sm mb-0"><tbody>
        <?php foreach ($moins as $p): ?>
          <tr><td><?= e($p['nom']) ?></td><td class="text-end"><?= e($p['quantite']) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($moins === []): ?><tr><td class="text-muted">Aucune vente ce mois-ci.</td></tr><?php endif; ?>
      </tbody></table>
    </div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Ruptures</h2>
      <ul class="small mb-0">
        <?php foreach ($ruptures as $r): ?>
          <li><?= e($r['nom']) ?> · <?= e($r['libelle']) ?></li>
        <?php endforeach; ?>
        <?php if ($ruptures === []): ?><li class="text-muted">Aucune rupture.</li><?php endif; ?>
      </ul>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6">Surstocks</h2>
      <ul class="small mb-0">
        <?php foreach ($surstocks as $s): ?>
          <li><?= e($s['nom']) ?> · <?= e($s['libelle']) ?> : <?= e($s['quantite']) ?> en stock (maximum <?= e($s['seuil_max']) ?>)</li>
        <?php endforeach; ?>
        <?php if ($surstocks === []): ?><li class="text-muted">Aucun surstock.</li><?php endif; ?>
      </ul>
    </div></div>
  </div>
</div>
<?php if ($peutAssistant): ?>
<section id="assistant" class="mt-4">
  <h2 class="h5 mb-3">Assistant</h2>
  <form method="get" action="tableau_bord.php#assistant" class="row g-2 mb-3">
    <input type="hidden" name="jour" value="<?= e($jour) ?>">
    <div class="col">
      <input class="form-control" type="search" name="q" value="<?= e($questionAssistant) ?>" placeholder="Votre question" maxlength="200">
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Demander</button></div>
  </form>

  <?php if ($reponseAssistant !== ''): ?>
    <div class="card mb-3"><div class="card-body">
      <div class="small text-muted">Réponse</div>
      <div><?= e($reponseAssistant) ?></div>
    </div></div>
  <?php endif; ?>

  <div class="d-flex flex-wrap gap-2">
    <?php foreach (questions_possibles() as $exemple): ?>
      <a class="btn btn-outline-primary btn-sm" href="tableau_bord.php?q=<?= e(urlencode($exemple)) ?>#assistant"><?= e($exemple) ?></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
