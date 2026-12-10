<?php
// Journal applicatif : une ligne JSON par événement.
function journaliser($type, $utilisateurId, $details = [])
{
    $fichier = getenv('STOCKLY_JOURNAL') ?: dirname(__DIR__) . '/logs/app.log';
    @mkdir(dirname($fichier), 0775, true);

    $ligne = json_encode([
        'date' => date('c'),
        'type' => $type,
        'utilisateur_id' => $utilisateurId,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'details' => $details,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    if (@file_put_contents($fichier, $ligne . "\n", FILE_APPEND | LOCK_EX) === false) {
        error_log("Journal Stockly inaccessible : $fichier");
    }
}

// Retourne l'adresse si elle a la forme d'un e-mail, sinon null.
// Sert à ne jamais écrire dans le journal un mot de passe saisi par erreur à la place de l'e-mail.
function email_valide($saisie)
{
    if (!is_string($saisie) || filter_var($saisie, FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }
    return $saisie;
}
