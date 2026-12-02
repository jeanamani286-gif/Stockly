<?php
// POST JSON : {"mode_paiement":"especes","taux_taxe":20,"lignes":[{"variante_id":1,"quantite":2}]}
define('REPONSE_JSON', true);
require __DIR__.'/../../src/web.php';
require __DIR__.'/../../src/ventes.php';

$uid = exiger_permission('sales.create')['id'];
$in = json_decode(file_get_contents('php://input'), true);
if (empty($in['lignes']) || !in_array($in['mode_paiement'] ?? '', ['especes','carte','mobile','autre'], true)) {
  repondre_json(422, ['erreur'=>'Données invalides']);
}

try {
  $vente = enregistrer_vente(db(), $uid, $in['mode_paiement'], $in['taux_taxe'] ?? 0, $in['lignes']);
  repondre_json(201, $vente);
} catch (DomainException $e) {
  repondre_json(409, ['erreur'=>$e->getMessage()]);
}
