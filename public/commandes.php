<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/fournisseurs.php';
require dirname(__DIR__) . '/src/commandes.php';

exiger_permission('purchases.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = champ($_POST, 'action');
    try {
        if ($action === 'creer') {
            // Trois lignes au plus ; une ligne sans quantité est ignorée.
            $lignes = [];
            foreach ([1, 2, 3] as $i) {
                if (champ($_POST, "quantite$i") === '') {
                    continue;
                }
                $lignes[] = ['variante_id' => champ($_POST, "variante$i"), 'quantite' => champ($_POST, "quantite$i")];
            }
            creer_commande($pdo, champ($_POST, 'fournisseur'), $lignes);
            poser_message('Commande créée. Le stock sera augmenté à la réception.');
        } elseif ($action === 'annuler') {
            annuler_commande($pdo, champ($_POST, 'commande'));
            poser_message('Commande annulée.');
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        rediriger('commandes.php');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$fournisseurs = lister_fournisseurs($pdo);
$commandes = lister_commandes($pdo);
$variantes = $pdo->query("SELECT v.id, v.libelle, p.nom, p.prix_achat
    FROM variantes v JOIN produits p ON p.id = v.produit_id
    WHERE v.actif = 1 AND p.actif = 1 ORDER BY p.nom, v.libelle")->fetchAll();
$message = prendre_message();

$titre = 'Commandes fournisseur';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a> · <a href="fournisseurs.php">Fournisseurs</a></p>
<h1 class="h4 mb-3">Commandes fournisseur</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="table-responsive mb-4">
  <table class="table align-middle bg-white">
    <thead><tr><th>N°</th><th>Date</th><th>Fournisseur</th><th class="text-end">Lignes</th><th>Statut</th><th>Détail</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($commandes as $commande): $detail = lire_commande($pdo, $commande['id']); ?>
        <tr>
          <td><?= e($commande['id']) ?></td>
          <td><?= e($commande['date_commande']) ?></td>
          <td><?= e($commande['fournisseur']) ?></td>
          <td class="text-end"><?= e($commande['lignes']) ?></td>
          <td><?= e(libelle_statut($commande['statut'])) ?></td>
          <td>
            <details>
              <summary>Voir</summary>
              <ul class="small mb-0 mt-1">
                <?php foreach ($detail['lignes'] as $ligne): ?>
                  <li><?= e($ligne['nom']) ?> · <?= e($ligne['libelle']) ?> : <?= e($ligne['qte_recue']) ?> reçu(s) sur <?= e($ligne['qte_commandee']) ?></li>
                <?php endforeach; ?>
              </ul>
            </details>
          </td>
          <td class="text-end">
            <?php if ($commande['statut'] === 'commandee'): ?>
              <form method="post" action="commandes.php">
                <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
                <input type="hidden" name="action" value="annuler">
                <input type="hidden" name="commande" value="<?= e($commande['id']) ?>">
                <button class="btn btn-outline-danger btn-sm" type="submit">Annuler</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($commandes === []): ?>
        <tr><td colspan="7" class="text-muted text-center">Aucune commande.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($fournisseurs !== []): ?>
<div class="card">
  <div class="card-body">
    <h2 class="h5">Nouvelle commande</h2>
    <form method="post" action="commandes.php">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="action" value="creer">
      <div class="mb-3">
        <label class="form-label" for="fournisseur">Fournisseur</label>
        <select class="form-select" id="fournisseur" name="fournisseur">
          <?php foreach ($fournisseurs as $fournisseur): ?>
            <option value="<?= e($fournisseur['id']) ?>"><?= e($fournisseur['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php foreach ([1, 2, 3] as $i): ?>
        <div class="row g-2 mb-2">
          <div class="col-md-8">
            <select class="form-select" name="variante<?= $i ?>" aria-label="Article <?= $i ?>">
              <option value="">— article <?= $i ?> —</option>
              <?php foreach ($variantes as $variante): ?>
                <option value="<?= e($variante['id']) ?>"><?= e($variante['nom']) ?> · <?= e($variante['libelle']) ?> (prix d'achat <?= e(number_format((float) $variante['prix_achat'], 2, ',', ' ')) ?> €)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <input class="form-control" type="number" min="1" step="1" name="quantite<?= $i ?>" placeholder="Quantité" aria-label="Quantité <?= $i ?>">
          </div>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-primary mt-2" type="submit">Commander</button>
    </form>
  </div>
</div>
<?php else: ?>
  <div class="alert alert-secondary">Ajoutez d'abord un fournisseur pour passer une commande.</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
