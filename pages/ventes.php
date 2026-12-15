<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Récupération des produits actifs
$produitsVente = q("
    SELECT v.*, p.nom
    FROM variantes v
    JOIN produits p ON p.id = v.produit_id
    WHERE p.actif = 1
    ORDER BY p.nom, v.reference
")->fetchAll();

?>

<h1>Nouvelle vente</h1>

<p class="pos-subtitle">
    Sélectionnez les produits et procédez à l'encaissement du client.
</p>

<?php if (isset($_SESSION['sale_notice'])): ?>

    <div class="notice">
        <?= h($_SESSION['sale_notice']) ?>
    </div>

    <?php unset($_SESSION['sale_notice']); ?>

<?php endif; ?>

<form method="post" id="pos-form">

    <?php token('sale'); ?>

    <div class="pos-layout">

        <!-- CATALOGUE DES PRODUITS -->

        <section class="panel pos-catalogue">

            <div class="pos-section-header">

                <h2>Catalogue des produits</h2>

                <span class="pos-counter">
                    <?= count($produitsVente) ?> références
                </span>

            </div>

            <div class="pos-search">

                <input
                    type="search"
                    id="pos-search"
                    placeholder="Rechercher un produit ou une référence..."
                    aria-label="Rechercher un produit"
                >

                <label class="pos-filter">

                    <input
                        type="checkbox"
                        id="pos-available"
                    >

                    Produits disponibles uniquement

                </label>

            </div>

            <div class="pos-products" id="pos-products">

                <?php foreach ($produitsVente as $v): ?>

                    <?php

                    $stock = (int)$v['stock'];

                    $etat = $stock <= 0
                        ? 'rupture'
                        : ($stock <= $v['seuil_min']
                            ? 'faible'
                            : 'normal');

                    ?>

                    <article
                        class="pos-product"
                        data-id="<?= (int)$v['id'] ?>"
                        data-name="<?= h($v['nom']) ?>"
                        data-reference="<?= h($v['reference']) ?>"
                        data-price="<?= (int)round($v['prix_vente'] * 100) ?>"
                        data-stock="<?= $stock ?>"
                    >

                        <div class="pos-product-icon">
                            📦
                        </div>

                        <h3><?= h($v['nom']) ?></h3>

                        <span class="pos-reference">
                            <?= h($v['reference']) ?>
                        </span>

                        <strong class="pos-price">
                            <?= money($v['prix_vente']) ?>
                        </strong>

                        <span class="pos-stock <?= $etat ?>">

                            <?php if ($stock <= 0): ?>

                                Rupture de stock

                            <?php elseif ($etat === 'faible'): ?>

                                Stock faible : <?= $stock ?>

                            <?php else: ?>

                                <?= $stock ?> unités disponibles

                            <?php endif; ?>

                        </span>

                        <button
                            type="button"
                            class="pos-add"
                            <?= $stock <= 0 ? 'disabled' : '' ?>
                            onclick="ajouterProduit(<?= (int)$v['id'] ?>)"
                        >

                            <?= $stock <= 0
                                ? 'Indisponible'
                                : '+ Ajouter au panier' ?>

                        </button>

                    </article>

                <?php endforeach; ?>

            </div>

            <p id="pos-no-results" class="pos-empty" hidden>
                Aucun produit ne correspond à votre recherche.
            </p>

        </section>

        <!-- PANIER CLIENT -->

        <aside class="panel pos-cart">

            <div class="pos-section-header">

                <h2>🛒 Panier client</h2>

                <span class="pos-counter" id="pos-count">
                    0 article
                </span>

            </div>

            <div id="pos-cart-items"></div>

            <div id="pos-cart-empty" class="pos-empty-cart">

                <span>🛒</span>

                <strong>Votre panier est vide</strong>

                <p>Ajoutez des produits pour commencer une vente.</p>

            </div>

            <!-- Quantités envoyées au serveur -->

            <div id="pos-hidden-inputs"></div>

            <!-- TOTAL -->

            <div class="pos-total">

                <span>Total TTC</span>

                <strong id="pos-total">
                    0,00 €
                </strong>

            </div>

            <!-- MODE DE PAIEMENT -->

            <h3>Mode de paiement</h3>

            <div class="pos-payment">

                <label>

                    <input
                        type="radio"
                        name="mode"
                        value="carte"
                        checked
                    >

                    <span>
                        💳 Carte bancaire
                    </span>

                </label>

                <label>

                    <input
                        type="radio"
                        name="mode"
                        value="especes"
                    >

                    <span>
                        💶 Espèces
                    </span>

                </label>

            </div>

            <!-- PAIEMENT EN ESPECES -->

            <div id="pos-cash-section" hidden>

                <label class="pos-cash-label">

                    Montant reçu du client (€)

                    <input
                        type="number"
                        name="montant_recu"
                        id="pos-cash"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                        disabled
                    >

                </label>

                <div class="pos-change">

                    <span>Monnaie à rendre</span>

                    <strong id="pos-change">
                        0,00 €
                    </strong>

                </div>

                <p id="pos-cash-error" class="pos-error" hidden>

                    Le montant reçu est insuffisant.

                </p>

            </div>

            <!-- BOUTONS -->

            <button
                type="submit"
                class="primary pos-checkout"
                id="pos-checkout"
                disabled
            >

                Encaisser 0,00 €

            </button>

            <button
                type="button"
                class="pos-clear"
                id="pos-clear"
                onclick="viderPanier()"
                disabled
            >

                Vider le panier

            </button>

            <p class="pos-security">

                🔒 Les stocks sont vérifiés avant chaque encaissement.

            </p>

        </aside>

    </div>

</form>

<script>

// ========================================
// INITIALISATION
// ========================================

const catalogue = new Map();
const panier = new Map();

let totalCentimes = 0;
let venteEnCours = false;

document.querySelectorAll('.pos-product').forEach(element => {

    const produit = {

        id: Number(element.dataset.id),
        nom: element.dataset.name,
        reference: element.dataset.reference,
        prix: Number(element.dataset.price),
        stock: Number(element.dataset.stock),
        element: element

    };

    catalogue.set(produit.id, produit);

});

const formatEuro = new Intl.NumberFormat('fr-FR', {

    style: 'currency',
    currency: 'EUR'

});

function euros(centimes) {

    return formatEuro.format(centimes / 100);

}

// ========================================
// AJOUTER UN PRODUIT
// ========================================

function ajouterProduit(id) {

    const produit = catalogue.get(id);

    if (!produit || venteEnCours) return;

    const quantite = panier.get(id) || 0;

    if (quantite >= produit.stock) {

        alert('Stock disponible insuffisant.');

        return;

    }

    panier.set(id, quantite + 1);

    afficherPanier();

}

// ========================================
// RETIRER UNE UNITE
// ========================================

function retirerProduit(id) {

    if (venteEnCours) return;

    const quantite = panier.get(id) || 0;

    if (quantite <= 1) {

        panier.delete(id);

    } else {

        panier.set(id, quantite - 1);

    }

    afficherPanier();

}

// ========================================
// SUPPRIMER UN PRODUIT DU PANIER
// ========================================

function supprimerProduit(id) {

    if (venteEnCours) return;

    panier.delete(id);

    afficherPanier();

}

// ========================================
// VIDER LE PANIER
// ========================================

function viderPanier() {

    if (panier.size === 0 || venteEnCours) return;

    if (!confirm('Voulez-vous vraiment vider le panier ?')) {

        return;

    }

    panier.clear();

    document.getElementById('pos-cash').value = '';

    afficherPanier();

}

// ========================================
// CREATION DES ELEMENTS HTML
// ========================================

function creerElement(tag, classe, texte) {

    const element = document.createElement(tag);

    if (classe) {

        element.className = classe;

    }

    if (texte !== undefined) {

        element.textContent = texte;

    }

    return element;

}

function creerBouton(texte, classe, action, titre) {

    const bouton = creerElement('button', classe, texte);

    bouton.type = 'button';

    bouton.title = titre;

    bouton.setAttribute('aria-label', titre);

    bouton.addEventListener('click', action);

    return bouton;

}

// ========================================
// AFFICHAGE DU PANIER
// ========================================

function afficherPanier() {

    const conteneur = document.getElementById('pos-cart-items');

    const champs = document.getElementById('pos-hidden-inputs');

    conteneur.replaceChildren();

    champs.replaceChildren();

    totalCentimes = 0;

    let nombreArticles = 0;

    panier.forEach((quantite, id) => {

        const produit = catalogue.get(id);

        const sousTotal = produit.prix * quantite;

        totalCentimes += sousTotal;

        nombreArticles += quantite;

        const ligne = creerElement('div', 'pos-cart-item');

        const informations = creerElement('div', 'pos-cart-info');

        informations.appendChild(

            creerElement('strong', '', produit.nom)

        );

        informations.appendChild(

            creerElement(
                'small',
                'pos-reference',
                euros(produit.prix) + ' / unité'
            )

        );

        const commandes = creerElement('div', 'pos-quantity');

        const moins = creerBouton(

            '−',
            'pos-quantity-button',
            () => retirerProduit(id),
            'Retirer une unité'

        );

        const plus = creerBouton(

            '+',
            'pos-quantity-button',
            () => ajouterProduit(id),
            'Ajouter une unité'

        );

        plus.disabled = quantite >= produit.stock;

        commandes.append(

            moins,

            creerElement('strong', '', quantite),

            plus

        );

        informations.appendChild(commandes);

        const droite = creerElement('div', 'pos-cart-right');

        droite.appendChild(

            creerElement('strong', '', euros(sousTotal))

        );

        droite.appendChild(

            creerBouton(

                'Supprimer',
                'pos-remove',
                () => supprimerProduit(id),
                'Supprimer ' + produit.nom

            )

        );

        ligne.append(informations, droite);

        conteneur.appendChild(ligne);

        // Champ compatible avec actions/ventes.php

        const input = document.createElement('input');

        input.type = 'hidden';

        input.name = 'qty[' + id + ']';

        input.value = quantite;

        champs.appendChild(input);

    });

    document.getElementById('pos-count').textContent =

        nombreArticles + ' article' +

        (nombreArticles > 1 ? 's' : '');

    document.getElementById('pos-total').textContent =

        euros(totalCentimes);

    document.getElementById('pos-cart-empty').hidden =

        panier.size > 0;

    document.getElementById('pos-clear').disabled =

        panier.size === 0;

    // Actualisation des boutons du catalogue

    catalogue.forEach(produit => {

        const quantite = panier.get(produit.id) || 0;

        const bouton = produit.element.querySelector('.pos-add');

        bouton.disabled = quantite >= produit.stock;

        if (produit.stock <= 0) {

            bouton.textContent = 'Indisponible';

        } else if (quantite >= produit.stock) {

            bouton.textContent = 'Stock maximum atteint';

        } else if (quantite > 0) {

            bouton.textContent = '+ Ajouter (' + quantite + ' au panier)';

        } else {

            bouton.textContent = '+ Ajouter au panier';

        }

    });

    verifierPaiement();

}

// ========================================
// RECHERCHE DES PRODUITS
// ========================================

function normaliser(texte) {

    return texte
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

}

function filtrerProduits() {

    const recherche = normaliser(

        document.getElementById('pos-search').value.trim()

    );

    const disponibles =

        document.getElementById('pos-available').checked;

    let nombreVisible = 0;

    catalogue.forEach(produit => {

        const texte = normaliser(

            produit.nom + ' ' + produit.reference

        );

        const visible =

            texte.includes(recherche) &&

            (!disponibles || produit.stock > 0);

        produit.element.hidden = !visible;

        if (visible) nombreVisible++;

    });

    document.getElementById('pos-no-results').hidden =

        nombreVisible > 0;

}

document.getElementById('pos-search')

    .addEventListener('input', filtrerProduits);

document.getElementById('pos-available')

    .addEventListener('change', filtrerProduits);

// ========================================
// VERIFICATION DU PAIEMENT
// ========================================

function verifierPaiement() {

    const mode = document.querySelector(

        'input[name="mode"]:checked'

    ).value;

    const especes = mode === 'especes';

    const champ = document.getElementById('pos-cash');

    document.getElementById('pos-cash-section').hidden =

        !especes;

    champ.disabled = !especes;

    champ.required = especes;

    const recu = Math.round(Number(champ.value) * 100);

    const paiementValide =

        !especes ||

        (

            champ.value !== '' &&

            champ.validity.valid &&

            Number.isSafeInteger(recu) &&

            recu >= totalCentimes

        );

    const monnaie = paiementValide && especes

        ? Math.max(0, recu - totalCentimes)

        : 0;

    document.getElementById('pos-change').textContent =

        euros(monnaie);

    document.getElementById('pos-cash-error').hidden =

        !especes || paiementValide || panier.size === 0;

    const bouton = document.getElementById('pos-checkout');

    bouton.disabled =

        panier.size === 0 ||

        !paiementValide ||

        venteEnCours;

    bouton.textContent =

        'Encaisser ' + euros(totalCentimes);

    return panier.size > 0 && paiementValide;

}

document.querySelectorAll('input[name="mode"]')

    .forEach(input => {

        input.addEventListener('change', verifierPaiement);

    });

document.getElementById('pos-cash')

    .addEventListener('input', verifierPaiement);

// ========================================
// CONFIRMATION DE LA VENTE
// ========================================

document.getElementById('pos-form')

    .addEventListener('submit', function(event) {

        if (venteEnCours || !verifierPaiement()) {

            event.preventDefault();

            return;

        }

        const mode = document.querySelector(

            'input[name="mode"]:checked'

        ).value;

        const paiement = mode === 'carte'

            ? 'Carte bancaire'

            : 'Espèces';

        const confirmation = confirm(

            'Confirmer l’encaissement ?\n\n' +

            'Total : ' + euros(totalCentimes) + '\n' +

            'Paiement : ' + paiement

        );

        if (!confirmation) {

            event.preventDefault();

            return;

        }

        venteEnCours = true;

        const bouton = document.getElementById('pos-checkout');

        bouton.disabled = true;

        bouton.textContent = 'Enregistrement en cours...';

    });

afficherPanier();

filtrerProduits();

</script>