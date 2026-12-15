<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Suppression de la session
session_unset();
session_destroy();

// Redirection vers le bon portail
if ($admin) {
    header('Location: /admin/index.php');
} else {
    header('Location: /index.php');
}

exit;