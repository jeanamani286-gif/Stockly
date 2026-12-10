# Stockly, lot 3 (gestion) : plan

> **Pour l'exécution :** suivre les tâches dans l'ordre. Chaque tâche se termine par un commit de l'étudiant.

**Objectif :** un administrateur gère les comptes ; un responsable gère les fournisseurs, les commandes et les réceptions, et voit un tableau de bord fiable.

**Spec :** [2026-11-29-fondations-design.md](../specs/2026-11-29-fondations-design.md) et le cahier des charges (F-02, F-03, F-14 à F-19, RM-04, RM-05, RM-09, RM-12, RM-16).

## Règles du lot

Les règles des lots 1 et 2 restent valables : PHP 8.2+, pas de framework, pas de `strict_types`, pas de variable `static`, code explicable en deux minutes, requêtes préparées, `e()` pour l'affichage, une transaction pour tout ce qui modifie le stock.

## Tests

- Contrôles métier : scripts `tests/test_*.php`, lancés par `php tests/run.php`.
- Pages et API : listes manuelles dans `tests/PAGES.md` et `tests/API.md`, plus les contrôles HTTP faits pendant le travail (non versionnés).

## Fichiers

| Fichier | Rôle | Tâche |
|---|---|---|
| `src/comptes_gestion.php`, `tests/test_comptes_gestion.php` | Modifier, activer et désactiver un compte, changer le rôle | 1 |
| `public/comptes.php` | Écran de gestion des comptes (administrateur, `users.manage`) | 1 |
| `src/fournisseurs.php`, `tests/test_fournisseurs.php`, `public/fournisseurs.php` | Fournisseurs | 2 |
| `src/commandes.php`, `tests/test_commandes.php`, `public/commandes.php` | Commandes fournisseur et leurs statuts (RM-04) | 3 |
| `src/receptions.php`, `tests/test_receptions.php`, `public/receptions.php`, `public/api/purchase_receive.php` | Réceptions partielles ou totales (RM-05) | 4 |
| `src/tableau_bord.php`, `tests/test_tableau_bord.php`, `public/tableau_bord.php` | Indicateurs du responsable (F-18, F-19) | 5 |
| `src/journal.php`, `src/ventes.php`, `src/receptions.php` | Journal des ventes et des réceptions (RM-16, T-22) | 4 et 5 |
| `tests/PAGES.md`, `tests/API.md`, `README.md` | Vérifications et traçabilité | 6 |

---

## Tâche 1 : gestion des comptes (F-02, F-03, RM-09)

**Fonctions de `src/comptes_gestion.php` :**
- `modifier_compte($pdo, $id, $donnees)` : nom, e-mail (unique, sans tenir compte de la casse), rôle.
- `changer_etat_compte($pdo, $id, $actif)` : un compte se désactive, il ne se supprime pas (RM-09).
- Garde-fou : on ne peut pas désactiver ni rétrograder le dernier administrateur actif.

**Tests (`tests/test_comptes_gestion.php`) :** modification refusée si l'e-mail est pris (T-04 en partie) ; désactivation puis refus de connexion (T-03) ; dernier administrateur protégé ; rôle inconnu refusé.

**Page :** `public/comptes.php`, réservée à `users.manage` (T-20 : un vendeur reçoit 403). Création d'un compte avec un mot de passe de 8 caractères minimum, réutilisant `creer_compte()`.

**Commit (étudiant)** : `feat: gestion des comptes`.

## Tâche 2 : fournisseurs (F-14)

**Fonctions de `src/fournisseurs.php` :** `creer_fournisseur()`, `modifier_fournisseur()`, `lister_fournisseurs()`. Nom obligatoire ; e-mail, si présent, valide ; un fournisseur ayant des commandes se désactive, il ne se supprime pas.

**Tests :** création, nom vide refusé, e-mail invalide refusé, fournisseur conservé après désactivation.

**Page :** `public/fournisseurs.php`, réservée à `purchases.manage`.

**Commit (étudiant)** : `feat: fournisseurs`.

## Tâche 3 : commandes fournisseur (F-15, F-17, RM-04)

**Fonctions de `src/commandes.php` :**
- `creer_commande($pdo, $fournisseurId, $lignes)` : statut `commandee` ; ne modifie jamais le stock (RM-04, T-15). `$lignes` : variante et quantité, quantité positive.
- `annuler_commande($pdo, $id)` : seulement si aucune réception n'a eu lieu (statut `commandee`) ; passe à `annulee` (F-17).
- `statut_commande()` : libellé affiché.

**Tests (`tests/test_commandes.php`) :** commande de 10 : stock inchangé, statut commandée (T-15) ; annulation d'une commande sans réception ; annulation refusée après une réception.

**Page :** `public/commandes.php`, réservée à `purchases.manage`.

**Commit (étudiant)** : `feat: commandes fournisseur`.

## Tâche 4 : réceptions et journal (F-16, RM-05, RM-16)

**Fonctions de `src/receptions.php` :** `enregistrer_reception($pdo, $commandeId, $receptions, $utilisateurId)` : une transaction, `FOR UPDATE` sur la commande, quantité reçue ≤ reste à recevoir (T-17), statut `partiellement_recue` puis `receptionnee` (T-16, T-18). Reprend la logique de `public/api/purchase_receive.php` et la fait appeler par l'API.

**Journal :** une ligne `reception` par réception, et `vente` par vente (`src/ventes.php`), sans mot de passe (T-22).

**Tests (`tests/test_receptions.php`) :** réception de 4 sur 10 (T-16), réception de 11 refusée (T-17), réception du reste (T-18), commande déjà reçue refusée, journal écrit.

**Page :** `public/receptions.php` (saisie par commande) ; l'API existante est mise à jour.

**Commit (étudiant)** : `feat: réceptions fournisseur et journal des ventes et réceptions`.

## Tâche 5 : tableau de bord (F-18, F-19)

**Fonctions de `src/tableau_bord.php` :**
- `indicateurs_jour($pdo, $date)` : chiffre d'affaires TTC, nombre de ventes, panier moyen (T-21).
- `produits_vendus($pdo, $debut, $fin, $limite)` : les plus et moins vendus.
- Ruptures et surstocks : réutilise `alertes_stock()` ; le surstock est un stock supérieur au seuil maximal (`seuil_max`, facultatif).

**Tests (`tests/test_tableau_bord.php`) :** un jeu de ventes connu, calcul à la main, chiffre d'affaires et panier moyen exacts (T-21).

**Page :** `public/tableau_bord.php`, réservée à `stats.view` (responsable).

**Commit (étudiant)** : `feat: tableau de bord`.

## Tâche 6 : vérifications et documentation

- `tests/PAGES.md` : une ligne par nouvelle page ; `tests/API.md` : la réception (codes 200, 409) ;
- `README.md` : traçabilité F-02, F-03, F-14 à F-19, et les tests correspondants.

**Commit (étudiant)** : `docs: vérifications du lot 3`.

---

## Points à décider avant la tâche 1

- **Surstock (F-19)** : le cahier ne fixe pas de seuil maximal. Je propose d'utiliser le champ `seuil_max` déjà prévu dans la table `produits`, sans l'afficher dans le formulaire avant la tâche 5.
- **Dernier administrateur** : je propose de bloquer la désactivation du dernier administrateur actif, pour éviter de se retrouver sans accès.
