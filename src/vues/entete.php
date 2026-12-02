<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> · Stockly</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <?php if (isset($css)): ?>
  <link href="<?= e($css) ?>" rel="stylesheet">
  <?php endif; ?>
</head>
<body class="bg-light">
<main class="container py-4">
