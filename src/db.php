<?php
/**
 * Ouvre une connexion MySQL avec les identifiants donnés.
 * Erreurs en exception, résultats en tableaux nommés, vraies requêtes préparées.
 * Le mode strict empêche MySQL de modifier une valeur en silence.
 */
function creer_pdo($config)
{
    $dsn = 'mysql:host=' . $config['db_host'] . ';port=' . $config['db_port']
        . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $pdo;
}

/** Connexion de l'application, à partir de config/config.php. */
function db()
{
    return creer_pdo(charger_config());
}
