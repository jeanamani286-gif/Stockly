# Stockly

> Application web de gestion commerciale pour boutique généraliste : produits, stocks, ventes, fournisseurs, utilisateurs et tableau de bord.

Projet transversal, EPSI Bachelor 2 (Licence 2 Informatique). Côté développement : application, base de données et tests.


## Objectifs

- Centraliser la gestion des produits, des stocks, des ventes et des fournisseurs.
- Éviter les ruptures de stock et les surstockages.
- Suivre les performances commerciales et les marges.
- Gérer les utilisateurs selon leur rôle.

Le MVP reste volontairement limité pour être livrable en quatre semaines. Les fonctionnalités d'intelligence artificielle (prévisions, recommandations, assistant) sont traitées en extension.

## Périmètre

- Une seule boutique. La gestion multi-boutiques est exclue.
- Produits physiques uniquement.
- Pas de retours ni de remboursements dans cette version.
- Application responsive pour ordinateur, tablette et mobile (PWA).

## Acteurs et rôles

Trois rôles hiérarchisés : Administrateur > Responsable > Vendeur. Les permissions sont contrôlées côté serveur.

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Administrateur | Comptes, rôles, paramètres | Toutes, dont `users.manage` |
| Responsable | Produits, stocks, approvisionnements, statistiques | Toutes sauf `users.manage` |
| Vendeur | Enregistrer des ventes, consulter ses propres ventes | `sales.create`, `sales.view` (limité à ses ventes) |

## Fonctionnalités

Priorités : **M** obligatoire, **S** souhaitable, **C** bonus.

| ID | Fonctionnalité | Rôle | Priorité |
|---|---|---|---|
| F-01 | Se connecter et se déconnecter | Tous | M |
| F-02 | Créer, modifier, activer et désactiver un compte | Admin | M |
| F-03 | Associer un rôle et des permissions à un compte | Admin | M |
| F-04 | Gérer les catégories | Resp. | M |
| F-05 | Créer, modifier, désactiver et rechercher un produit | Resp. | M |
| F-06 | Gérer les variantes avec stock distinct | Resp. | M |
| F-07 | Saisir référence unique, prix d'achat, prix de vente, seuil minimal | Resp. | M |
| F-08 | Consulter le stock et l'historique des mouvements | Resp. | M |
| F-09 | Ajuster le stock avec un motif | Resp. | M |
| F-10 | Alertes de rupture et de stock faible | Resp. | M |
| F-11 | Créer une vente avec plusieurs lignes | Vendeur | M |
| F-12 | Valider une vente : contrôle du stock, paiement, déduction atomique | Vendeur | M |
| F-13 | Consulter et rechercher l'historique des ventes | Vendeur, Resp. | M |
| F-14 | Gérer les fournisseurs | Resp. | M |
| F-15 | Créer une commande fournisseur et suivre ses statuts | Resp. | M |
| F-16 | Enregistrer une réception partielle ou totale | Resp. | M |
| F-17 | Annuler une commande | Resp. | M |
| F-18 | Tableau de bord : chiffre d'affaires jour et mois, nombre de ventes, panier moyen | Resp. | M |
| F-19 | Produits les plus et moins vendus, ruptures, surstocks | Resp. | M |
| F-20 | Marge estimée | Resp. | S |
| F-21 | Comparer deux périodes | Resp. | C |
| F-22 | Exporter un rapport commercial simple (CSV) | Resp. | C |
| F-23 | Journal : connexions, ventes, réceptions, erreurs | Système | M |
| F-24 | Application installable sur mobile (PWA) | Tous | S |
| F-25 | Prévision des ventes, étiquetée ESTIMATION | Resp. | C |
| F-26 | Détecter les produits à faible rotation | Resp. | C |
| F-27 | Recommander une quantité de réapprovisionnement | Resp. | C |
| F-28 | Assistant conversationnel (intentions simples, requêtes prédéfinies) | Resp. | M |

## Règles métier

