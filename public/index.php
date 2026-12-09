<?php
require dirname(__DIR__) . '/src/web.php';
require_once dirname(__DIR__) . '/src/vues/menu.php';

$utilisateur = exiger_connexion();
$pdo = db();

$titre = 'Accueil';
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<section class="stk-bienvenue">
  <div>
    <h1>Bienvenue <?= e($utilisateur['nom']) ?></h1>
    <p>Vous êtes connecté en tant que <strong><?= e($utilisateur['role']) ?></strong>. Que voulez-vous faire aujourd'hui ?</p>
  </div>
  <span class="stk-role-badge"><?= e($utilisateur['role']) ?></span>
</section>

<div class="stk-tuiles">
  <?php foreach (menu_stockly() as $nom => [$permission, $page, $description, $trace]): ?>
    <?php if (a_permission($pdo, $utilisateur, $permission)): ?>
      <a class="stk-tuile" href="<?= e($page) ?>">
        <span class="stk-tuile-icone"><?= icone($trace) ?></span>
        <span class="stk-tuile-nom"><?= e($nom) ?></span>
        <span class="stk-tuile-texte"><?= e($description) ?></span>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
