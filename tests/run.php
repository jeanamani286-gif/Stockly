<?php
// Lance chaque tests/test_*.php dans son propre processus.
// Un test réussit si son script se termine sans erreur.
// Usage : php tests/run.php [filtre]    Exemple : php tests/run.php config
$filtre = $argv[1] ?? '';
$fichiers = glob(__DIR__ . "/test_*$filtre*.php");
$echecs = 0;
foreach ($fichiers as $fichier) {
    passthru('php ' . escapeshellarg($fichier), $code);
    if ($code === 0) {
        echo 'OK    ' . basename($fichier) . "\n";
    } else {
        echo 'ECHEC ' . basename($fichier) . "\n";
        $echecs++;
    }
}
echo "\n" . count($fichiers) . " fichier(s) de test, $echecs échec(s)\n";
exit($echecs === 0 && count($fichiers) > 0 ? 0 : 1);
