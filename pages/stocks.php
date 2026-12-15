<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// ========================================
// VERIFICATION DES PERMISSIONS
// ========================================

if (
    !$u ||
    !in_array($u['role'], ['admin', 'responsable'], true)
) {
    http_response_code(403);
    exit('Accès refusé.');
}

// ========================================
// RECUPERATION DES PRODUITS
// ========================================

$produitsStock = q("
    SELECT
        v.*,
        p.nom,
        CASE
            WHEN v.stock <= 0 THEN 'rupture'
            WHEN v.stock <= v.seuil_min THEN 'faible'
            WHEN v.stock > v.seuil_max THEN 'surstock'
            ELSE 'normal'
        END AS etat
    FROM variantes v
    JOIN produits p ON p.id = v.produit_id
    ORDER BY p.nom, v.reference
")->fetchAll();

// ========================================
// COMPTEURS DES ETATS DU STOCK
// ========================================

$compteurs = [
    'normal' => 0,
    'faible' => 0,
    'rupture' => 0,
    'surstock' => 0
];

foreach ($produitsStock as $v) {
    $compteurs[$v['etat']]++;
}

// Libellés des états

$etats = [
    'normal' => 'Stock normal',
    'faible' => 'Stock faible',
    'rupture' => 'Rupture de stock',
    'surstock' => 'Surstock'
];

// ========================================
// RECHERCHE ET FILTRES
// ========================================

$rechercheStock = trim(
    (string)($_GET['recherche'] ?? '')
);

$filtreEtat = $_GET['etat'] ?? '';

if (!is_string($filtreEtat) || !isset($etats[$filtreEtat])) {
    $filtreEtat = '';
}

$produitsFiltres = array_filter(
    $produitsStock,
    function ($v) use ($rechercheStock, $filtreEtat) {

        $texte = $v['nom'] . ' ' . $v['reference'];

        $correspondance =
            $rechercheStock === '' ||
            mb_stripos($texte, $rechercheStock) !== false;

        $etatCorrect =
            $filtreEtat === '' ||
            $v['etat'] === $filtreEtat;

        return $correspondance && $etatCorrect;
    }
);

// ========================================
// HISTORIQUE DES MOUVEMENTS
// ========================================

$mouvementsStock = q("
    SELECT
        m.*,
        v.reference,
        p.nom AS produit,
        u.nom,
        u.prenoms
    FROM mouvements m
    JOIN variantes v ON v.id = m.variante_id
    JOIN produits p ON p.id = v.produit_id
    LEFT JOIN utilisateurs u ON u.id = m.utilisateur_id
    ORDER BY m.date_mouvement DESC, m.id DESC
    LIMIT 30
")->fetchAll();

?>

<!-- ========================================
     TITRE DE LA PAGE
======================================== -->

<h1>Produits et stocks</h1>

<p class="inventory-subtitle">
    Gérez vos produits, vos approvisionnements
    et vos mouvements de stock.
</p>

<!-- MESSAGE DE CONFIRMATION -->

<?php if (isset($_SESSION['stock_notice'])): ?>

    <div class="notice">
        <?= h($_SESSION['stock_notice']) ?>
    </div>

    <?php unset($_SESSION['stock_notice']); ?>

<?php endif; ?>

<!-- ========================================
     INDICATEURS DE STOCK
======================================== -->

<div class="inventory-summary">

    <?php foreach ($compteurs as $etat => $nombre): ?>

        <a
            href="?page=stock&etat=<?= h($etat) ?>"
            class="inventory-stat <?= h($etat) ?>"
        >

            <span>
                <?= h($etats[$etat]) ?>
            </span>

            <strong>
                <?= $nombre ?>
            </strong>

        </a>

    <?php endforeach; ?>

</div>

<!-- ========================================
     RECHERCHE DE PRODUITS
======================================== -->

<section class="panel">

    <h2>Rechercher un produit</h2>

    <form method="get" class="inventory-search">

        <input
            type="hidden"
            name="page"
            value="stock"
        >

        <input
            type="text"
            name="recherche"
            placeholder="Nom du produit ou référence..."
            value="<?= h($rechercheStock) ?>"
        >

        <select name="etat">

            <option value="">
                Tous les états
            </option>

            <?php foreach ($etats as $cle => $libelle): ?>

                <option
                    value="<?= h($cle) ?>"
                    <?= $filtreEtat === $cle
                        ? 'selected'
                        : '' ?>
                >

                    <?= h($libelle) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit" class="primary">
            Rechercher
        </button>

        <a href="?page=stock" class="inventory-reset">
            Réinitialiser
        </a>

    </form>

</section>

<!-- ========================================
     INVENTAIRE DES PRODUITS
======================================== -->

<section class="panel">

    <h2>Inventaire des produits</h2>

    <p class="inventory-subtitle">
        <?= count($produitsFiltres) ?> référence(s) trouvée(s)
    </p>

    <table class="inventory-table">

        <thead>

            <tr>

                <th>Produit</th>
                <th>Stock actuel</th>
                <th>Seuil min.</th>
                <th>Seuil max.</th>
                <th>État</th>
                <th>Prix de vente</th>
                <th>Actions</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach ($produitsFiltres as $v): ?>

            <tr>

                <!-- Nom et référence -->

                <td>

                    <strong>
                        <?= h($v['nom']) ?>
                    </strong>

                    <small class="inventory-reference">
                        <?= h($v['reference']) ?>
                    </small>

                </td>

                <!-- Quantité disponible -->

                <td class="inventory-quantity">

                    <?= (int)$v['stock'] ?>

                </td>

                <!-- Seuil minimum -->

                <td>
                    <?= (int)$v['seuil_min'] ?>
                </td>

                <!-- Seuil maximum -->

                <td>
                    <?= (int)$v['seuil_max'] ?>
                </td>

                <!-- Etat du stock -->

                <td>

                    <span class="inventory-status <?= h($v['etat']) ?>">

                        <?= h($etats[$v['etat']]) ?>

                    </span>

                </td>

                <!-- Prix de vente -->

                <td>

                    <?= money($v['prix_vente']) ?>

                </td>

                <!-- Actions -->

                <td>

                    <div class="inventory-actions">

                        <button
                            type="button"
                            class="inventory-entry"
                            data-id="<?= (int)$v['id'] ?>"
                            data-produit="<?= h($v['nom']) ?>"
                            data-reference="<?= h($v['reference']) ?>"
                            data-stock="<?= (int)$v['stock'] ?>"
                            onclick="ouvrirAjustement(this, 'entree')"
                        >

                            + Entrée

                        </button>

                        <button
                            type="button"
                            class="inventory-exit"
                            data-id="<?= (int)$v['id'] ?>"
                            data-produit="<?= h($v['nom']) ?>"
                            data-reference="<?= h($v['reference']) ?>"
                            data-stock="<?= (int)$v['stock'] ?>"
                            onclick="ouvrirAjustement(this, 'sortie')"
                            <?= $v['stock'] <= 0
                                ? 'disabled'
                                : '' ?>
                        >

                            − Sortie

                        </button>

                    </div>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (empty($produitsFiltres)): ?>

            <tr>

                <td colspan="7" class="inventory-empty">

                    Aucun produit ne correspond à votre recherche.

                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</section>

<!-- ========================================
     FENETRE D'AJUSTEMENT DU STOCK
======================================== -->

<dialog id="stock-dialog" class="inventory-dialog">

    <form method="post" id="stock-adjust-form">

        <?php token('adjust'); ?>

        <input
            type="hidden"
            name="id"
            id="stock-id"
        >

        <input
            type="hidden"
            name="operation"
            id="stock-operation"
        >

        <!-- Titre de la fenêtre -->

        <div class="inventory-dialog-header">

            <h2 id="stock-dialog-title">
                Ajustement de stock
            </h2>

            <button
                type="button"
                aria-label="Fermer"
                onclick="fermerAjustement()"
            >

                ✕

            </button>

        </div>

        <!-- Informations du produit -->

        <div class="inventory-product-info">

            <strong id="stock-product-name"></strong>

            <small id="stock-product-reference"></small>

        </div>

        <!-- Quantité -->

        <label>

            Quantité

            <input
                type="number"
                name="quantite"
                id="stock-quantity"
                min="1"
                step="1"
                value="1"
                required
                oninput="calculerStock()"
            >

        </label>

        <!-- Motif -->

        <label>

            Motif du mouvement

            <select
                name="motif"
                id="stock-reason"
                required
                onchange="afficherAutreMotif()"
            ></select>

        </label>

        <!-- Motif personnalisé -->

        <label id="stock-other-label" hidden>

            Précisez le motif

            <input
                type="text"
                name="motif_autre"
                id="stock-other"
                maxlength="150"
                placeholder="Votre motif..."
            >

        </label>

        <!-- Aperçu du nouveau stock -->

        <div class="inventory-preview">

            <div>

                <span>Stock actuel</span>

                <strong id="stock-current">
                    0
                </strong>

            </div>

            <div>

                <span>Mouvement</span>

                <strong id="stock-delta">
                    0
                </strong>

            </div>

            <div>

                <span>Nouveau stock</span>

                <strong id="stock-new">
                    0
                </strong>

            </div>

        </div>

        <!-- Message d'erreur -->

        <p
            id="stock-error"
            class="inventory-error"
            hidden
        >

            Stock insuffisant ou quantité invalide.

        </p>

        <!-- Boutons de validation -->

        <div class="inventory-dialog-actions">

            <button
                type="button"
                onclick="fermerAjustement()"
            >

                Annuler

            </button>

            <button
                type="submit"
                id="stock-submit"
                class="primary"
            >

                Valider le mouvement

            </button>

        </div>

    </form>

</dialog>

<!-- ========================================
     HISTORIQUE DES MOUVEMENTS DE STOCK
======================================== -->

<section class="panel">

    <h2>Historique des mouvements de stock</h2>

    <p class="inventory-subtitle">
        Les 30 derniers mouvements enregistrés,
        classés du plus récent au plus ancien.
    </p>

    <table class="inventory-table">

        <thead>

            <tr>

                <th>N°</th>
                <th>Date et heure</th>
                <th>Produit</th>
                <th>Employé</th>
                <th>Type</th>
                <th>Quantité</th>
                <th>Motif</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach ($mouvementsStock as $m): ?>

            <tr>

                <!-- Numéro du mouvement -->

                <td>

                    #<?= (int)$m['id'] ?>

                </td>

                <!-- Date et heure du mouvement -->

                <td class="inventory-date">

                    <?php if (!empty($m['date_mouvement'])): ?>

                        <strong>

                            <?= date(
                                'd/m/Y',
                                strtotime($m['date_mouvement'])
                            ) ?>

                        </strong>

                        <small class="inventory-reference">

                            <?= date(
                                'H:i:s',
                                strtotime($m['date_mouvement'])
                            ) ?>

                        </small>

                    <?php else: ?>

                        Date non renseignée

                    <?php endif; ?>

                </td>

                <!-- Produit concerné -->

                <td>

                    <strong>

                        <?= h($m['produit']) ?>

                    </strong>

                    <small class="inventory-reference">

                        <?= h($m['reference']) ?>

                    </small>

                </td>

                <!-- Employé responsable -->

                <td>

                    <?= h(
                        trim(
                            ($m['prenoms'] ?? '') . ' ' .
                            ($m['nom'] ?? '')
                        ) ?: 'Compte inconnu'
                    ) ?>

                </td>

                <!-- Type de mouvement -->

                <td>

                    <?php if ($m['quantite'] > 0): ?>

                        <span class="inventory-status normal">

                            Entrée

                        </span>

                    <?php elseif ($m['quantite'] < 0): ?>

                        <span class="inventory-status rupture">

                            Sortie

                        </span>

                    <?php else: ?>

                        <span class="inventory-status surstock">

                            Aucun changement

                        </span>

                    <?php endif; ?>

                </td>

                <!-- Quantité du mouvement -->

                <td class="<?= $m['quantite'] > 0
                    ? 'movement-positive'
                    : ($m['quantite'] < 0
                        ? 'movement-negative'
                        : '') ?>">

                    <?= ($m['quantite'] > 0 ? '+' : '') .
                        (int)$m['quantite'] ?>

                </td>

                <!-- Motif du mouvement -->

                <td>

                    <?= h($m['motif'] ?? 'Non renseigné') ?>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (empty($mouvementsStock)): ?>

            <tr>

                <td colspan="7" class="inventory-empty">

                    Aucun mouvement enregistré.

                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</section>

<!-- ========================================
     JAVASCRIPT - AJUSTEMENT DES STOCKS
======================================== -->

<script>

let stockActuel = 0;
let operationStock = 'entree';

// ========================================
// OUVERTURE DE LA FENETRE
// ========================================

function ouvrirAjustement(button, operation) {

    stockActuel = Number(button.dataset.stock);

    operationStock = operation;

    document.getElementById('stock-id').value =
        button.dataset.id;

    document.getElementById('stock-operation').value =
        operation;

    document.getElementById('stock-product-name').textContent =
        button.dataset.produit;

    document.getElementById('stock-product-reference').textContent =
        button.dataset.reference;

    document.getElementById('stock-dialog-title').textContent =
        operation === 'entree'
            ? 'Entrée de stock'
            : 'Sortie de stock';

    document.getElementById('stock-quantity').value = 1;

    document.getElementById('stock-other').value = '';

    // Liste des motifs selon le type de mouvement

    const motifs = operation === 'entree'
        ? [
            'Livraison fournisseur',
            'Réapprovisionnement',
            'Retour client',
            "Correction d'inventaire",
            'Autre'
        ]
        : [
            'Produit endommagé',
            'Perte ou vol',
            'Retour fournisseur',
            "Correction d'inventaire",
            'Autre'
        ];

    const select = document.getElementById('stock-reason');

    select.replaceChildren();

    motifs.forEach(motif => {

        select.add(new Option(motif, motif));

    });

    afficherAutreMotif();

    calculerStock();

    document.getElementById('stock-dialog').showModal();

}

// ========================================
// FERMETURE DE LA FENETRE
// ========================================

function fermerAjustement() {

    document.getElementById('stock-dialog').close();

}

// ========================================
// AFFICHAGE DU MOTIF PERSONNALISE
// ========================================

function afficherAutreMotif() {

    const autre =
        document.getElementById('stock-reason').value === 'Autre';

    document.getElementById('stock-other-label').hidden =
        !autre;

    document.getElementById('stock-other').required =
        autre;

}

// ========================================
// CALCUL AUTOMATIQUE DU NOUVEAU STOCK
// ========================================

function calculerStock() {

    const quantite = Number(
        document.getElementById('stock-quantity').value
    );

    const mouvement = operationStock === 'entree'
        ? quantite
        : -quantite;

    const nouveau = stockActuel + mouvement;

    document.getElementById('stock-current').textContent =
        stockActuel;

    document.getElementById('stock-delta').textContent =
        (mouvement > 0 ? '+' : '') + mouvement;

    document.getElementById('stock-new').textContent =
        nouveau;

    document.getElementById('stock-delta').className =
        mouvement >= 0
            ? 'movement-positive'
            : 'movement-negative';

    // Vérification de la quantité

    const invalide =
        !Number.isSafeInteger(quantite) ||
        quantite <= 0 ||
        !Number.isSafeInteger(nouveau) ||
        nouveau < 0 ||
        nouveau > 2147483647;

    document.getElementById('stock-error').hidden =
        !invalide;

    document.getElementById('stock-submit').disabled =
        invalide;

    return !invalide;

}

// ========================================
// CONFIRMATION AVANT VALIDATION
// ========================================

document.getElementById('stock-adjust-form')
    .addEventListener('submit', function(event) {

        if (!calculerStock()) {

            event.preventDefault();

            return;

        }

        const confirmation = confirm(
            'Confirmez-vous ce mouvement de stock ?'
        );

        if (!confirmation) {

            event.preventDefault();

            return;

        }

        // Empêcher les doubles clics

        document.getElementById('stock-submit').disabled = true;

    });

</script>