| ID | Règle | Fonctionnalités |
|---|---|---|
| RM-01 | La référence d'un produit est unique ; un prix ne peut pas être négatif | F-05, F-07 |
| RM-02 | Une vente et la déduction du stock forment une seule transaction : tout ou rien (`BEGIN`, verrou `FOR UPDATE`, `COMMIT` ou `ROLLBACK`). Le stock demandé est cumulé par variante | F-12 |
| RM-03 | Le stock ne peut jamais devenir négatif | F-09, F-12 |
| RM-04 | Une commande fournisseur non réceptionnée ne modifie pas le stock | F-15 |
| RM-05 | Seules les quantités reçues augmentent le stock ; la quantité reçue ne dépasse pas la quantité commandée | F-16 |
| RM-06 | Le prix de vente, le coût et le taux de taxe sont figés sur chaque ligne de vente | F-12, F-20 |
| RM-07 | Un vendeur ne voit que ses propres ventes | F-13 |
| RM-08 | Une vente applique un seul taux de taxe | F-11, F-12 |
| RM-09 | Seul l'administrateur crée les comptes ; un compte se désactive, il ne se supprime pas | F-02 |
| RM-10 | Pas de retours ni de remboursements dans cette version | F-13 |
| RM-11 | Un produit ayant un historique se désactive, il ne se supprime pas | F-05 |
| RM-12 | Les permissions sont vérifiées côté serveur à chaque opération sensible | Toutes |
| RM-13 | Une prévision est toujours étiquetée ESTIMATION | F-25 |
| RM-14 | Une recommandation ne déclenche jamais un achat ; le responsable valide | F-27 |
| RM-15 | La marge commerciale n'est pas le bénéfice net | F-20 |
| RM-16 | Connexions, ventes, réceptions et erreurs sont journalisées, sans mot de passe | F-23 |

Le paiement est enregistré dans la table `paiements(id, vente_id, mode, montant)`, dans la même transaction que la vente (RM-02).

## Architecture et technologies

Architecture en trois couches : navigateur, backend PHP, base MySQL.

| Couche | Technologies |
|---|---|
| Interface | HTML, CSS, Bootstrap, JavaScript |
| Backend | PHP (PDO, requêtes préparées, sessions) |
| Données | MySQL 8.0.16 ou plus |
| Développement | WAMP, Git |

