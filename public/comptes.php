<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/comptes.php';
require dirname(__DIR__) . '/src/comptes_gestion.php';

$utilisateur = exiger_permission('users.manage');
$pdo = db();

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = champ($_POST, 'action');
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    try {
        if ($action === 'creer') {
            creer_compte($pdo, champ($_POST, 'nom'), champ($_POST, 'email'), champ($_POST, 'role'), champ($_POST, 'mot_de_passe'));
            poser_message('Compte créé.');
        } elseif ($action === 'modifier' && $id !== false) {
            modifier_compte($pdo, $id, $_POST);
            poser_message('Compte modifié.');
        } elseif ($action === 'etat' && $id !== false) {
            $actif = champ($_POST, 'actif') === '1';
            changer_etat_compte($pdo, $id, $actif);
            poser_message($actif ? 'Compte réactivé.' : 'Compte désactivé : il ne peut plus se connecter.');
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        rediriger('comptes.php');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$comptes = lister_comptes($pdo);
$roles = ['administrateur' => 'Administrateur', 'responsable' => 'Responsable', 'vendeur' => 'Vendeur'];
$message = prendre_message();

$titre = 'Comptes';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<h1 class="h4 mb-3">Comptes</h1>

<?php if ($message !== ''): ?>
  <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
  <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="table-responsive mb-4">
  <table class="table align-middle bg-white">
    <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($comptes as $compte): $f = 'modif-' . (int) $compte['id']; ?>
        <tr>
          <td>
            <form id="<?= e($f) ?>" method="post" action="comptes.php">
              <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
              <input type="hidden" name="action" value="modifier">
              <input type="hidden" name="id" value="<?= e($compte['id']) ?>">
            </form>
            <input form="<?= e($f) ?>" class="form-control form-control-sm" name="nom" value="<?= e($compte['nom']) ?>" required>
          </td>
          <td><input form="<?= e($f) ?>" class="form-control form-control-sm" type="email" name="email" value="<?= e($compte['email']) ?>" required></td>
          <td>
            <select form="<?= e($f) ?>" class="form-select form-select-sm" name="role">
              <?php foreach ($roles as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $compte['role'] === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><?= $compte['actif'] ? '<span class="badge text-bg-success">Actif</span>' : '<span class="badge text-bg-secondary">Désactivé</span>' ?></td>
          <td class="text-nowrap">
            <button form="<?= e($f) ?>" class="btn btn-outline-primary btn-sm" type="submit">Enregistrer</button>
            <form method="post" action="comptes.php" class="d-inline">
              <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
              <input type="hidden" name="action" value="etat">
              <input type="hidden" name="id" value="<?= e($compte['id']) ?>">
              <input type="hidden" name="actif" value="<?= $compte['actif'] ? '0' : '1' ?>">
              <button class="btn btn-outline-secondary btn-sm" type="submit"><?= $compte['actif'] ? 'Désactiver' : 'Réactiver' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-body">
    <h2 class="h5">Nouveau compte</h2>
    <form method="post" action="comptes.php" class="row g-2">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="action" value="creer">
      <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom" required></div>
      <div class="col-md-3"><input class="form-control" type="email" name="email" placeholder="E-mail" required></div>
      <div class="col-md-2">
        <select class="form-select" name="role">
          <?php foreach ($roles as $code => $libelle): ?>
            <option value="<?= e($code) ?>"><?= e($libelle) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><input class="form-control" type="password" name="mot_de_passe" placeholder="Mot de passe (8 min.)" required></div>
      <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Créer</button></div>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
