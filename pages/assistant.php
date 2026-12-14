<?php
if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }
?>
<section class="panel">
    <h2>Assistant Stockly
    </h2>
    <p>Assistant à requêtes prédéfinies, sans modèle génératif.
    </p>
    <form method="get"><input type="hidden" name="page" value="dashboard"><input name="question" placeholder="Quel est mon chiffre d’affaires ?" value="<?= h($_GET['question'] ?? '') ?>">
        <button class="primary">Poser la question
        </button>
    </form>
    <?php
    if (isset($_GET['question'])):$ask = mb_strtolower($_GET['question']);
    $answer = 'Je ne dispose pas de réponse pour cette question.';
    if (str_contains($ask, 'stock') && $manager) {
        $answer = 'Variantes en stock faible ou rupture : ' . q('SELECT COUNT(*) FROM variantes WHERE stock<=seuil_min')->fetchColumn();
    } elseif (str_contains($ask, 'panier'))$answer = 'Panier moyen : ' . money($stats['panier']);
    elseif (str_contains($ask, 'chiffre') || str_contains($ask, ' ca'))$answer = 'Chiffre d’affaires ' . (str_contains($ask, 'mois')?'du mois : ' . money($month):(str_contains($ask, 'jour')?'du jour : ' . money($day):'historique : ' . money($stats['ca'])));
    elseif (str_contains($ask, 'vente'))$answer = 'Nombre de ventes accessibles : ' . $stats['n'];
     ?>
    <p class="notice"><?= h($answer) ?>
    </p>
    <?php
    endif ?>
</section>
