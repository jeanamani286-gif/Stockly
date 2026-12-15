<?php

if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }

if (!$admin)throw new Exception('Accès refusé');
q("UPDATE utilisateurs SET actif=NOT actif WHERE id=? AND role<>'admin'", [$_POST['id']]);
$notice = 'Compte modifié.';
