<?php
require __DIR__ . '/outils.php';
require dirname(__DIR__) . '/src/journal.php';

$fichier = sys_get_temp_dir() . '/stockly_journal_test.log';
@unlink($fichier);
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

$bloque = $fichier . '/impossible/app.log';
putenv('STOCKLY_JOURNAL=' . $bloque);
journaliser('erreur', null, []);

echo "journal : OK\n";
