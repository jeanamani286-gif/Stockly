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
<body>
<?php if (empty($sansBarre)): ?>
<header class="stk-barre">
  <div class="container">
    <a class="stk-marque" href="index.php">Stock<span>ly</span></a>
  </div>
</header>
<?php endif; ?>
<main class="container py-4">
