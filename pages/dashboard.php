<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Statistiques des ventes
$stats = q("SELECT COUNT(*) n,
    COALESCE(SUM(total),0) ca,
    COALESCE(AVG(total),0) panier
    FROM ventes WHERE $where")->fetch();

$month = q("SELECT COALESCE(SUM(total),0)
    FROM ventes WHERE $where
    AND date_vente >= DATE_FORMAT(CURRENT_DATE,'%Y-%m-01')")
    ->fetchColumn();

$day = q("SELECT COALESCE(SUM(total),0)
    FROM ventes WHERE $where
    AND DATE(date_vente) = CURRENT_DATE")
    ->fetchColumn();

$days = q("SELECT DATE(date_vente) jour, SUM(total) ca
    FROM ventes WHERE $where
    GROUP BY DATE(date_vente)
    ORDER BY jour DESC LIMIT 14")->fetchAll();

$max = max(1, ...array_column($days, 'ca'));

// Initialisation des alertes
$alertes = [];
$ruptures = 0;
$stocksFaibles = 0;
$surstocks = 0;

// Alertes réservées aux administrateurs et responsables
if ($manager) {

    $alertes = q("
        SELECT
            v.reference,
            v.stock,
            v.seuil_min,
            v.seuil_max,
            p.nom AS produit,
            CASE
                WHEN v.stock <= 0 THEN 'rupture'
                WHEN v.stock <= v.seuil_min THEN 'faible'
                WHEN v.stock > v.seuil_max THEN 'surstock'
            END AS type_alerte
        FROM variantes v
        INNER JOIN produits p ON p.id = v.produit_id
        WHERE v.stock <= 0
           OR v.stock <= v.seuil_min
           OR v.stock > v.seuil_max
        ORDER BY
            CASE
                WHEN v.stock <= 0 THEN 1
                WHEN v.stock <= v.seuil_min THEN 2
                ELSE 3
            END,
            v.stock ASC
    ")->fetchAll();

    foreach ($alertes as $alerte) {

        switch ($alerte['type_alerte']) {
            case 'rupture':
                $ruptures++;
                break;

            case 'faible':
                $stocksFaibles++;
                break;

            case 'surstock':
                $surstocks++;
                break;
        }
    }
}

?>

<h1>Tableau de bord</h1>

<p>
    Bienvenue, <?= h($u['prenoms']) ?> ·
    <?= $manager ? 'Vue globale' : 'Vos performances personnelles' ?>
</p>

<!-- Indicateurs des ventes -->

<div class="cards">

    <?php foreach ([
        'CA du jour' => money($day),
        'CA du mois' => money($month),
        'Ventes (historique)' => $stats['n'],
        'Panier moyen' => money($stats['panier'])
    ] as $k => $v): ?>

        <article>
            <?= h($k) ?>
            <strong><?= h($v) ?></strong>
        </article>

    <?php endforeach; ?>

</div>

<!-- Graphique du chiffre d'affaires -->

<section class="panel">

    <h2>Chiffre d’affaires · 14 derniers jours de vente</h2>

    <?php foreach (array_reverse($days) as $d): ?>

        <div class="barrow">

            <span><?= h($d['jour']) ?></span>

            <div class="track">
                <i style="width:<?= 100 * $d['ca'] / $max ?>%"></i>
            </div>

            <b><?= money($d['ca']) ?></b>

        </div>

    <?php endforeach; ?>

</section>

<!-- Alertes de stock -->

<?php if ($manager): ?>

<section class="panel stock-alerts">

    <div class="stock-alert-header">

        <div>
            <h2>Alertes de stock</h2>

            <p class="stock-alert-subtitle">
                Surveillance des niveaux de stock et des
                besoins de réapprovisionnement.
            </p>
        </div>

        <a class="stock-alert-link" href="?page=stock">
            Voir le stock →
        </a>

    </div>

    <!-- Résumé des alertes -->

    <div class="stock-alert-summary">

        <div class="stock-summary rupture">
            <span>Ruptures de stock</span>
            <strong><?= $ruptures ?></strong>
        </div>

        <div class="stock-summary faible">
            <span>Stocks faibles</span>
            <strong><?= $stocksFaibles ?></strong>
        </div>

        <div class="stock-summary surstock">
            <span>Surstocks</span>
            <strong><?= $surstocks ?></strong>
        </div>

    </div>

    <?php if (empty($alertes)): ?>

        <div class="stock-alert-empty">
            <strong>✓ Aucune alerte de stock</strong>

            <p>
                Tous les produits disposent d'un niveau
                de stock normal.
            </p>
        </div>

    <?php else: ?>

        <div class="stock-alert-list">

            <?php foreach ($alertes as $v): ?>

                <?php

                $type = $v['type_alerte'];

                switch ($type) {

                    case 'rupture':
                        $titre = 'Rupture de stock';
                        $icone = '⛔';
                        $message = 'Réapprovisionnement urgent.';
                        break;

                    case 'faible':
                        $titre = 'Stock faible';
                        $icone = '⚠';
                        $message = 'Prévoir un réapprovisionnement.';
                        break;

                    default:
                        $titre = 'Surstock';
                        $icone = '↑';
                        $message = 'Limiter les prochaines commandes.';
                        break;
                }

                ?>

                <article class="stock-alert-item <?= h($type) ?>">

                    <div class="stock-alert-top">

                        <div class="stock-product">

                            <span class="stock-alert-icon">
                                <?= h($icone) ?>
                            </span>

                            <div>
                                <strong>
                                    <?= h($v['produit']) ?>
                                </strong>

                                <small>
                                    <?= h($v['reference']) ?>
                                </small>
                            </div>

                        </div>

                        <span class="stock-status <?= h($type) ?>">
                            <?= h($titre) ?>
                        </span>

                    </div>

                    <div class="stock-alert-details">

                        <div>
                            <span>Stock actuel</span>

                            <strong class="stock-current">
                                <?= h($v['stock']) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Seuil minimum</span>
                            <strong><?= h($v['seuil_min']) ?></strong>
                        </div>

                        <div>
                            <span>Seuil maximum</span>
                            <strong><?= h($v['seuil_max']) ?></strong>
                        </div>

                    </div>

                    <div class="stock-alert-message">

                        <?= h($message) ?>

                        <?php if ($type === 'surstock'): ?>

                            Excédent :
                            <?= (int)$v['stock'] - (int)$v['seuil_max'] ?>
                            unité(s).

                        <?php elseif ($type === 'faible'
                            || $type === 'rupture'): ?>

                            Quantité manquante pour atteindre le seuil minimum :
                            <?= max(0, (int)$v['seuil_min'] - (int)$v['stock']) ?>
                            unité(s).

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<?php endif; ?>

<!-- Assistant Stockly -->

<?php require __DIR__ . '/assistant.php'; ?>