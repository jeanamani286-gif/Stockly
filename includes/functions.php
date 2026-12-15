<?php

if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }

// Fonctions utilitaires : SQL, affichage et journal
function q($sql, $args = []) {
    global $db;
    $s = $db->prepare($sql);
    $s->execute($args);
    return $s;
}
function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
function money($v) {
    return number_format((float)$v, 2, ',', ' ') . ' €';
}
function logevent($id, $msg) {
    q('INSERT INTO journal(utilisateur_id,evenement) VALUES (?,?)', [$id, $msg]);
}

// Champs de sécurité des formulaires
function token($act) {
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '"><input type="hidden" name="action" value="' . h($act) . '">';
}
