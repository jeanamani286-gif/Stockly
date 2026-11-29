<?php
// Outils pour les tests : vérifications simples et base de test.
require_once dirname(__DIR__) . '/src/config.php';
require_once dirname(__DIR__) . '/src/db.php';

/** Lève une erreur si la condition est fausse. */
function verifier($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/** Lève une erreur si les deux valeurs ne sont pas identiques. */
function egal($attendu, $obtenu, $message = '')
{
    if ($attendu !== $obtenu) {
        throw new RuntimeException(trim($message . ' attendu ' . var_export($attendu, true)
            . ', obtenu ' . var_export($obtenu, true)));
    }
}

/** Vérifie que la fonction lève une exception de la classe demandée. */
function attendre_erreur($fonction, $classe = 'Throwable')
{
    try {
        $fonction();
    } catch (Throwable $e) {
        if ($e instanceof $classe) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("aucune exception $classe n'a été levée");
}

/** Exécute un fichier SQL instruction par instruction (sans les commentaires). */
function executer_sql($pdo, $fichier)
{
    if (!is_file($fichier)) {
        throw new RuntimeException('Fichier SQL introuvable : ' . basename($fichier));
    }
    $contenu = file_get_contents($fichier);
    $sansCommentaires = preg_replace('/--.*$/m', '', $contenu);
    foreach (explode(';', $sansCommentaires) as $instruction) {
        if (trim($instruction) !== '') {
            $pdo->exec($instruction);
        }
    }
}

/** Supprime toutes les tables de la base de test, puis recrée le schéma. */
function recreer_base($pdo)
{
    $base = $pdo->query('SELECT DATABASE()')->fetchColumn();
    if (!preg_match('/_test$/', $base)) {
        throw new RuntimeException("Refus de vider la base « $base » : son nom ne finit pas par _test");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec("DROP TABLE `$table`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    executer_sql($pdo, dirname(__DIR__) . '/sql/schema.sql');
}

/** Connexion à la base de test (bloc 'test' de config/config.php). Crée la base si besoin. */
function base_test()
{
    $config = charger_config();
    if (!isset($config['test'])) {
        throw new RuntimeException("Ajoute un bloc 'test' dans config/config.php");
    }
    $test = array_merge($config, $config['test']);
    if (!preg_match('/_test$/', $test['db_name'])) {
        throw new RuntimeException('Le nom de la base de test doit finir par _test');
    }
    $serveur = new PDO('mysql:host=' . $test['db_host'] . ';port=' . $test['db_port'],
        $test['db_user'], $test['db_pass']);
    $serveur->exec('CREATE DATABASE IF NOT EXISTS `' . $test['db_name'] . '` CHARACTER SET utf8mb4');
    return creer_pdo($test);
}
