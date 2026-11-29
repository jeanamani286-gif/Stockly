<?php
require dirname(__DIR__) . '/src/web.php';

if (utilisateur_courant(db()) !== null) {
    rediriger('index.php');
}

$erreur = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (connecter(db(), $email, $_POST['mot_de_passe'] ?? '')) {
        unset($_SESSION['csrf']);
        rediriger('index.php');
    }
    $erreur = 'Identifiants incorrects.';
}

$titre = 'Connexion';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<div class="card mx-auto" style="max-width: 24rem">
  <div class="card-body">
    <h1 class="h4 mb-3">Connexion à Stockly</h1>
    <?php if ($erreur !== ''): ?>
      <div class="alert alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
      <label class="form-label" for="mot_de_passe">Mot de passe</label>
      <input class="form-control mb-3" type="password" id="mot_de_passe" name="mot_de_passe" required>
      <button class="btn btn-primary w-100" type="submit">Se connecter</button>
    </form>
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
