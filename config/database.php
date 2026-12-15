<?php

if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }

// Configuration du portail et connexion à MySQL
$admin = defined('ADMIN_PORTAL');
$base = $admin?'../':'';
$c = require dirname(__DIR__) . '/config.php';
try {
    $db = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['db'] . ';charset=utf8mb4', $c['user'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (Throwable $e) {
    exit('Importez stockly.sql dans phpMyAdmin puis vérifiez config.php.');
}
