<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// ========================================
// FILTRES ET PERMISSIONS
// ========================================

$recherche = trim($_GET['recherche'] ?? '');
$dateDebut = $_GET['date_debut'] ?? '';
$dateFin = $_GET['date_fin'] ?? '';
$vendeur = (int)($_GET['vendeur'] ?? 0);
$paiement = $_GET['paiement'] ?? '';
$detail = (int)($_GET['detail'] ?? 0);

$conditions = [];
$params = [];

// Un vendeur ne peut consulter que ses ventes
if (!$manager) {
    $conditions[] = 'v.utilisateur_id = ?';
    $params[] = $u['id'];
}

// Recherche par numéro de vente
if ($recherche !== '') {

    $numero = preg_replace(
        '/^(VTE-|#)/i',
        '',
        $recherche
    );

    if (ctype_digit($numero)) {
        $conditions[] = 'v.id = ?';
        $params[] = (int)$numero;
    } else {
        $conditions[] = '1 = 0';
    }
}

// Validation des dates
function stocklyDateValide($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

// Filtre par date de début
if (stocklyDateValide($dateDebut)) {
    $conditions[] = 'v.date_vente >= ?';
    $params[] = $dateDebut . ' 00:00:00';
}

// Filtre par date de fin
if (stocklyDateValide($dateFin)) {
    $conditions[] = 'v.date_vente < DATE_ADD(?, INTERVAL 1 DAY)';
    $params[] = $dateFin;
}

// Filtre par vendeur : responsable et admin uniquement
if ($manager && $vendeur > 0) {
    $conditions[] = 'v.utilisateur_id = ?';
    $params[] = $vendeur;
}

// Filtre par mode de paiement
if (in_array($paiement, ['carte', 'especes'], true)) {

    $conditions[] = 'EXISTS (
        SELECT 1 FROM paiements p
        WHERE p.vente_id = v.id AND p.mode = ?
    )';

    $params[] = $paiement;
}

$sqlWhere = $conditions
    ? implode(' AND ', $conditions)
    : '1 = 1';

// ========================================
// STATISTIQUES
// ========================================

