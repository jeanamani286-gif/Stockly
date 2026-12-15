<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérification des permissions
if (!$u || !in_array($u['role'], ['admin', 'responsable'], true)) {
    throw new Exception('Accès refusé.');
}

$operation = $_POST['operation'] ?? '';
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);

$db->beginTransaction();

if ($operation !== 'create') {

    $f = q(
        'SELECT * FROM fournisseurs WHERE id=? FOR UPDATE',
        [$id]
    )->fetch();

    if (!$f) {
        throw new Exception('Fournisseur introuvable.');
    }
}

switch ($operation) {

    case 'create':
    case 'update':

        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $specialite = trim($_POST['specialite'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        $delai = $_POST['delai_livraison'] ?? '';

        if ($nom === '') {
            throw new Exception('Le nom est obligatoire.');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Adresse e-mail invalide.');
        }

        if ($delai !== '') {
            $delai = filter_var($delai, FILTER_VALIDATE_INT);

            if ($delai === false || $delai < 0) {
                throw new Exception('Délai de livraison invalide.');
            }
        } else {
            $delai = null;
        }

        $data = [
            $nom,
            $email,
            $contact,
            $telephone,
            $adresse,
            $specialite,
            $delai,
            $notes
        ];

        if ($operation === 'create') {

            q(
                'INSERT INTO fournisseurs
                (nom,email,contact,telephone,adresse,
                specialite,delai_livraison,notes)
                VALUES (?,?,?,?,?,?,?,?)',
                $data
            );

            logevent($u['id'], 'Création fournisseur : ' . $nom);

        } else {

            $data[] = $id;

            q(
                'UPDATE fournisseurs SET
                nom=?,email=?,contact=?,telephone=?,
                adresse=?,specialite=?,delai_livraison=?,
                notes=? WHERE id=?',
                $data
            );

            logevent($u['id'], 'Modification fournisseur : ' . $nom);
        }

        break;

    case 'toggle':

        q(
            'UPDATE fournisseurs SET actif=? WHERE id=?',
            [$f['actif'] ? 0 : 1, $id]
        );

        logevent(
            $u['id'],
            'Changement de statut fournisseur : ' . $f['nom']
        );

        break;

    case 'delete':

        if (!$admin || $u['role'] !== 'admin') {
            throw new Exception('Accès réservé à l’administrateur.');
        }

        $nb = q(
            'SELECT COUNT(*) FROM commandes WHERE fournisseur_id=?',
            [$id]
        )->fetchColumn();

        if ($nb > 0) {
            throw new Exception(
                'Ce fournisseur possède des commandes. Désactivez-le plutôt.'
            );
        }

        q('DELETE FROM fournisseurs_variantes WHERE fournisseur_id=?', [$id]);

        q('DELETE FROM fournisseurs WHERE id=?', [$id]);

        logevent($u['id'], 'Suppression fournisseur : ' . $f['nom']);

        break;

    case 'associate':

        $variante = filter_var(
            $_POST['variante_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $prix = str_replace(',', '.', trim($_POST['prix_achat'] ?? ''));

        if (
            !$variante ||
            !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $prix)
        ) {
            throw new Exception('Produit ou prix invalide.');
        }

        if (!$f['actif']) {
            throw new Exception('Ce fournisseur est désactivé.');
        }

        if (!q('SELECT id FROM variantes WHERE id=?', [$variante])->fetch()) {
            throw new Exception('Produit introuvable.');
        }

        q(
            'INSERT INTO fournisseurs_variantes
            (fournisseur_id,variante_id,prix_achat)
            VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE prix_achat=?',
            [$id, $variante, $prix, $prix]
        );

        logevent($u['id'], 'Association produit au fournisseur #' . $id);

        break;

    case 'detach':

        $variante = filter_var(
            $_POST['variante_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if (!$variante) {
            throw new Exception('Produit invalide.');
        }

        q(
            'DELETE FROM fournisseurs_variantes
            WHERE fournisseur_id=? AND variante_id=?',
            [$id, $variante]
        );

        logevent($u['id'], 'Retrait produit du fournisseur #' . $id);

        break;

    default:

        throw new Exception('Opération inconnue.');
}

$db->commit();

$url = $admin ? '/admin/index.php' : '/index.php';

header('Location: ' . $url . '?page=suppliers&success=1', true, 303);
exit;