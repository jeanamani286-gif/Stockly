<?php
require dirname(__DIR__) . '/src/web.php';
require dirname(__DIR__) . '/src/assistant.php';

exiger_permission('ai.use');
$pdo = db();

// Une question ne modifie rien : elle passe en paramètre GET.
$question = champ($_GET, 'q');
$reponse = $question !== '' || isset($_GET['q']) ? repondre($pdo, $question) : '';

$titre = 'Assistant';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<p><a href="index.php">&larr; Accueil</a></p>
<h1 class="h4 mb-3">Assistant</h1>

<form method="get" action="assistant.php" class="row g-2 mb-3">
  <div class="col">
    <input class="form-control" type="search" name="q" value="<?= e($question) ?>" placeholder="Votre question" maxlength="200" autofocus>
  </div>
  <div class="col-auto"><button class="btn btn-primary" type="submit">Demander</button></div>
</form>

<?php if ($reponse !== ''): ?>
  <div class="card mb-3"><div class="card-body">
    <div class="small text-muted">Réponse</div>
    <div><?= e($reponse) ?></div>
  </div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
  <h2 class="h6">Questions que je comprends</h2>
  <ul class="small mb-0">
    <li>Quel est le chiffre d'affaires du jour ?</li>
    <li>Quelles sont les ruptures ?</li>
    <li>Quels sont les surstocks ?</li>
    <li>Quel est le produit le plus vendu ce mois-ci ?</li>
    <li>Quelle est la dernière commande ?</li>
  </ul>
</div></div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
