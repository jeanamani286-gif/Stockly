<?php
// Tests de la configuration et de la connexion.
require __DIR__ . '/outils.php';

// 1. Une configuration absente est refusée.
attendre_erreur(function () {
    charger_config(__DIR__ . '/absent.php');
}, 'RuntimeException');

// 2. Une configuration incomplète est refusée.
$temp = tempnam(sys_get_temp_dir(), 'cfg');
file_put_contents($temp, "<?php return ['db_host' => 'h', 'db_name' => 'n', 'db_user' => 'u', 'db_pass' => 'p'];");
attendre_erreur(function () use ($temp) {
    charger_config($temp);
}, 'RuntimeException');
unlink($temp);

// 3. La connexion de test est en mode strict.
$mode = base_test()->query('SELECT @@SESSION.sql_mode')->fetchColumn();
verifier(strpos($mode, 'STRICT_ALL_TABLES') !== false, "mode strict absent : $mode");

// 4. Le fichier de configuration réel n'est pas suivi par Git.
exec('git -C ' . escapeshellarg(dirname(__DIR__)) . ' check-ignore -q config/config.php', $sortie, $code);
egal(0, $code, 'config/config.php serait versionné :');

echo "config : OK\n";
