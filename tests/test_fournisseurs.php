<?php
// Fournisseurs : création, modification, liste (F-14).
require_once __DIR__ . '/outils.php';
require_once dirname(__DIR__) . '/src/fournisseurs.php';

$pdo = base_test();
recreer_base($pdo);

function refuse($fonction, $message)
{
    try {
        $fonction();
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
    throw new RuntimeException("$message : aucun refus");
}

$id = creer_fournisseur($pdo, ['nom' => 'Grossiste Démo', 'telephone' => '01 00 00 00 00', 'email' => 'contact@grossiste.test']);
egal(1, $id, 'premier identifiant :');
egal('Grossiste Démo', lire_fournisseur($pdo, $id)['nom'], 'nom enregistré :');

// Champs facultatifs : téléphone et e-mail peuvent être vides (enregistrés à null).
$autre = creer_fournisseur($pdo, ['nom' => 'Atelier Local', 'telephone' => '', 'email' => '']);
egal(null, lire_fournisseur($pdo, $autre)['email'], 'e-mail vide enregistré à null :');
egal(null, lire_fournisseur($pdo, $autre)['telephone'], 'téléphone vide enregistré à null :');

// Doublon de nom refusé, casse ignorée.
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => 'grossiste démo']); }, 'nom en double');

// Saisies invalides.
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => '   ']); }, 'nom vide');
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => str_repeat('x', 121)]); }, 'nom trop long');
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => 'Nouveau', 'email' => 'pas-une-adresse']); }, 'e-mail invalide');
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => 'Nouveau', 'telephone' => str_repeat('1', 31)]); }, 'téléphone trop long');
refuse(function () use ($pdo) { creer_fournisseur($pdo, ['nom' => 'Nouveau', 'email' => ['a@b.test']]); }, 'e-mail en tableau');
egal(2, (int) $pdo->query('SELECT COUNT(*) FROM fournisseurs')->fetchColumn(), 'fournisseurs après les refus :');

// Modification : le même nom reste permis pour le fournisseur lui-même.
modifier_fournisseur($pdo, $id, ['nom' => 'Grossiste Démo', 'telephone' => '02 00 00 00 00', 'email' => 'nouveau@grossiste.test']);
egal('02 00 00 00 00', lire_fournisseur($pdo, $id)['telephone'], 'téléphone modifié :');
refuse(function () use ($pdo, $id) { modifier_fournisseur($pdo, $id, ['nom' => 'Atelier Local']); }, 'nom d\'un autre fournisseur');
refuse(function () use ($pdo) { modifier_fournisseur($pdo, 999, ['nom' => 'Inconnu']); }, 'fournisseur inconnu');

// Liste : par nom.
egal(['Atelier Local', 'Grossiste Démo'], array_column(lister_fournisseurs($pdo), 'nom'), 'liste par nom :');