$statsHistorique = q("
    SELECT
        COUNT(*) AS nombre,
        COALESCE(SUM(v.total), 0) AS total
    FROM ventes v
    WHERE $sqlWhere
", $params)->fetch();

$nombreVentes = (int)$statsHistorique['nombre'];

// ========================================
// PAGINATION
// ========================================

$parPage = 15;

$totalPages = max(
    1,
    (int)ceil($nombreVentes / $parPage)
);

$pageActuelle = min(
    $totalPages,
    max(1, (int)($_GET['p'] ?? 1))
);

$offset = ($pageActuelle - 1) * $parPage;

// ========================================
// RECUPERATION DES VENTES
// ========================================

$ventes = q("
    SELECT
        v.*,
        u.nom,
        u.prenoms,
        (
            SELECT GROUP_CONCAT(DISTINCT p.mode)
            FROM paiements p
            WHERE p.vente_id = v.id
        ) AS mode_paiement
    FROM ventes v
    JOIN utilisateurs u ON u.id = v.utilisateur_id
    WHERE $sqlWhere
    ORDER BY v.date_vente DESC, v.id DESC
    LIMIT $parPage OFFSET $offset
", $params)->fetchAll();

// Liste des vendeurs
$vendeurs = [];

if ($manager) {
    $vendeurs = q("
        SELECT id, nom, prenoms
        FROM utilisateurs
        WHERE EXISTS (
            SELECT 1 FROM ventes
            WHERE utilisateur_id = utilisateurs.id
        )
        ORDER BY nom, prenoms
    ")->fetchAll();
}

// ========================================
// FONCTIONS D'AFFICHAGE
// ========================================

function stocklyNumeroVente($id) {
    return 'VTE-' . str_pad(
        $id, 4, '0', STR_PAD_LEFT
    );
}

function stocklyPaiement($mode) {

    switch ($mode) {

        case 'carte':
            return 'Carte bancaire';

        case 'especes':
            return 'Espèces';

        case 'carte,especes':
        case 'especes,carte':
            return 'Paiement mixte';

        default:
            return 'Non renseigné';
    }
}

// Conservation des filtres dans les liens
function stocklyLienHistorique($modifications = []) {

    $query = array_intersect_key(
        $_GET,
        array_flip([
            'recherche',
            'date_debut',
            'date_fin',
            'vendeur',
            'paiement',
            'p',
            'detail'
        ])
    );

    $query = array_merge(
        $query,
        $modifications,
        ['page' => 'history']
    );

    return '?' . http_build_query($query);
}

// ========================================
// DETAIL D'UNE VENTE
// ========================================

$venteDetail = false;
$articlesDetail = [];
$paiementsDetail = [];

if ($detail > 0) {

    $detailConditions = ['v.id = ?'];
    $detailParams = [$detail];

    // Protection contre l'accès aux ventes d'un autre vendeur
    if (!$manager) {
        $detailConditions[] = 'v.utilisateur_id = ?';
        $detailParams[] = $u['id'];
    }

    $detailWhere = implode(' AND ', $detailConditions);

    $venteDetail = q("
        SELECT v.*, u.nom, u.prenoms
        FROM ventes v
        JOIN utilisateurs u ON u.id = v.utilisateur_id
        WHERE $detailWhere
    ", $detailParams)->fetch();

    // Les articles sont chargés uniquement si la vente est autorisée
    if ($venteDetail) {

        $articlesDetail = q("
            SELECT
                l.quantite,
                l.prix,
                l.quantite * l.prix AS total_ligne,
                va.reference,
                p.nom AS produit
            FROM lignes_vente l
            JOIN variantes va ON va.id = l.variante_id
            JOIN produits p ON p.id = va.produit_id
            WHERE l.vente_id = ?
        ", [$detail])->fetchAll();

        $paiementsDetail = q("
            SELECT mode, montant
            FROM paiements
            WHERE vente_id = ?
        ", [$detail])->fetchAll();
    }
}

?>

<h1>Historique des ventes</h1>

<p class="history-subtitle">
    <?= $manager
        ? 'Consultez toutes les transactions de Stockly.'
        : 'Consultez et retrouvez vos ventes personnelles.' ?>
</p>

<!-- STATISTIQUES -->

<div class="cards">

    <article>
        Nombre de ventes
        <strong><?= $nombreVentes ?></strong>
    </article>

    <article>
        Montant total
        <strong>
            <?= money($statsHistorique['total']) ?>
        </strong>
    </article>

</div>

<!-- FILTRES -->

<section class="panel history-filters">

    <h2>Rechercher une vente</h2>

    <form method="GET">

        <input type="hidden" name="page" value="history">

        <div class="history-filter-grid">

            <label>
                Numéro de vente

                <input
                    type="text"
                    name="recherche"
                    placeholder="Ex : VTE-0054"
                    value="<?= h($recherche) ?>"
                >
            </label>

            <label>
                Date de début

                <input
                    type="date"
                    name="date_debut"
                    value="<?= h($dateDebut) ?>"
                >
            </label>

            <label>
                Date de fin

                <input
                    type="date"
                    name="date_fin"
                    value="<?= h($dateFin) ?>"
                >
            </label>

            <?php if ($manager): ?>

                <label>
                    Vendeur

                    <select name="vendeur">

                        <option value="0">
                            Tous les vendeurs
                        </option>

                        <?php foreach ($vendeurs as $emp): ?>

                            <option
                                value="<?= (int)$emp['id'] ?>"
                                <?= $vendeur === (int)$emp['id']
                                    ? 'selected' : '' ?>
                            >
                                <?= h(
                                    $emp['prenoms'] . ' ' .
                                    $emp['nom']
                                ) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </label>

            <?php endif; ?>

            <label>
                Mode de paiement

                <select name="paiement">

                    <option value="">
                        Tous les paiements
                    </option>

                    <option value="carte"
                        <?= $paiement === 'carte'
                            ? 'selected' : '' ?>>
                        Carte bancaire
                    </option>

                    <option value="especes"
                        <?= $paiement === 'especes'
                            ? 'selected' : '' ?>>
                        Espèces
                    </option>

                </select>
            </label>

        </div>

        <div class="history-filter-actions">

            <button type="submit" class="primary">
                Appliquer les filtres
            </button>

            <a href="?page=history"
               class="history-reset">
                Réinitialiser
            </a>

        </div>

    </form>

</section>

<!-- TABLEAU DES VENTES -->

<section class="panel history-table">

    <h2>Liste des transactions</h2>

    <p class="history-subtitle">
        <?= $nombreVentes ?> vente(s) trouvée(s)
    </p>

    <table>

        <thead>
            <tr>
                <th>N° de vente</th>
                <th>Date et heure</th>
                <th>Vendeur</th>
                <th>Paiement</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if (empty($ventes)): ?>

            <tr>
                <td colspan="6" class="history-empty">
                    Aucune vente ne correspond à votre recherche.
                </td>
            </tr>

        <?php endif; ?>

        <?php foreach ($ventes as $v): ?>

            <tr>

                <td class="history-reference">
                    <?= h(stocklyNumeroVente($v['id'])) ?>
                </td>

                <td>
                    <?= date(
                        'd/m/Y',
                        strtotime($v['date_vente'])
                    ) ?>

                    <small class="history-time">
                        <?= date(
                            'H:i',
                            strtotime($v['date_vente'])
                        ) ?>
                    </small>
                </td>

                <td>
                    <?= h($v['prenoms'] . ' ' . $v['nom']) ?>
                </td>

                <td>

                    <span class="payment-label
                        <?= $v['mode_paiement'] === 'carte'
                            ? 'payment-card'
                            : ($v['mode_paiement'] === 'especes'
                                ? 'payment-cash'
                                : 'payment-other') ?>">

                        <?= h(stocklyPaiement(
                            $v['mode_paiement']
                        )) ?>

                    </span>

                </td>

                <td class="history-total">
                    <?= money($v['total']) ?>
                </td>

                <td>

                    <a class="history-detail-button"
                       href="<?= h(stocklyLienHistorique([
                           'detail' => $v['id']
                       ])) ?>#detail-vente">

                        Voir les détails

                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

    <!-- PAGINATION -->

    <div class="history-pagination">

        <?php if ($pageActuelle > 1): ?>

            <a href="<?= h(stocklyLienHistorique([
                'p' => $pageActuelle - 1,
                'detail' => 0
            ])) ?>">
                ← Précédent
            </a>

        <?php endif; ?>

        <span>
            Page <?= $pageActuelle ?>
            sur <?= $totalPages ?>
        </span>

        <?php if ($pageActuelle < $totalPages): ?>

            <a href="<?= h(stocklyLienHistorique([
                'p' => $pageActuelle + 1,
                'detail' => 0
            ])) ?>">
                Suivant →
            </a>

        <?php endif; ?>

    </div>

