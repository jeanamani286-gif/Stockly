<?php
// L'assistant est désormais dans le tableau de bord, sous les statistiques.
// Cette adresse reste valable : elle renvoie vers la bonne section, avec la question.
require dirname(__DIR__) . '/src/web.php';

exiger_permission('ai.use');

$question = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$cible = 'tableau_bord.php';
if ($question !== '') {
    $cible .= '?q=' . urlencode($question);
}
rediriger($cible . '#assistant');
