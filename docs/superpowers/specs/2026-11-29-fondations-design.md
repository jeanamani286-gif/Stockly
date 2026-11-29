# Stockly, lot 1 : les fondations

Conception du 29 novembre 2026. Statut : **validée par l'étudiant** le 29 novembre 2026.
Les choix marqués *(proposition)* viennent de Claude et peuvent être changés.

## Pourquoi

Stockly doit être livré le 18 décembre 2026. Le dépôt contient un squelette (schéma SQL, connexion,
API de vente et de réception) mais aucune page, des identifiants écrits dans le code et un schéma
incomplet. Ce lot pose une base saine, déployable par le référent réseau, sur laquelle les lots
suivants s'ajoutent sans tout reprendre.

## Découpage du projet *(proposition)*

| Lot | Période visée | Contenu |
|---|---|---|
| 1. Fondations | 30 nov. au 1er déc. | Structure, secrets, schéma, connexion, droits, journal |
| 2. Vente | 2 au 4 déc. | Catégories, produits, variantes, stocks, alertes, vente atomique, historique |
| 3. Gestion | 7 au 11 déc. | Comptes, fournisseurs, commandes, réceptions, tableau de bord |
| 4. Livraison | 14 au 18 déc. | Assistant (F-28), PWA, jeu de données, recette, dossier |

Chaque lot a sa propre conception courte avant d'être codé.

## Objectifs du lot 1

1. Aucun secret dans Git.
2. Un schéma SQL qui s'importe sur une base vide et applique les contraintes d'intégrité.
3. Connexion et déconnexion pour les trois rôles (F-01, T-01 à T-03).
4. Vérification des permissions côté serveur (RM-12).
5. Journal des connexions et des erreurs (début de F-23, RM-16).
6. Une installation que le référent réseau peut reproduire avec le README.

## Hors du lot 1

- Écran de gestion des comptes (F-02, F-03) : lot 3. En attendant, les comptes se créent en ligne de commande.
- Correction de la logique de vente (lot 2) et de réception (lot 3).
- Limitation des tentatives de connexion et expiration de session : non demandées.
- `python/app.py` reste tel quel, hors de la première version.

## À éviter

- Du code que l'étudiant ne peut pas expliquer à l'oral (pas de framework, pas de couche inutile).
- Une page ou une API protégée seulement par un menu masqué.
- Un mot de passe, même de démonstration, versionné.

## Contraintes

- PHP 8.2 ou plus, PDO, requêtes préparées, sessions.
- MySQL 8.0.16 ou plus (contraintes `CHECK` appliquées), le même moteur en développement et sur la
  VM. MariaDB a été écarté au choix de l'étudiant.
- Le développement fixe ces prérequis et le référent réseau s'y adapte (décision de l'étudiant, le
  29 novembre 2026).
- Développement sur Windows : base de WAMP, serveur `php -S localhost:8000 -t public`.
- Production : VM Linux, racine web sur `public/`, HTTPS.
- Interface en français, HTML et Bootstrap chargé par CDN *(proposition)*.

## Approches étudiées

| Approche | Pour | Contre |
|---|---|---|
| **A. Pages PHP, JavaScript pour la vente et la réception** (retenue) | Peu de code, explicable, rapide | Pages rechargées, deux façons d'échanger des données |
| B. API JSON partout, pages en JavaScript | Séparation nette interface/serveur | Beaucoup plus de JavaScript, erreurs gérées des deux côtés |
| Laravel | Outils prêts à l'emploi | Réécriture, hors du cahier, difficile à défendre en trois semaines |

L'étudiant a choisi A le 29 novembre 2026.

## Structure

```text
public/            seul dossier servi par le serveur web
  index.php        accueil selon les permissions
  login.php
  logout.php       POST uniquement
  api/             sales_create.php, purchase_receive.php (déplacés)
src/
  bootstrap.php    configuration, session, gestion des erreurs
  db.php           connexion PDO
  auth.php         connexion, déconnexion, permissions
  journal.php      écriture du journal
  csrf.php         jeton des formulaires
  vues/            en-tête, pied de page, page 403, page d'erreur
bin/
  creer_compte.php
config/
  config.example.php    versionné
  config.php            ignoré par Git
sql/
  schema.sql  utilisateur.example.sql  seed.sql
logs/              ignoré par Git, hors de public/
tests/
  run.php
```

L'ancien dossier `php/` disparaît. Les deux API gardent leur logique ; seuls changent les chemins
d'inclusion et, dans la vente, le paiement : le mode est écrit dans la nouvelle table `paiements`,
avec le total TTC comme montant, dans la même transaction.

## Configuration et secrets

- `config/config.php` fournit `db_host`, `db_port`, `db_name`, `db_user`, `db_pass`.
- `.gitignore` contient `config/config.php`, `logs/` et `sql/utilisateur.sql`.
- En développement seulement, un bloc `test` (base, utilisateur, mot de passe) sert au lanceur de
  tests, qui a besoin de créer et supprimer des tables. Il est absent sur la VM *(proposition)*.
- Si `config.php` manque : page d'erreur générique, cause écrite dans le journal.
- Le README est mis à jour : création des bases, import du schéma et des données, premier compte,
  lancement et tests.
- `sql/utilisateur.example.sql` crée un utilisateur MySQL limité à `SELECT, INSERT, UPDATE, DELETE`
  sur la base, avec un mot de passe à remplacer.

