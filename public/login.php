<?php
require dirname(__DIR__) . '/src/web.php';

if (utilisateur_courant(db()) !== null) {
    rediriger('index.php');
}

// Connexion directe : l'e-mail et le mot de passe suffisent, le rôle vient du compte.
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
$css = 'css/connexion.css';
$sansBarre = true;
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<div class="stk-accueil">
  <div class="text-center">
    <div class="stk-logo" aria-hidden="true">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="12" width="4" height="8" rx="1"/><rect x="10" y="8" width="4" height="12" rx="1"/><path d="M17 8l4-4M17 4h4v4"/>
      </svg>
    </div>
    <h1 class="stk-titre">Stock<span class="bleu">ly</span></h1>
    <p class="text-secondary mb-0">Votre espace professionnel</p>
  </div>

  <div class="text-center mt-4">
    <h2 class="h3 fw-bold mb-1">Bienvenue !</h2>
    <p class="text-secondary mb-0">Connectez-vous pour accéder à votre espace de travail.</p>
  </div>

  <div class="mt-4">
    <?php if ($erreur !== ''): ?>
      <div class="alert alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <label class="form-label" for="email">Adresse e-mail</label>
      <input class="form-control form-control-lg mb-3" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
      <label class="form-label" for="mot_de_passe">Mot de passe</label>
      <input class="form-control form-control-lg mb-4" type="password" id="mot_de_passe" name="mot_de_passe" required>
      <button class="btn btn-primary btn-lg w-100 stk-bouton" type="submit">Se connecter &rarr;</button>
    </form>
  </div>

  <div class="stk-securise">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    Accès sécurisé
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
