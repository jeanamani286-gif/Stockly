<?php
// Installation mobile (F-24) : manifest valide, icônes aux bonnes tailles, service worker prudent.
$racine = dirname(__DIR__) . '/public';

function controle($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Manifest : JSON valide, nom, page d'accueil, affichage plein écran, deux icônes.
$manifest = json_decode(file_get_contents($racine . '/manifest.webmanifest'), true);
controle(is_array($manifest), 'manifest : JSON invalide');
controle($manifest['name'] === 'Stockly', 'manifest : nom attendu « Stockly »');
controle($manifest['start_url'] === 'index.php', 'manifest : page de démarrage index.php');
controle($manifest['display'] === 'standalone', 'manifest : affichage standalone attendu');

$tailles = [];
foreach ($manifest['icons'] as $icone) {
    $fichier = $racine . '/' . $icone['src'];
    controle(is_file($fichier), 'icône absente : ' . $icone['src']);
    $infos = getimagesize($fichier);
    controle($infos !== false, 'icône illisible : ' . $icone['src']);
    controle($infos[0] . 'x' . $infos[1] === $icone['sizes'], 'taille déclarée différente de la taille réelle : ' . $icone['src']);
    $tailles[] = $icone['sizes'];
}
sort($tailles);
controle($tailles === ['192x192', '512x512'], 'il faut des icônes 192 et 512 : ' . implode(', ', $tailles));

// Service worker : il ne met en cache que la coquille statique, jamais les pages PHP ni les API.
$sw = file_get_contents($racine . '/sw.js');
controle(strpos($sw, "addEventListener('fetch'") !== false, 'service worker : pas de gestionnaire fetch');
controle(strpos($sw, "'.php'") === false && strpos($sw, '.php') === false, 'service worker : une page PHP est citée (risque de cache de session)');
controle(strpos($sw, 'api/') === false, 'service worker : les API ne doivent pas être mises en cache');
controle(strpos($sw, 'caches.open') !== false, 'service worker : aucun cache déclaré');

// Chaque page affiche le manifest et enregistre le service worker.
$entete = file_get_contents(dirname(__DIR__) . '/src/vues/entete.php');
controle(strpos($entete, 'manifest.webmanifest') !== false, 'entete : lien vers le manifest absent');
controle(strpos($entete, "serviceWorker.register('sw.js')") !== false, 'entete : enregistrement du service worker absent');
controle(strpos($entete, 'theme-color') !== false, 'entete : couleur du thème absente');