## Schéma SQL

`schema.sql` ne crée plus la base et ne contient plus `USE` : le même fichier sert à `boutique` et à
`boutique_test`. Changements :

| Table | Changement | Règle |
|---|---|---|
| `paiements` (nouvelle) | `id`, `vente_id`, `mode`, `montant >= 0`, clé étrangère | RM-02 |
| `ventes` | Suppression de `mode_paiement` ; totaux `NOT NULL` ; index sur `date_vente` | RM-02 |
| `lignes_vente` | Index sur `variante_id` ; prix et coût `>= 0` | RM-06 |
| `lignes_commande` | `qte_commandee > 0`, `0 <= qte_recue <= qte_commandee`, coût `>= 0` | RM-05 |
| `receptions` | `qte_recue > 0` ; clés étrangères vers la ligne et l'utilisateur | RM-05 |
| `mouvements_stock` | Clé étrangère vers l'utilisateur | Traçabilité |
| `utilisateurs`, `produits`, `variantes` | `actif` `NOT NULL` ; seuils `>= 0` | RM-03, RM-09 |

Chaque table déclare `ENGINE=InnoDB` et la connexion PHP impose le mode SQL strict : le MySQL de
WAMP crée du MyISAM par défaut, sans transactions ni clés étrangères, avec un mode SQL vide
(constaté le 29 novembre 2026).

Les rôles et permissions existants sont conservés. `seed.sql` ajoute des catégories, une dizaine de
produits avec leurs variantes et un fournisseur, sans compte utilisateur. Ventes et commandes
fictives seront ajoutées aux lots 2 et 3.

## Comptes

`php bin/creer_compte.php` demande nom, e-mail, rôle et mot de passe (8 caractères minimum), puis
enregistre le mot de passe haché avec `password_hash`. Un e-mail déjà utilisé est refusé.

## Connexion et droits

- Formulaire e-mail et mot de passe, protégé par un jeton CSRF.
- Mauvais mot de passe, e-mail inconnu ou compte désactivé : même message
  « Identifiants incorrects ».
- Succès : l'identifiant de session est renouvelé, la session ne garde que l'identifiant utilisateur.
- À chaque requête, le compte, son état et son rôle sont relus en base : une désactivation prend
  effet immédiatement.
- Les permissions viennent uniquement du rôle (F-03 ne prévoit pas ici de permission par compte,
  *(proposition)*).
- Pages : non connecté, redirection vers la connexion ; sans permission, page 403.
- API : non connecté, JSON 401 ; sans permission, JSON 403.
- Cookie de session `HttpOnly`, `SameSite=Strict`, et `Secure` quand la requête est en HTTPS.
- L'accueil affiche le nom, le rôle et les rubriques permises. Les rubriques pas encore construites
  apparaissent sans lien, avec la mention « bientôt ».

## Journal et erreurs

- Fichier `logs/app.log`, une ligne JSON par événement : date, type, utilisateur, adresse IP, détail.
  Un fichier reste lisible quand la base est en panne et le référent réseau peut le faire tourner et
  le sauvegarder *(proposition)*.
- Types du lot 1 : connexion réussie, échec (avec l'e-mail saisi), déconnexion, accès refusé, erreur.
- Jamais de mot de passe, même saisi à la place de l'e-mail : la valeur saisie n'est écrite que si
  elle a la forme d'une adresse e-mail.
- Erreur non prévue : message générique à l'utilisateur (JSON 500 pour une API), détail dans le
  journal.
- Si le journal ne peut pas être écrit, la requête continue et l'incident va dans le journal PHP.

## Vérification

`php tests/run.php`, sans dépendance externe *(proposition)*, recrée les tables de `boutique_test`
et contrôle :

| Contrôle | Test du cahier |
|---|---|
| Connexion réussie pour chaque rôle | T-01 |
| Mauvais mot de passe refusé et journalisé, sans mot de passe dans le journal | T-02, T-22 (en partie) |
| Compte désactivé refusé | T-03 |
| Vendeur sans `products.manage` ni `users.manage` | T-20 (fonction ; pages aux lots 2 et 3) |
| La base refuse une quantité reçue supérieure à la quantité commandée | T-17 (contrainte) |

Le lanceur refuse de travailler sur une base dont le nom ne finit pas par `_test`.
En plus, un parcours manuel dans le navigateur : connexion des trois rôles, déconnexion, accès à
l'accueil sans session.

## Prérequis pour le référent réseau

- VM Ubuntu Server 24.04 LTS *(proposition : MySQL 8.0 et PHP 8.3 sont dans ses dépôts)* avec
  Apache, PHP 8.2 ou plus avec `pdo_mysql` et `mbstring`, MySQL 8.0.16 ou plus.
- HTTPS, avec redirection depuis HTTP.
- Racine web sur `public/` ; aucun autre dossier n'est servi.
- `logs/` accessible en écriture au serveur web.
- `config/config.php` créé directement sur la VM ; base accessible seulement depuis la VM, avec
  l'utilisateur aux droits limités.
- Accès à Internet pour les postes clients (Bootstrap chargé par CDN).

## Laissé au développement

Nom des fonctions, mise en page Bootstrap et rédaction des messages.

## Question ouverte, sans effet sur ce lot

F-28 (assistant) est marqué obligatoire alors que le cahier classe l'assistant en extension.
À trancher avec l'enseignant avant le lot 4.
