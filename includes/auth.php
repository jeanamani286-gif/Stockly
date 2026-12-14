<?php

if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }

$u = isset($_SESSION['uid'])?q('SELECT * FROM utilisateurs WHERE id=? AND actif=1', [$_SESSION['uid']])->fetch():false;
if ($u  && (($u['role'] === 'admin') !== $admin))$u = false;
// Navigation et permissions
$page = $_GET['page'] ?? 'dashboard';
$manager = $u && $u['role'] !== 'vendeur';
$allowed = ['dashboard', 'sale', 'history'];
if ($manager)$allowed = array_merge($allowed, ['stock', 'suppliers']);
if ($admin)$allowed = array_merge($allowed, ['users', 'journal']);
if ($u && !in_array($page, $allowed)) {
    http_response_code(403);
    exit('Accès refusé');
}
$where = $manager ? '1=1' : 'utilisateur_id=' . (int)($u['id'] ?? 0);
