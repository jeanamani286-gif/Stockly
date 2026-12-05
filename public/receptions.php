<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/commandes.php';
require dirname(__DIR__) . '/src/receptions.php';

$utilisateur = exiger_permission('purchases.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    try {
        $saisies = isset($_POST['qte']) && is_array($_POST['qte']) ? $_POST['qte'] : [];
        $receptions = [];
        foreach ($saisies as $ligneId => $quantite) {
            if (is_scalar($quantite) && (string) $quantite !== '') {
                $receptions[] = ['ligne_id' => $ligneId, 'qte_recue' => $quantite];
            }
        }
        $statut = enregistrer_reception($pdo, champ($_POST, 'commande'), $receptions, $utilisateur['id']);
        poser_message('Réception enregistrée : ' . libelle_statut($statut) . '.');
        rediriger('receptions.php');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

// Commandes encore attendues : en attente ou partiellement reçues.
$attendues = array_filter(lister_commandes($pdo), function ($commande) {
    return in_array($commande['statut'], ['commandee', 'partiellement_recue'], true);
});
$message = prendre_message();

$titre = 'Réceptions';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a> · <a href="commandes.php">Commandes</a></p>
<h1 class="h4 mb-3">Réceptions</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<?php if ($attendues === []): ?>
  <p class="text-muted">Aucune commande n'attend de réception.</p>
<?php endif; ?>

<?php foreach ($attendues as $commande): $detail = lire_commande($pdo, $commande['id']); ?>
  <div class="card mb-3">
    <div class="card-body">
      <h2 class="h5">Commande n° <?= e($commande['id']) ?> · <?= e($detail['fournisseur']) ?>
        <span class="badge text-bg-secondary"><?= e(libelle_statut($detail['statut'])) ?></span></h2>
      <form method="post" action="receptions.php">
        <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
        <input type="hidden" name="commande" value="<?= e($detail['id']) ?>">
        <table class="table table-sm align-middle">
          <thead><tr><th>Article</th><th class="text-end">Commandé</th><th class="text-end">Déjà reçu</th><th>Reçu maintenant</th></tr></thead>
          <tbody>
            <?php foreach ($detail['lignes'] as $ligne):
              $reste = (int) $ligne['qte_commandee'] - (int) $ligne['qte_recue'];
            ?>
              <tr>
                <td><?= e($ligne['nom']) ?> · <?= e($ligne['libelle']) ?></td>
                <td class="text-end"><?= e($ligne['qte_commandee']) ?></td>
                <td class="text-end"><?= e($ligne['qte_recue']) ?></td>
                <td>
                  <?php if ($reste > 0): ?>
                    <input class="form-control form-control-sm" style="max-width: 8rem" type="number" min="0" max="<?= e($reste) ?>" step="1"
                      name="qte[<?= e($ligne['id']) ?>]" placeholder="0 à <?= e($reste) ?>" aria-label="Quantité reçue">
                  <?php else: ?>
                    <span class="text-muted">Complet</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <button class="btn btn-primary btn-sm" type="submit">Enregistrer la réception</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
