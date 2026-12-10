<?php
/**
 * Lit la configuration (identifiants de la base).
 * Ordre : le chemin donné, sinon la variable STOCKLY_CONFIG, sinon config/config.php.
 */
function charger_config($chemin = null)
{
    if ($chemin === null) {
        $chemin = getenv('STOCKLY_CONFIG') ?: dirname(__DIR__) . '/config/config.php';
    }
    if (!is_file($chemin)) {
        throw new RuntimeException('Configuration introuvable');
    }
    $config = require $chemin;
    foreach (['db_host', 'db_port', 'db_name', 'db_user', 'db_pass'] as $cle) {
        if (!isset($config[$cle])) {
            throw new RuntimeException("Configuration incomplète : $cle manque");
        }
    }
    return $config;
}
