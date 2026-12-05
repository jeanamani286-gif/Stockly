<?php
// POST JSON : {"commande_id":3,"receptions":[{"ligne_id":7,"qte_recue":4}]}
// Seules les quantités réellement reçues augmentent le stock.
define('REPONSE_JSON', true);
require __DIR__.'/../../src/web.php';
require __DIR__.'/../../src/receptions.php';

$uid = exiger_permission('purchases.manage')['id'];
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !isset($in['commande_id'], $in['receptions']) || !is_array($in['receptions'])) {
  repondre_json(422, ['erreur'=>'Données invalides']);
}

try {
  $statut = enregistrer_reception(db(), $in['commande_id'], $in['receptions'], $uid);
  repondre_json(200, ['statut'=>$statut]);
} catch (InvalidArgumentException $e) {
  repondre_json(409, ['erreur'=>$e->getMessage()]);
}
