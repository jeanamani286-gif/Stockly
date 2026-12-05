# Vérification manuelle des API

Prérequis : le site tourne (`php -S localhost:8000 -t public`) et il existe un compte vendeur et un compte responsable.

Les appels se font depuis la console du navigateur (touche `F12`, onglet « Console »), sur une page
de `http://localhost:8000` : le navigateur envoie alors la session du compte connecté. Coller
d'abord cette fonction (à recoller après chaque changement de page) :

```js
async function appel(api, donnees) {
  const reponse = await fetch('/api/' + api, { method: 'POST', body: JSON.stringify(donnees) });
  console.log(reponse.status, await reponse.text());
}
```

Les requêtes SQL se lancent dans phpMyAdmin, sur la base `boutique`.

## Vente

Préparer un stock de 10 : `UPDATE variantes SET quantite = 10 WHERE id = 1;`

| N° | Connecté | Appel | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|---|
| 1 | Personne | `appel('sales_create.php', {})` | 401 | | |
| 2 | Vendeur | `appel('sales_create.php', {mode_paiement: 'especes', taux_taxe: 20, lignes: [{variante_id: 1, quantite: 3}]})` | 201, total TTC 43,2 | T-09 | |
| 3 | Vendeur | Même appel avec `quantite: 8` | 409, stock insuffisant | T-10 | |
| 3 bis | Vendeur | `appel('sales_create.php', {mode_paiement: 'carte', lignes: [{variante_id: 1, quantite: 4}, {variante_id: 1, quantite: 4}]})` | 409, stock insuffisant (cumul 8 > 7) | T-11 | |
| 3 ter | Vendeur | `appel('sales_create.php', {mode_paiement: 'troc', lignes: [{variante_id: 1, quantite: 1}]})` | 422, données invalides | | |
| 3 quater | Vendeur | `appel('sales_create.php', {mode_paiement: 'carte', taux_taxe: 150, lignes: [{variante_id: 1, quantite: 1}]})` | 409, taux de taxe entre 0 et 100 | | |

Après l'appel 2, puis encore après le 3 et le 3 bis, le stock vaut 7 :

```sql
SELECT quantite FROM variantes WHERE id = 1;
SELECT * FROM paiements ORDER BY id DESC LIMIT 1;
SELECT * FROM mouvements_stock ORDER BY id DESC LIMIT 1;
```

## Réception fournisseur

Préparer une commande de 10 unités, puis noter les deux numéros affichés :

```sql
INSERT INTO commandes_fournisseur (fournisseur_id, statut) VALUES (1, 'commandee');
SET @commande = LAST_INSERT_ID();
INSERT INTO lignes_commande (commande_id, variante_id, qte_commandee, cout_unitaire)
  VALUES (@commande, 3, 10, 2.10);
SELECT @commande AS commande_id, LAST_INSERT_ID() AS ligne_id;
```

Dans les appels, remplacer `C` par `commande_id` et `L` par `ligne_id`.

| N° | Connecté | Appel | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|---|
| 4 | Vendeur | `appel('purchase_receive.php', {})` | 403 | T-20 (en partie) | |
| 5 | Responsable | `appel('purchase_receive.php', {commande_id: C, receptions: [{ligne_id: L, qte_recue: 4}]})` | 200, `partiellement_recue`, stock +4 | T-16 | |
| 6 | Responsable | Même appel avec `qte_recue: 7` | 409, stock inchangé | T-17 | |
| 7 | Responsable | Même appel avec `qte_recue: 6` | 200, `receptionnee`, stock +6 | T-18 | |

Stock de la variante : `SELECT quantite FROM variantes WHERE id = 3;`

## Limites connues

- Les données mal formées de la réception ne sont pas encore contrôlées. À corriger au lot 3.
- Les ventes et les réceptions ne sont pas encore écrites dans le journal (T-22). Lots 2 et 3.
