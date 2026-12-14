<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u || !in_array($u['role'], ['admin', 'responsable'], true)) {
    http_response_code(403);
    exit('Accès refusé.');
}

$base = $admin ? '/admin/index.php' : '/index.php';
$url = $base . '?page=suppliers';

$tab = $_GET['tab'] ?? 'fournisseurs';

$fournisseurs = q(
    'SELECT * FROM fournisseurs ORDER BY nom'
)->fetchAll();

$produits = q(
    'SELECT v.*, p.nom
    FROM variantes v
    JOIN produits p ON p.id=v.produit_id
    WHERE p.actif=1
    ORDER BY p.nom'
)->fetchAll();

$actifs = q(
    'SELECT COUNT(*) FROM fournisseurs WHERE actif=1'
)->fetchColumn();

$enCours = q(
    "SELECT COUNT(*) FROM commandes WHERE statut='commandee'"
)->fetchColumn();

$partielles = q(
    "SELECT COUNT(*) FROM commandes WHERE statut='partielle'"
)->fetchColumn();

$recues = q(
    "SELECT COUNT(*) FROM commandes WHERE statut='recue'"
)->fetchColumn();

$statuts = [
    'commandee' => 'En attente de livraison',
    'partielle' => 'Livraison partielle',
    'recue' => 'Livraison complète',
    'annulee' => 'Annulée'
];

$champs = [
    'nom' => ['Nom du fournisseur', 100],
    'email' => ['Adresse e-mail', 150],
    'contact' => ['Personne à contacter', 100],
    'telephone' => ['Téléphone', 30],
    'adresse' => ['Adresse', 255],
    'specialite' => ['Spécialité', 150]
];

?>

<h1>Fournisseurs et approvisionnements</h1>

<p class="supplier-subtitle">
    Gérez vos fournisseurs, vos commandes
    et vos réceptions de marchandises.
</p>

<?php if (isset($_GET['success'])): ?>
    <div class="notice">
        Opération enregistrée avec succès.
    </div>
<?php endif; ?>

<!-- Indicateurs -->

<div class="supplier-stats">

    <article class="supplier-stat">
        <span>Fournisseurs actifs</span>
        <strong><?= h($actifs) ?></strong>
    </article>

    <article class="supplier-stat orange">
        <span>Commandes en attente</span>
        <strong><?= h($enCours) ?></strong>
    </article>

    <article class="supplier-stat blue">
        <span>Livraisons partielles</span>
        <strong><?= h($partielles) ?></strong>
    </article>

    <article class="supplier-stat green">
        <span>Commandes reçues</span>
        <strong><?= h($recues) ?></strong>
    </article>

</div>

<!-- Navigation -->

<div class="supplier-tabs">

    <a href="<?= h($url) ?>"
       class="<?= $tab === 'fournisseurs' ? 'active' : '' ?>">
        Fournisseurs
    </a>

    <a href="<?= h($url . '&tab=commandes') ?>"
       class="<?= $tab === 'commandes' ? 'active' : '' ?>">
        Commandes
    </a>

    <a href="<?= h($url . '&tab=reapprovisionnement') ?>"
       class="<?= $tab === 'reapprovisionnement' ? 'active' : '' ?>">
        Réapprovisionnement
    </a>

</div>

<?php if ($tab === 'fournisseurs'): ?>

<!-- Création d'un fournisseur -->

<section class="panel">

    <details class="supplier-details">

        <summary>+ Ajouter un fournisseur</summary>

        <form method="post" class="supplier-form">

            <?php token('supplier'); ?>

            <input type="hidden" name="operation" value="create">

            <div class="supplier-form-grid">

                <?php foreach ($champs as $cle => [$label, $max]): ?>

                    <label>
                        <?= h($label) ?>

                        <input
                            type="<?= $cle === 'email' ? 'email' : 'text' ?>"
                            name="<?= h($cle) ?>"
                            maxlength="<?= $max ?>"
                            <?= $cle === 'nom' ? 'required' : '' ?>
                        >
                    </label>

                <?php endforeach; ?>

                <label>
                    Délai de livraison (jours)

                    <input type="number"
                           name="delai_livraison"
                           min="0">
                </label>

            </div>

            <label>
                Notes complémentaires

                <textarea name="notes" rows="3"></textarea>
            </label>

            <button class="primary">
                Enregistrer le fournisseur
            </button>

        </form>

    </details>

