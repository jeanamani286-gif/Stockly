<?php
require_once __DIR__ . '/menu.php';

// Le menu n'apparaît que pour un utilisateur connecté. Si la base est en panne
// (page d'erreur), on affiche la page sans menu.
$stk_moi = null;
$stk_liens = [];
if (empty($sansBarre) && !empty($_SESSION['uid'])) {
    try {
        $stk_pdo = db();
        $stk_moi = utilisateur_courant($stk_pdo);
        if ($stk_moi !== null) {
            foreach (menu_stockly() as $stk_nom => $stk_rubrique) {
                if (a_permission($stk_pdo, $stk_moi, $stk_rubrique[0])) {
                    $stk_liens[$stk_nom] = $stk_rubrique;
                }
            }
        }
    } catch (Throwable $stk_erreur) {
        $stk_moi = null;
    }
}
$stk_courante = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> · Stockly</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/stockly.css" rel="stylesheet">
  <link rel="manifest" href="manifest.webmanifest">
  <meta name="theme-color" content="#0a6cff">
  <link rel="apple-touch-icon" href="img/icone-192.png">
  <script>
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('sw.js');
    }
  </script>
  <?php if (isset($css)): ?>
  <link href="<?= e($css) ?>" rel="stylesheet">
  <?php endif; ?>
</head>
<body class="<?= $stk_moi !== null ? 'stk-connecte' : 'stk-invite' ?>">
<?php if ($stk_moi !== null): ?>
<div class="stk-app">
  <aside class="stk-menu">
    <a class="stk-marque" href="index.php">
      <img src="img/icone-192.png" alt="" width="34" height="34">
      <span>Stock<strong>ly</strong></span>
    </a>
    <nav>
      <a href="index.php" class="<?= $stk_courante === 'index.php' ? 'actif' : '' ?>">
        <?= icone('M3 11l9-8 9 8M5 10v10h14V10') ?><span>Accueil</span>
      </a>
      <?php foreach ($stk_liens as $stk_nom => [$stk_permission, $stk_lien, $stk_texte, $stk_trace]): ?>
        <a href="<?= e($stk_lien) ?>" class="<?= $stk_courante === $stk_lien ? 'actif' : '' ?>">
          <?= icone($stk_trace) ?><span><?= e($stk_nom) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="stk-profil">
      <div class="stk-avatar"><?= e(mb_strtoupper(mb_substr($stk_moi['nom'], 0, 1))) ?></div>
      <div class="stk-identite">
        <div><?= e($stk_moi['nom']) ?></div>
        <small><?= e($stk_moi['role']) ?></small>
      </div>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
        <button type="submit" title="Se déconnecter" aria-label="Se déconnecter">
          <?= icone('M10 4H5v16h5M15 8l4 4-4 4M19 12H9') ?>
        </button>
      </form>
    </div>
  </aside>
  <main class="stk-contenu">
<?php else: ?>
<main class="container py-4">
<?php endif; ?>
