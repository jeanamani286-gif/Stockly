<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/fournisseurs.php';

exiger_permission('purchases.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = champ($_POST, 'action');
    try {
        if ($action === 'creer') {
            creer_fournisseur($pdo, $_POST);
            poser_message('Fournisseur créé.');
        } elseif ($action === 'modifier') {
            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
            if ($id === false) {
                throw new InvalidArgumentException('Fournisseur inconnu.');
            }
            modifier_fournisseur($pdo, $id, $_POST);
            poser_message('Fournisseur modifié.');
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        rediriger('fournisseurs.php');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$fournisseurs = lister_fournisseurs($pdo);
$message = prendre_message();

$titre = 'Fournisseurs';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<h1 class="h4 mb-3">Fournisseurs</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="table-responsive mb-4">
  <table class="table align-middle bg-white">
    <thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($fournisseurs as $fournisseur): $f = 'modif-' . (int) $fournisseur['id']; ?>
        <tr>
          <td>
            <form id="<?= e($f) ?>" method="post" action="fournisseurs.php">
              <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
              <input type="hidden" name="action" value="modifier">
              <input type="hidden" name="id" value="<?= e($fournisseur['id']) ?>">
            </form>
            <input form="<?= e($f) ?>" class="form-control form-control-sm" name="nom" value="<?= e($fournisseur['nom']) ?>" required>
          </td>
          <td><input form="<?= e($f) ?>" class="form-control form-control-sm" name="telephone" value="<?= e($fournisseur['telephone'] ?? '') ?>"></td>
          <td><input form="<?= e($f) ?>" class="form-control form-control-sm" type="email" name="email" value="<?= e($fournisseur['email'] ?? '') ?>"></td>
          <td class="text-end"><button form="<?= e($f) ?>" class="btn btn-outline-primary btn-sm" type="submit">Enregistrer</button></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($fournisseurs === []): ?>
        <tr><td colspan="4" class="text-muted text-center">Aucun fournisseur.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-body">
    <h2 class="h5">Nouveau fournisseur</h2>
    <form method="post" action="fournisseurs.php" class="row g-2">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="action" value="creer">
      <div class="col-md-4"><input class="form-control" name="nom" placeholder="Nom" required></div>
      <div class="col-md-3"><input class="form-control" name="telephone" placeholder="Téléphone"></div>
      <div class="col-md-3"><input class="form-control" type="email" name="email" placeholder="E-mail"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Créer</button></div>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
