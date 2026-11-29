<?php
// Modèle de configuration.
// Copier ce fichier en config/config.php (ignoré par Git), puis renseigner les identifiants.
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'boutique',
    'db_user' => 'boutique_user',
    'db_pass' => 'CHANGE_MOI',

    // Développement seulement (ne pas mettre sur le serveur) : base utilisée par tests/run.php.
    // Son nom doit finir par _test, car les tests suppriment et recréent ses tables.
    // 'test' => [
    //     'db_name' => 'boutique_test',
    //     'db_user' => 'root',
    //     'db_pass' => '',
    // ],
];
