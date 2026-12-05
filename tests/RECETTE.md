# Recette du cahier des charges

État au 5 décembre 2026. Chaque test du cahier (T-01 à T-28) est relié à ce qui le vérifie :

- **Auto** : un test automatique (`php tests/run.php`) couvre le point, et il passe à cette date.
- **Manuel à jouer** : une ligne de `tests/PAGES.md` ou de `tests/API.md`, à jouer dans le navigateur. Elle n'est pas encore passée par l'étudiant.
- **À faire** : le test ne peut être joué que sur la VM, ou sur téléphone.
- **Hors MVP** : fonctionnalité en extension, non livrée dans cette version.

| Test | Exigence | Vérifié par | État |
|---|---|---|---|
| T-01 | F-01 | `test_auth.php` (les trois rôles se connectent) ; manuel `PAGES.md` 2 | Auto ; manuel à jouer |
| T-02 | F-01, F-23 | `test_auth.php` (mauvais mot de passe), `test_journal.php` ; manuel `PAGES.md` 4 et 5 | Auto ; manuel à jouer |
| T-03 | F-02, RM-09 | `test_auth.php`, `test_comptes_gestion.php` (compte désactivé) ; manuel `PAGES.md` 43 | Auto ; manuel à jouer |
| T-04 | F-02, F-03 | `test_comptes_gestion.php` (modification, e-mail pris) ; manuel `PAGES.md` 41 et 45 | Auto ; manuel à jouer |
| T-05 | F-05, RM-01 | `test_produits.php` (référence en double) ; manuel `PAGES.md` 13 | Auto ; manuel à jouer |
| T-06 | F-07, RM-01 | `test_produits.php` (prix négatif) ; manuel `PAGES.md` 14 | Auto ; manuel à jouer |
| T-07 | F-05 | `test_produits.php` (recherche par nom et référence) ; manuel `PAGES.md` 16 | Auto ; manuel à jouer |
| T-08 | F-06 | `test_produits.php` (vente de 2 sur deux variantes de 5 : stocks 3 et 5) ; manuel `PAGES.md` 18 | Auto ; manuel à jouer |
| T-09 | F-12, RM-02 | `test_ventes.php` (stock 7, paiement, mouvement) ; manuel `tests/API.md` 2 | Auto ; manuel à jouer |
| T-10 | F-12, RM-03 | `test_ventes.php` (refus, stock inchangé) ; manuel `tests/API.md` 3 | Auto ; manuel à jouer |
| T-11 | F-12, RM-02 | `test_ventes.php` (cumul de deux lignes) ; manuel `tests/API.md` 3 bis | Auto ; manuel à jouer |
| T-12 | F-12, RM-02 | `test_ventes.php` (paiement en échec : rien d'enregistré) | Auto |
| T-13 | F-12, RM-06 | `test_ventes.php` (prix figé sur la ligne de vente) | Auto |
| T-14 | F-09, RM-03 | `test_stock.php` (ajustement sous zéro refusé) ; manuel `PAGES.md` 23 | Auto ; manuel à jouer |
| T-15 | F-15, RM-04 | `test_commandes.php` (stock inchangé après commande) ; manuel `PAGES.md` 53 | Auto ; manuel à jouer |
| T-16 | F-16, RM-05 | `test_receptions.php` ; manuel `tests/API.md` 5 et `PAGES.md` 59 | Auto ; manuel à jouer |
| T-17 | F-16, RM-05 | `test_receptions.php` (réception de 7 sur un reste de 6 refusée) ; manuel `tests/API.md` 6 et `PAGES.md` 60 | Auto ; manuel à jouer |
| T-18 | F-16 | `test_receptions.php` ; manuel `tests/API.md` 7 et `PAGES.md` 61 | Auto ; manuel à jouer |
| T-19 | F-13, RM-07 | `test_ventes.php` (un vendeur ne voit que ses ventes) ; manuel `PAGES.md` 36 et 37 | Auto ; manuel à jouer |
| T-20 | RM-12 | `test_auth.php` (permissions du vendeur) ; manuel `PAGES.md` 10, 40, 51, 58, 62, 69, 74 (403) | Auto ; manuel à jouer |
| T-21 | F-18 | `test_tableau_bord.php` (72 €, 3 ventes, panier moyen de 24 €) ; manuel `PAGES.md` 65 | Auto ; manuel à jouer |
| T-22 | F-23, RM-16 | `test_receptions.php` (journal : réception et vente, sans mot de passe) ; manuel `PAGES.md` 63 | Auto ; manuel à jouer |
| T-23 | F-10 | `test_stock.php` (rupture et stock faible) ; manuel `PAGES.md` 26 et 27 | Auto ; manuel à jouer |
| T-24 | F-24 | `test_pwa.php` (manifest, icônes, service worker) ; installation sur téléphone : `PAGES.md` 75 à 77 | Auto ; téléphone **à faire** |
| T-25 | F-25, RM-13 | — | Hors MVP (extension de prévision) |
| T-26 | F-28 | `test_assistant.php` (question hors liste : limite affichée) ; manuel `PAGES.md` 72 | Auto ; manuel à jouer |
| T-27 | Infra | HTTPS et redirection depuis HTTP, sur la VM du référent réseau | **À faire sur la VM** |
| T-28 | Infra | Sauvegarde restaurée sur une base vide, sur la VM | **À faire sur la VM** |

## Bilan

- **Couverts par un test automatique qui passe** : 24 tests (T-01 à T-24, y compris T-24 pour le manifest, et T-26).
- **Hors MVP** : T-25 (prévision, extension F-25).
- **À faire** : T-24 sur téléphone, T-27 et T-28 sur la VM.
- **Manuels à jouer** : les lignes de `tests/PAGES.md` (1 à 77) et de `tests/API.md`. Une fois jouées, on coche la colonne « OK / KO » et on inscrit la date de passage.