</section>

<!-- Liste des fournisseurs -->

<section class="panel">

    <h2>Liste des fournisseurs</h2>

    <input type="search"
           id="supplier-search"
           class="supplier-search"
           placeholder="Rechercher un fournisseur...">

    <div class="supplier-list">

        <?php foreach ($fournisseurs as $f): ?>

            <?php

            $catalogue = q(
                'SELECT fv.*, v.reference, v.stock,
                p.nom, p.actif AS produit_actif
                FROM fournisseurs_variantes fv
                JOIN variantes v ON v.id=fv.variante_id
                JOIN produits p ON p.id=v.produit_id
                WHERE fv.fournisseur_id=?
                ORDER BY p.nom',
                [$f['id']]
            )->fetchAll();

            ?>

            <article class="supplier-card"
                     data-search="<?= h($f['nom'] . ' ' . $f['email'] . ' ' . $f['specialite']) ?>">

                <div class="supplier-card-header">

                    <div>

                        <h3><?= h($f['nom']) ?></h3>

                        <p>
                            <?= h($f['specialite'] ?: 'Spécialité non renseignée') ?>
                        </p>

                    </div>

                    <span class="supplier-badge <?= $f['actif'] ? 'green' : 'gray' ?>">
                        <?= $f['actif'] ? 'Actif' : 'Inactif' ?>
                    </span>

                </div>

                <div class="supplier-info">

                    <div>
                        <small>Contact</small>
                        <strong><?= h($f['contact'] ?: 'Non renseigné') ?></strong>
                    </div>

                    <div>
                        <small>E-mail</small>
                        <strong><?= h($f['email'] ?: 'Non renseigné') ?></strong>
                    </div>

                    <div>
                        <small>Téléphone</small>
                        <strong><?= h($f['telephone'] ?: 'Non renseigné') ?></strong>
                    </div>

                    <div>
                        <small>Délai de livraison</small>

                        <strong>
                            <?= $f['delai_livraison'] !== null
                                ? h($f['delai_livraison']) . ' jour(s)'
                                : 'Non renseigné' ?>
                        </strong>
                    </div>

                    <div>
                        <small>Adresse</small>
                        <strong><?= h($f['adresse'] ?: 'Non renseignée') ?></strong>
                    </div>

                    <div>
                        <small>Produits associés</small>
                        <strong><?= count($catalogue) ?></strong>
                    </div>

                </div>

                <?php if ($f['notes']): ?>

                    <p class="supplier-notes">
                        <?= nl2br(h($f['notes'])) ?>
                    </p>

                <?php endif; ?>

                <!-- Modifier -->

                <details class="supplier-details">

                    <summary>Modifier les informations</summary>

                    <form method="post" class="supplier-form">

                        <?php token('supplier'); ?>

                        <input type="hidden" name="operation" value="update">

                        <input type="hidden" name="id"
                               value="<?= (int)$f['id'] ?>">

                        <div class="supplier-form-grid">

                            <?php foreach ($champs as $cle => [$label, $max]): ?>

                                <label>

                                    <?= h($label) ?>

                                    <input
                                        type="<?= $cle === 'email' ? 'email' : 'text' ?>"
                                        name="<?= h($cle) ?>"
                                        maxlength="<?= $max ?>"
                                        value="<?= h($f[$cle] ?? '') ?>"
                                        <?= $cle === 'nom' ? 'required' : '' ?>
                                    >

                                </label>

                            <?php endforeach; ?>

                            <label>
                                Délai de livraison (jours)

                                <input type="number"
                                       name="delai_livraison"
                                       min="0"
                                       value="<?= h($f['delai_livraison'] ?? '') ?>">
                            </label>

                        </div>

                        <label>
                            Notes

                            <textarea name="notes" rows="3"><?= h($f['notes'] ?? '') ?></textarea>
                        </label>

                        <button class="primary">
                            Enregistrer les modifications
                        </button>

                    </form>

                </details>

                <!-- Catalogue fournisseur -->

                <details class="supplier-details">

                    <summary>
                        Produits et tarifs (<?= count($catalogue) ?>)
                    </summary>

                    <?php if ($catalogue): ?>

                        <div class="supplier-table-wrap">

                            <table>

                                <tr>
                                    <th>Produit</th>
                                    <th>Référence</th>
                                    <th>Prix d'achat</th>
                                    <th>Action</th>
                                </tr>

                                <?php foreach ($catalogue as $p): ?>

                                    <tr>

                                        <td><?= h($p['nom']) ?></td>

                                        <td><?= h($p['reference']) ?></td>

                                        <td>
                                            <?= $p['prix_achat'] !== null
                                                ? money($p['prix_achat'])
                                                : 'Non renseigné' ?>
                                        </td>

                                        <td>

                                            <form method="post"
                                                  onsubmit="return confirm('Retirer ce produit du catalogue fournisseur ?')">

                                                <?php token('supplier'); ?>

                                                <input type="hidden"
                                                       name="operation"
                                                       value="detach">

                                                <input type="hidden"
                                                       name="id"
                                                       value="<?= (int)$f['id'] ?>">

                                                <input type="hidden"
                                                       name="variante_id"
                                                       value="<?= (int)$p['variante_id'] ?>">

                                                <button class="btn-danger">
                                                    Retirer
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </table>

                        </div>

                    <?php else: ?>

                        <p>Aucun produit associé à ce fournisseur.</p>

                    <?php endif; ?>

                    <?php if ($f['actif']): ?>

                        <form method="post" class="supplier-inline-form">

                            <?php token('supplier'); ?>

                            <input type="hidden"
                                   name="operation"
                                   value="associate">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$f['id'] ?>">

                            <label>

                                Produit

                                <select name="variante_id" required>

                                    <option value="">
                                        Sélectionner un produit
                                    </option>

                                    <?php foreach ($produits as $p): ?>

                                        <option value="<?= (int)$p['id'] ?>">

                                            <?= h($p['nom'] . ' — ' . $p['reference']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </label>

                            <label>

                                Prix d'achat (€)

                                <input type="number"
                                       name="prix_achat"
                                       min="0"
                                       max="99999999.99"
                                       step="0.01"
                                       required>

                            </label>

                            <button class="primary">
                                Associer / Actualiser le tarif
                            </button>

                        </form>

                    <?php endif; ?>

                </details>

                <!-- Nouvelle commande -->

                <?php if ($f['actif'] && $catalogue): ?>

                    <details class="supplier-details">

                        <summary>Passer une commande</summary>

                        <form method="post">

                            <?php token('order'); ?>

                            <input type="hidden"
                                   name="operation"
                                   value="create">

                            <input type="hidden"
                                   name="fournisseur_id"
                                   value="<?= (int)$f['id'] ?>">

                            <div class="supplier-table-wrap">

                                <table>

                                    <tr>
                                        <th>Produit</th>
                                        <th>Stock actuel</th>
                                        <th>Prix d'achat</th>
                                        <th>Quantité à commander</th>
                                    </tr>

                                    <?php foreach ($catalogue as $p): ?>

                                        <?php if (!$p['produit_actif'] || $p['prix_achat'] === null) continue; ?>

                                        <tr>

                                            <td><?= h($p['nom']) ?></td>

                                            <td><?= h($p['stock']) ?></td>

                                            <td><?= money($p['prix_achat']) ?></td>

                                            <td>

                                                <input type="number"
                                                       name="qty[<?= (int)$p['variante_id'] ?>]"
                                                       min="0"
                                                       max="2147483647"
                                                       value="0"
                                                       required>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </table>

                            </div>

                            <button class="primary">
                                Enregistrer la commande
                            </button>

                        </form>

                    </details>

                <?php endif; ?>

                <!-- Actions fournisseur -->

                <div class="supplier-actions">

                    <form method="post"
                          onsubmit="return confirm('Confirmer le changement de statut ?')">

                        <?php token('supplier'); ?>

                        <input type="hidden" name="operation" value="toggle">

                        <input type="hidden" name="id"
                               value="<?= (int)$f['id'] ?>">

                        <button class="supplier-secondary">

                            <?= $f['actif'] ? 'Désactiver' : 'Réactiver' ?>

                        </button>

                    </form>

                    <?php if ($admin): ?>

                        <form method="post"
                              onsubmit="return confirm('Supprimer définitivement ce fournisseur ?')">

                            <?php token('supplier'); ?>

                            <input type="hidden" name="operation" value="delete">

                            <input type="hidden" name="id"
                                   value="<?= (int)$f['id'] ?>">

                            <button class="btn-danger">
                                Supprimer
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

        <?php if (!$fournisseurs): ?>

            <p>Aucun fournisseur enregistré.</p>

        <?php endif; ?>

    </div>

</section>

<?php elseif ($tab === 'commandes'): ?>

<!-- Historique des commandes -->

<section class="panel">

    <h2>Historique des commandes fournisseurs</h2>

    <?php

    $commandes = q(
        'SELECT c.*, f.nom AS fournisseur
        FROM commandes c
        JOIN fournisseurs f ON f.id=c.fournisseur_id
        ORDER BY c.date_commande DESC, c.id DESC'
    )->fetchAll();

    ?>

    <?php if (!$commandes): ?>

        <div class="supplier-empty">

            <h3>Aucune commande enregistrée</h3>

            <p>
                Sélectionnez un fournisseur et associez-lui
                des produits pour créer une commande.
            </p>

            <a href="<?= h($url) ?>">
                Voir les fournisseurs
            </a>

        </div>

    <?php endif; ?>

    <?php foreach ($commandes as $c): ?>

        <?php

        $lignes = q(
            'SELECT lc.*, p.nom, v.reference
            FROM lignes_commande lc
            JOIN variantes v ON v.id=lc.variante_id
            JOIN produits p ON p.id=v.produit_id
            WHERE lc.commande_id=?',
            [$c['id']]
        )->fetchAll();

        $total = 0;
        $totalConnu = true;

        foreach ($lignes as $l) {

            if ($l['prix_achat'] === null) {
                $totalConnu = false;
            } else {
                $total += $l['quantite'] * $l['prix_achat'];
            }
        }

        $receptionPossible = in_array(
            $c['statut'],
            ['commandee', 'partielle'],
            true
        );

        ?>

        <article class="supplier-card">

            <div class="supplier-card-header">

                <div>

                    <h3>
                        Commande CMD-<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?>
                    </h3>

                    <p><?= h($c['fournisseur']) ?></p>

                    <small>
                        <?= $c['date_commande']
                            ? date('d/m/Y à H:i', strtotime($c['date_commande']))
                            : 'Date non renseignée' ?>
                    </small>

                </div>

                <span class="supplier-badge <?= h($c['statut']) ?>">

                    <?= h($statuts[$c['statut']] ?? 'Inconnu') ?>

                </span>

            </div>

            <form method="post">

                <?php token('order'); ?>

                <input type="hidden" name="operation" value="receive">

                <input type="hidden"
                       name="commande_id"
                       value="<?= (int)$c['id'] ?>">

                <div class="supplier-table-wrap">

                    <table>

                        <tr>

                            <th>Produit</th>
                            <th>Commandé</th>
                            <th>Déjà reçu</th>
                            <th>Restant</th>
                            <th>Prix unitaire</th>

                            <?php if ($receptionPossible): ?>

                                <th>Reçu aujourd'hui</th>

                            <?php endif; ?>

                        </tr>

                        <?php foreach ($lignes as $l): ?>

                            <?php

                            $restant = max(
                                0,
                                $l['quantite'] - (int)$l['recue']
                            );

                            ?>

                            <tr>

                                <td><?= h($l['nom']) ?></td>

                                <td><?= h($l['quantite']) ?></td>

                                <td><?= h($l['recue'] ?? 0) ?></td>

                                <td><?= h($restant) ?></td>

                                <td>
                                    <?= $l['prix_achat'] !== null
                                        ? money($l['prix_achat'])
                                        : 'Non renseigné' ?>
                                </td>

                                <?php if ($receptionPossible): ?>

                                    <td>

                                        <input type="number"
                                               name="received[<?= (int)$l['id'] ?>]"
                                               min="0"
                                               max="<?= $restant ?>"
                                               value="0"
                                               required>

                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    </table>

                </div>

                <div class="supplier-order-total">

                    Montant de la commande :

                    <strong>
                        <?= $totalConnu ? money($total) : 'Incomplet' ?>
                    </strong>

                </div>

                <?php if ($receptionPossible): ?>

                    <button class="primary"
                            onclick="return confirm('Confirmer les quantités reçues ? Le stock sera mis à jour.')">

                        Enregistrer la réception

                    </button>

                <?php endif; ?>

            </form>

            <?php if ($c['statut'] === 'commandee'): ?>

                <form method="post"
                      class="supplier-cancel"
                      onsubmit="return confirm('Annuler cette commande ?')">

                    <?php token('order'); ?>

                    <input type="hidden" name="operation" value="cancel">

                    <input type="hidden"
                           name="commande_id"
                           value="<?= (int)$c['id'] ?>">

                    <button class="btn-danger">
                        Annuler la commande
                    </button>

                </form>

            <?php endif; ?>

        </article>

    <?php endforeach; ?>

</section>

<?php elseif ($tab === 'reapprovisionnement'): ?>

<!-- Réapprovisionnement -->

<section class="panel">

    <h2>Produits à réapprovisionner</h2>

    <p class="supplier-subtitle">

        Retrouvez les produits en rupture ou dont
        le stock a atteint le seuil minimum.

    </p>

    <?php

    $alertes = q(
        'SELECT v.*, p.nom
        FROM variantes v
        JOIN produits p ON p.id=v.produit_id
        WHERE p.actif=1
        AND (v.stock=0 OR v.stock<=v.seuil_min)
        ORDER BY v.stock ASC'
    )->fetchAll();

    ?>

    <?php if (!$alertes): ?>

        <div class="supplier-empty">
            Aucun produit ne nécessite de réapprovisionnement.
        </div>

    <?php else: ?>

        <div class="supplier-table-wrap">

            <table>

                <tr>

                    <th>Produit</th>
                    <th>Stock actuel</th>
                    <th>Seuil minimum</th>
                    <th>Quantité conseillée</th>
                    <th>État</th>
                    <th>Fournisseurs disponibles</th>

                </tr>

                <?php foreach ($alertes as $v): ?>

                    <?php

                    $associes = q(
                        'SELECT f.nom, fv.prix_achat
                        FROM fournisseurs_variantes fv
                        JOIN fournisseurs f
                        ON f.id=fv.fournisseur_id
                        WHERE fv.variante_id=?
                        AND f.actif=1
                        AND fv.prix_achat IS NOT NULL
                        ORDER BY fv.prix_achat',
                        [$v['id']]
                    )->fetchAll();

                    $attendu = q(
                        "SELECT COALESCE(
                            SUM(GREATEST(lc.quantite-COALESCE(lc.recue,0),0)),0
                        )
                        FROM lignes_commande lc
                        JOIN commandes c ON c.id=lc.commande_id
                        WHERE lc.variante_id=?
                        AND c.statut IN ('commandee','partielle')",
                        [$v['id']]
                    )->fetchColumn();

                    $conseille = max(
                        0,
                        (int)$v['seuil_max'] - $v['stock'] - $attendu
                    );

                    ?>

                    <tr>

                        <td>

                            <strong><?= h($v['nom']) ?></strong>

                            <br>

                            <small><?= h($v['reference']) ?></small>

                        </td>

                        <td><?= h($v['stock']) ?></td>

                        <td><?= h($v['seuil_min'] ?? 'Non défini') ?></td>

                        <td>

                            <strong>
                                <?= $v['seuil_max'] !== null
                                    ? $conseille . ' unité(s)'
                                    : 'À définir' ?>
                            </strong>

                            <br>

                            <small>
                                <?= h($attendu) ?> déjà en commande
                            </small>

                        </td>

                        <td>

                            <span class="supplier-badge <?= $v['stock'] == 0 ? 'red' : 'orange' ?>">

                                <?= $v['stock'] == 0 ? 'Rupture' : 'Stock faible' ?>

                            </span>

                        </td>

                        <td>

                            <?php if (!$associes): ?>

                                Aucun fournisseur associé avec un tarif

                            <?php else: ?>

                                <?php foreach ($associes as $a): ?>

                                    <p>

                                        <?= h($a['nom']) ?>

                                        — <?= money($a['prix_achat']) ?>

                                    </p>

                                <?php endforeach; ?>

                                <a href="<?= h($url) ?>">
                                    Passer une commande
                                </a>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php endif; ?>

</section>

<?php else: ?>

    <section class="panel">
        <p>Rubrique introuvable.</p>
        <a href="<?= h($url) ?>">Retour aux fournisseurs</a>
    </section>

<?php endif; ?>

<script>

const supplierSearch = document.getElementById('supplier-search');

if (supplierSearch) {

    supplierSearch.addEventListener('input', function () {

        const recherche = this.value.toLowerCase().trim();

        document.querySelectorAll('.supplier-card[data-search]')
            .forEach(function (card) {

                card.hidden = !card.dataset.search
                    .toLowerCase()
                    .includes(recherche);

            });

    });

}

</script>