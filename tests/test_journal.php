<?php
require __DIR__ . '/outils.php';
require dirname(__DIR__) . '/src/journal.php';

$fichier = tempnam(sys_get_temp_dir(), 'jrn');
putenv('STOCKLY_JOURNAL=' . $fichier);

journaliser('connexion_reussie', 1, ['email' => 'a@boutique.test']);
journaliser('deconnexion', 1, []);
$lignes = file($fichier, FILE_IGNORE_NEW_LINES);
egal(2, count($lignes), 'nombre de lignes :');

$entree = json_decode($lignes[0], true);
egal(['date', 'type', 'utilisateur_id', 'ip', 'details'], array_keys($entree), 'clés :');
egal('connexion_reussie', $entree['type'], 'type :');
egal(1, $entree['utilisateur_id'], 'utilisateur :');

journaliser('erreur', null, ['message' => "ligne 1\nligne 2"]);
egal(3, count(file($fichier, FILE_IGNORE_NEW_LINES)), 'un détail sur plusieurs lignes :');
unlink($fichier);

egal('a@boutique.test', email_valide('a@boutique.test'), 'adresse valide :');
egal(null, email_valide('motdepasse'), 'mot de passe refusé :');
egal(null, email_valide(['tableau']), 'tableau refusé :');

// Chemin impossible : on demande un journal « à l'intérieur » d'un fichier existant.
$obstacle = tempnam(sys_get_temp_dir(), 'obs');
$erreurs = tempnam(sys_get_temp_dir(), 'err');
ini_set('error_log', $erreurs);
putenv('STOCKLY_JOURNAL=' . $obstacle . '/app.log');
journaliser('erreur', null, []);
verifier(is_file($obstacle), "l'obstacle a été remplacé");
verifier(strpos(file_get_contents($erreurs), 'Journal Stockly inaccessible') !== false,
    "l'échec d'écriture n'a pas été signalé");
unlink($obstacle);
unlink($erreurs);

echo "journal : OK\n";