Python et Flask (API d'analyse sur `127.0.0.1:5000`) sont une extension pour F-25 à F-27. Ils ne sont pas dans le MVP.

Exigences non fonctionnelles :

- **Sécurité** : mots de passe hachés, sessions `httponly` et `SameSite`, validation côté serveur.
- **Secrets** : identifiants hors Git, dans `config/config.php` (modèle fourni : `config/config.example.php`).
- **Intégrité** : transactions SQL, contraintes `CHECK` et clés étrangères, index sur `ventes(date_vente)` et `lignes_vente(variante_id)`.
- **Performance** : réponse sous 2 secondes pour les opérations courantes (à mesurer).
- **Journaux** : journal applicatif dans `logs/app.log`.

## Installation sur un PC Windows (développement)

Prérequis : Git, WAMP (MySQL 8.0.16 ou plus, démarré) et PHP 8.2 ou plus en ligne de commande, avec
`pdo_mysql` et `mbstring`.

Les commandes sont à lancer dans PowerShell. Le chemin de `mysql.exe` dépend de la version de MySQL
installée. Si `root` a un mot de passe, ajouter `-p` après `-u root`.

**1. Récupérer le projet**

```powershell
git clone <url-du-depot> stockly
cd stockly
```

**2. Créer la base et importer le schéma et les données de démonstration** (une seule fois)

```powershell
$mysql = "C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe"
& $mysql -u root -e "CREATE DATABASE boutique CHARACTER SET utf8mb4"
& $mysql -u root --default-character-set=utf8mb4 boutique -e "source sql/schema.sql"
& $mysql -u root --default-character-set=utf8mb4 boutique -e "source sql/seed.sql"
```

**3. Créer l'utilisateur MySQL de l'application**

```powershell
Copy-Item sql/utilisateur.example.sql sql/utilisateur.sql
```

Dans `sql/utilisateur.sql`, remplacer `CHANGE_MOI` par un mot de passe, puis :

```powershell
& $mysql -u root -e "source sql/utilisateur.sql"
```

**4. Configurer l'application**

```powershell
Copy-Item config/config.example.php config/config.php
```

Dans `config/config.php`, mettre le même mot de passe dans `db_pass`.

Ne jamais écrire de mot de passe dans les fichiers `.example` : eux seuls sont envoyés sur GitHub.

**5. Créer le premier compte, puis lancer le site**

```powershell
php bin/creer_compte.php
```

```powershell
php -S localhost:8000 -t public
```

Le site est sur http://localhost:8000.

## Tests

Les tests automatiques utilisent la base `boutique_test`, créée au besoin, dont les tables sont
supprimées à chaque lancement. Ajouter le bloc `test` dans `config/config.php` (voir le modèle),
puis :

```powershell
php tests/run.php
```

Les pages se vérifient à la main avec [tests/PAGES.md](tests/PAGES.md), les API avec
[tests/API.md](tests/API.md).

### Cahier de recette

Le cahier de recette compte 28 tests. Chacun est joué sur un jeu de données fictives (une dizaine de produits, trois comptes, quelques ventes et une commande).

<details>
<summary>Voir les 28 tests</summary>

| ID | Exig. | Étant donné | Quand | Alors |
|---|---|---|---|---|
| T-01 | F-01 | Un compte actif avec le bon mot de passe | Il se connecte | Il arrive sur son écran d'accueil selon son rôle |
| T-02 | F-01, F-23 | Un compte actif | Il saisit un mauvais mot de passe | Connexion refusée, message générique, échec journalisé |
| T-03 | F-02, RM-09 | Un compte désactivé | Il tente de se connecter | Connexion refusée |
| T-04 | F-02, F-03 | Un administrateur connecté | Il crée un compte Vendeur | Le vendeur n'accède qu'à la vente et à ses ventes |
| T-05 | F-05, RM-01 | Un produit REF-001 existe | On crée un autre produit REF-001 | Création refusée |
| T-06 | F-07, RM-01 | Le formulaire produit | On saisit un prix négatif | Enregistrement refusé |
| T-07 | F-05 | Un produit vient d'être créé | On le recherche par son nom | Il apparaît dans le catalogue |
| T-08 | F-06 | Un produit avec deux variantes de stock 5 et 5 | On vend 2 unités de la première | Stock 3 et 5 |
| T-09 | F-12, RM-02 | Une variante au stock de 10 | Un vendeur valide une vente de 3 | Vente et paiement créés, stock à 7, mouvement enregistré |
| T-10 | F-12, RM-03 | Une variante au stock de 2 | On valide une vente de 3 | Validation refusée, stock inchangé |
| T-11 | F-12, RM-02 | Une variante au stock de 3 | Deux lignes de 2 pour la même variante | Validation refusée (cumul 4 > 3), stock inchangé |
| T-12 | F-12, RM-02 | Une vente valide | Le paiement échoue (erreur simulée) | ROLLBACK complet, stock inchangé |
| T-13 | F-12, RM-06 | Une vente au prix de 10 € | Le prix du produit passe à 12 € | L'historique affiche toujours 10 € |
| T-14 | F-09, RM-03 | Une variante au stock de 4 | On ajuste de -6 avec un motif | Ajustement refusé |
| T-15 | F-15, RM-04 | Un stock de 10 | On crée une commande de 10 unités | Stock toujours à 10, statut Commandée |
| T-16 | F-16, RM-05 | Une commande de 10 unités | On réceptionne 4 | Stock +4, statut Partiellement reçue, reste 6 |
| T-17 | F-16, RM-05 | Une commande de 10 unités | On saisit une réception de 11 | Réception refusée |
| T-18 | F-16 | Une commande partiellement reçue (reste 6) | On réceptionne 6 | Statut Réceptionnée, stock +6 |
| T-19 | F-13, RM-07 | Deux vendeurs ont chacun des ventes | Le vendeur A ouvre l'historique | Il ne voit que ses ventes |
| T-20 | RM-12 | Un vendeur connecté | Il ouvre la gestion des produits ou des comptes | Accès refusé (403) |
| T-21 | F-18 | Un jeu de ventes connu | Le responsable ouvre le tableau de bord | Indicateurs égaux aux valeurs calculées à la main |
| T-22 | F-23, RM-16 | Une connexion, une vente et une réception | On lit le journal | Les trois événements figurent, sans mot de passe |
| T-23 | F-10 | Un stock au seuil ou en dessous | Le responsable ouvre les alertes | La variante est signalée |
| T-24 | F-24 | L'application servie en HTTPS | On l'ouvre sur un téléphone | L'installation sur l'écran d'accueil est proposée |
| T-25 | F-25, RM-13 | Un historique de ventes suffisant | On affiche une prévision | Elle porte l'étiquette ESTIMATION |
| T-26 | F-28 | L'assistant disponible | Question sans données associées | Il indique sa limite au lieu d'inventer |
| T-27 | Infra | La VM en ligne | On ouvre l'adresse en HTTP | Redirection vers HTTPS, certificat valide |
| T-28 | Infra | Une sauvegarde existe | On la restaure sur une base vide | Les données sont retrouvées à l'identique |

</details>

## Traçabilité

Chaque fonctionnalité est reliée à ses règles, ses tests, son code et son état. Le détail des tests du cahier est dans [tests/RECETTE.md](tests/RECETTE.md).

| Exig. | Règles | Tests | Code | État |
|---|---|---|---|---|
| F-01 | RM-12, RM-16 | T-01, T-02 | `src/auth.php`, `public/login.php`, `public/connexion.php` | Livré |
| F-02 | RM-09, RM-12 | T-03, T-04 | `src/comptes.php`, `src/comptes_gestion.php`, `public/comptes.php` | Livré |
| F-03 | RM-12 | T-04, T-20 | `exiger_permission()`, tables `roles` et `permissions`, `public/comptes.php` | Livré (droits par rôle, pas par compte) |
| F-04 | — | Tests automatiques (`test_produits`) | `creer_categorie()`, `public/categories.php` | Livré |
| F-05 | RM-01, RM-11 | T-05, T-07 | `src/produits.php`, `public/produits.php`, `public/produit.php` | Livré |
| F-06 | — | T-08 | `ajouter_variante()`, `public/produit.php` | Livré |
| F-07 | RM-01 | T-06 | `verifier_produit()` | Livré |
| F-08 | RM-03 | T-14 | `src/stock.php`, `public/stock.php` | Livré |
| F-09 | RM-03 | T-14 | `ajuster_stock()`, `public/stock.php` | Livré |
| F-10 | — | T-23 | `alertes_stock()`, `public/stock.php` | Livré |
| F-11 | RM-08 | T-09 | `public/ventes.php`, `public/js/vente.js` | Livré |
| F-12 | RM-02, RM-03, RM-06, RM-08 | T-09 à T-13 | `src/ventes.php`, `public/api/sales_create.php`, tables `ventes`, `lignes_vente`, `paiements` | Livré |
| F-13 | RM-07 | T-19 | `lister_ventes()`, `public/ventes_historique.php` | Livré |
| F-14 | — | Tests automatiques (`test_fournisseurs`) | `src/fournisseurs.php`, `public/fournisseurs.php` | Livré (pas de désactivation) |
| F-15 | RM-04 | T-15 | `src/commandes.php`, `public/commandes.php` | Livré |
| F-16 | RM-05 | T-16, T-17, T-18 | `src/receptions.php`, `public/receptions.php`, `public/api/purchase_receive.php` | Livré |
| F-17 | RM-04 | Tests automatiques (`test_commandes`) | `annuler_commande()`, `public/commandes.php` | Livré |
| F-18 | — | T-21 | `src/tableau_bord.php`, `public/tableau_bord.php` | Livré |
| F-19 | — | Tests automatiques (`test_tableau_bord`) | `produits_vendus()`, `lister_surstocks()`, `alertes_stock()` | Livré (ruptures, plus et moins vendus, surstocks) |
| F-20 | RM-15 | — | — | Non livré |
| F-21 | — | — | — | Non livré (bonus) |
| F-22 | — | — | — | Non livré (bonus) |
| F-23 | RM-16 | T-02, T-22 | `src/journal.php`, écrit aussi par `src/ventes.php` et `src/receptions.php` | Livré |
| F-24 | — | T-24 | `public/manifest.webmanifest`, `public/sw.js`, `src/vues/entete.php` | Livré ; installation sur téléphone à vérifier |
| F-25 | RM-13 | T-25 | — | Hors MVP (extension) |
| F-26 | — | — | — | Hors MVP (extension) |
| F-27 | RM-14 | — | — | Hors MVP (extension) |
| F-28 | — | T-26 | `src/assistant.php`, `public/assistant.php` | Livré (questions prédéfinies, sans modèle de langage) |

Les tests T-27 (HTTPS en ligne) et T-28 (sauvegarde restaurée) se jouent sur la VM et ne sont pas encore faits.

## Limites connues et suite

- **Non livré** : marge estimée (F-20), comparaison de périodes et export CSV (F-21, F-22, bonus), prévisions, recommandations et détection des produits à faible rotation (F-25 à F-27, extension).
- **Fournisseurs** : pas de désactivation, car elle demanderait une colonne `actif` dans la table.
- **Surstocks** : le seuil maximal (`seuil_max`) existe en base, mais il n'est pas encore saisissable dans l'interface des produits.
- **Permissions** : la permission `stock.manage` est prévue au schéma, mais les pages de stock utilisent `products.manage`. À harmoniser.
- **Sécurité** : pas de limitation des tentatives de connexion, pas d'expiration de session (hors lot 1). Les API de vente et de réception n'ont pas de jeton CSRF : elles reposent sur le cookie `SameSite=Strict`.
- **À vérifier** : installation sur téléphone (T-24), type MIME du manifest sur le serveur (`application/manifest+json`).
- **À décider avec l'enseignant** : l'assistant (F-28) est marqué obligatoire dans la liste des fonctionnalités, mais classé en extension dans l'architecture.

La conception et les plans de chaque lot sont dans `docs/superpowers/`.