</section>

<!-- DETAILS ET TICKET DE CAISSE -->

<?php if ($detail > 0 && !$venteDetail): ?>

    <div class="error">
        Vente introuvable ou accès non autorisé.
    </div>

<?php endif; ?>

<?php if ($venteDetail): ?>

<section class="panel" id="detail-vente">

    <div class="history-detail-header">

        <h2>
            Détails de la vente
            <?= h(stocklyNumeroVente($venteDetail['id'])) ?>
        </h2>

        <a class="history-reset"
           href="<?= h(stocklyLienHistorique([
               'detail' => 0
           ])) ?>">
            Fermer ✕
        </a>

    </div>

    <div id="ticket-stockly" class="stockly-ticket">

        <div class="ticket-brand">
            <h2>Stockly</h2>
            <p>Ticket de vente</p>
        </div>

        <div class="ticket-information">

            <p>
                <strong>N° de vente :</strong>
                <?= h(stocklyNumeroVente(
                    $venteDetail['id']
                )) ?>
            </p>

            <p>
                <strong>Date :</strong>
                <?= date(
                    'd/m/Y à H:i',
                    strtotime($venteDetail['date_vente'])
                ) ?>
            </p>

            <p>
                <strong>Vendeur :</strong>
                <?= h(
                    $venteDetail['prenoms'] . ' ' .
                    $venteDetail['nom']
                ) ?>
            </p>

        </div>

        <table>

            <thead>
                <tr>
                    <th>Article</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($articlesDetail as $article): ?>

                <tr>

                    <td>
                        <?= h($article['produit']) ?>

                        <small class="history-time">
                            <?= h($article['reference']) ?>
                        </small>
                    </td>

                    <td>
                        <?= (int)$article['quantite'] ?>
                    </td>

                    <td>
                        <?= money($article['prix']) ?>
                    </td>

                    <td>
                        <?= money($article['total_ligne']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <div class="ticket-total">

            <span>Total de la vente</span>

            <strong>
                <?= money($venteDetail['total']) ?>
            </strong>

        </div>

        <?php foreach ($paiementsDetail as $pay): ?>

            <p class="ticket-payment">
                <?= h(stocklyPaiement($pay['mode'])) ?>
                :
                <?= money($pay['montant']) ?>
            </p>

        <?php endforeach; ?>

        <div class="ticket-footer">
            Merci pour votre achat !
        </div>

    </div>

    <div class="ticket-actions">

        <button
            type="button"
            class="primary"
            onclick="window.print()"
        >
            Imprimer le ticket
        </button>

    </div>

</section>

<?php endif; ?>