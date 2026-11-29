<?php
require dirname(__DIR__) . '/src/web.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    page_erreur(405, 'Méthode non autorisée.');
}
verifier_csrf();
deconnecter();
session_destroy();
rediriger('login.php');
