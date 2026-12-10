# Stockly, lot 1 (fondations) : plan simplifié

> **Pour l'exécution :** suivre les tâches dans l'ordre. Chaque tâche se termine par un commit de l'étudiant.

**Objectif :** une application où les trois rôles se connectent, où les droits sont vérifiés, où les actions sont journalisées, et qui s'installe sur une VM.

**Spec :** [2026-11-29-fondations-design.md](../specs/2026-11-29-fondations-design.md)

## Règles du lot

- PHP 8.2 ou plus, MySQL 8.0.16 ou plus, aucune bibliothèque ni framework.
- Code simple : des fonctions, des tableaux, PDO. Pas de `declare(strict_types)`, pas de variable `static`, pas de classe sauf exception, pas de types avancés.
- Chaque fichier doit pouvoir être expliqué en deux minutes, sans le regarder.
- Requêtes préparées pour toute valeur saisie ; `e()` pour tout texte affiché.
- Toutes les tables en InnoDB ; mode SQL strict à chaque connexion.
- `db()` ouvre une nouvelle connexion à chaque appel : dans une transaction, appeler `db()` une seule fois et réutiliser la même variable `$pdo`.
- Aucun mot de passe dans Git ni dans le journal.
- Interface et commentaires en français.

## Tests

- Chaque `tests/test_*.php` est un script qui lève une erreur si un contrôle échoue. `php tests/run.php` les lance tous, dans l'ordre alphabétique.
- Ils travaillent sur `boutique_test`, dont les tables sont recréées à chaque lancement.
- Les pages web sont vérifiées à la main, avec la liste de la tâche 5.

## Points de vigilance

1. Saisie vide ou tableau dans le formulaire de connexion : message « Identifiants incorrects », sans erreur (tâches 4 et 5).
2. Compte désactivé pendant une session : retour à la connexion à la requête suivante (tâches 4 et 5).
3. Base injoignable : page générique, rien de technique affiché (tâche 5).

## Fichiers

| Fichier | Rôle | Tâche |
|---|---|---|
| `.gitignore`, `config/config.example.php`, `config/config.php` | Secrets hors Git | 1 |
| `src/config.php`, `src/db.php`, `tests/outils.php`, `tests/run.php`, `tests/test_config.php` | Configuration, connexion, tests | 1 |
| `sql/schema.sql`, `sql/seed.sql`, `sql/utilisateur.example.sql`, `tests/test_schema.php` | Base de données | 2 |
| `src/journal.php`, `tests/test_journal.php` | Journal | 3 |
| `src/comptes.php`, `src/auth.php`, `bin/creer_compte.php`, `tests/test_auth.php` | Comptes et droits | 4 |
| `src/web.php`, `src/vues/entete.php`, `src/vues/pied.php`, `public/index.php`, `public/login.php`, `public/logout.php`, `tests/PAGES.md` | Pages | 5 |
| `public/api/` (fichiers déplacés), `README.md`, `tests/API.md` | API et installation | 6 |

---

## Tâche 1 : secrets, configuration, connexion, tests

**Fichiers :** `.gitignore`, `config/config.example.php`, `config/config.php` (local), `src/config.php`, `src/db.php`, `tests/outils.php`, `tests/run.php`, `tests/test_config.php`.

**Fonctions :**
- `charger_config($chemin = null)` : lit le fichier donné, sinon la variable `STOCKLY_CONFIG`, sinon `config/config.php`. Lève `RuntimeException` si le fichier manque ou si une clé manque.
- `creer_pdo($config)` : ouvre la connexion, pose le mode SQL strict.
- `db()` : connexion de l'application, `creer_pdo(charger_config())`.
- `verifier($condition, $message)`, `egal($attendu, $obtenu, $message)`, `attendre_erreur($fonction, $classe)` : outils de test.
- `base_test()` : connexion à `boutique_test` ; refuse tout nom qui ne finit pas par `_test`, crée la base si besoin.
- `recreer_base($pdo)` : supprime les tables, puis exécute `sql/schema.sql` (corrigé à la tâche 2).

**Tests (`tests/test_config.php`) :**
- une configuration absente est refusée ;
- une configuration incomplète est refusée ;
- la connexion de test est en mode strict ;
- `config/config.php` est ignoré par Git (`git check-ignore`, code de retour 0).

**Étapes :**
1. Écrire `tests/test_config.php`, puis lancer `php tests/run.php config`. Attendu : échec, fonctions absentes.
2. Écrire `src/config.php`, `src/db.php`, `tests/outils.php`, `tests/run.php`.
3. Relancer `php tests/run.php`. Attendu : `ECHEC` aucun, `1 fichier de test, 0 échec`.
4. **Commit (étudiant)** : `feat: configuration hors Git, connexion et lanceur de tests`.

## Tâche 2 : schéma, données de démonstration, utilisateur MySQL

**Fichiers :** `sql/schema.sql` (corrigé), `sql/seed.sql`, `sql/utilisateur.example.sql`, `tests/test_schema.php`.

**Ce qui change dans `schema.sql`** (tableau de la spec, section « Schéma SQL ») : `ENGINE=InnoDB` partout ; `NOT NULL` sur les `actif`, les seuils, la date et les totaux ; `CHECK` sur les prix, les coûts, les quantités et `qte_recue <= qte_commandee` ; table `paiements` (`vente_id`, `mode`, `montant`) ; suppression de `mode_paiement` dans `ventes` ; clés étrangères et index.

**Tests (`tests/test_schema.php`) :**
- toutes les tables sont en InnoDB ;
- une réception de 11 sur une commande de 10 est refusée (T-17) ;
- un prix ou une quantité négatifs sont refusés ;
- une référence produit en double est refusée (T-05) ;
- une clé étrangère inconnue est refusée (ex. `paiements.vente_id = 999`) ;
- l'administrateur a 8 permissions, le responsable 7, le vendeur 2 ;
- après `seed.sql` : 10 produits, chacun avec une variante, aucun utilisateur.

**Étapes :**
1. Écrire `test_schema.php`, lancer `php tests/run.php schema`. Attendu : échecs.
2. Corriger `schema.sql`, écrire `seed.sql` et `utilisateur.example.sql` (`GRANT SELECT, INSERT, UPDATE, DELETE ON boutique.*`).
3. Relancer. Attendu : 0 échec.
4. **Commit (étudiant)** : `feat: schéma corrigé, données de démonstration`.

## Tâche 3 : journal

**Fichiers :** `src/journal.php`, `tests/test_journal.php`.

**Fonctions :**
- `journaliser($type, $utilisateurId, $details)` : ajoute une ligne JSON (`date`, `type`, `utilisateur_id`, `ip`, `details`) dans `logs/app.log`, ou dans le fichier de la variable `STOCKLY_JOURNAL`. Ne lève jamais d'erreur : en cas de problème, `error_log`.
- `email_valide($saisie)` : retourne la saisie si c'est une adresse e-mail, sinon `null`.
- Types utilisés : `connexion_reussie`, `connexion_echec`, `deconnexion`, `acces_refuse`, `erreur`.

**Tests :** deux appels donnent deux lignes avec les cinq clés ; un détail avec un retour à la ligne reste sur une seule ligne ; `email_valide('motdepasse')` vaut `null` ; un chemin impossible n'arrête pas le programme.

**Étapes :** test d'abord (échec), puis code, puis `php tests/run.php journal` (0 échec).
**Commit (étudiant)** : `feat: journal applicatif`.

## Tâche 4 : comptes, connexion, permissions

**Fichiers :** `src/comptes.php`, `src/auth.php`, `bin/creer_compte.php`, `tests/test_auth.php`.

**Fonctions :**
- `creer_compte($pdo, $nom, $email, $role, $motDePasse)` : refuse un nom vide, un e-mail invalide ou déjà pris (sans tenir compte de la casse), un rôle inconnu, un mot de passe de moins de 8 caractères. Stocke le mot de passe haché avec `password_hash`.
- `connecter($email, $motDePasse)` : vrai ou faux. Message d'échec identique pour mauvais mot de passe, e-mail inconnu et compte désactivé. Renouvelle l'identifiant de session. Journalise.
- `utilisateur_courant()` : relit le compte en base à chaque appel ; `null` si désactivé.
- `a_permission($utilisateur, $code)` : vrai si le rôle a la permission.
- `exiger_connexion()` : redirige vers `login.php` si personne n'est connecté.
- `exiger_permission($code)` : page 403 si la permission manque.
- `deconnecter()` : vide la session.

**Tests :**
- les trois rôles se connectent ;
- mauvais mot de passe : refusé, journalisé, sans mot de passe dans le journal (T-02) ;
- compte désactivé : refusé (T-03) ;
- compte désactivé pendant la session : `utilisateur_courant()` vaut `null` ;
- le vendeur n'a ni `products.manage` ni `users.manage` (T-20) ;
- le mot de passe est haché.

**Étapes :** test d'abord (échec), puis code, puis `php tests/run.php auth` (0 échec). Écrire `bin/creer_compte.php` : pose les questions en ligne de commande, affiche l'erreur et s'arrête si `creer_compte` lève une erreur.
**Commit (étudiant)** : `feat: comptes, connexion et permissions`.

## Tâche 5 : pages web

**Fichiers :** `src/web.php`, `src/vues/entete.php`, `src/vues/pied.php`, `public/index.php`, `public/login.php`, `public/logout.php`, `tests/PAGES.md`.

**`src/web.php` :**
- `demarrer_session()` : cookie `HttpOnly` et `SameSite=Strict`, `Secure` en HTTPS, puis `session_start()`.
- `e($texte)` : `htmlspecialchars` avec UTF-8.
- `rediriger($url)`, `page_erreur($message)`.
- `jeton_csrf()` et `verifier_csrf()` : un jeton aléatoire dans la session, comparé avec `hash_equals` ; un jeton absent ou faux donne une page 403.
- Erreurs non prévues : message générique « Une erreur est survenue », détail dans le journal.

**Pages :**
- `login.php` : formulaire e-mail et mot de passe avec jeton ; succès vers `index.php`.
- `index.php` : nom et rôle de l'utilisateur ; rubriques Ventes, Produits, Stocks, Fournisseurs, Statistiques, Comptes, chacune affichée seulement si la permission existe, et « bientôt » sans lien.
- `logout.php` : accepte seulement POST avec jeton, puis renvoie à la connexion.

**Vérification :** la tâche n'a pas de test automatique. `tests/PAGES.md` liste les étapes à faire à la main, avec le résultat attendu :
1. Créer un compte par rôle avec `bin/creer_compte.php`.
2. Lancer `php -S localhost:8000 -t public`.
3. Accueil sans session : redirection vers la connexion.
4. Connexion de chaque rôle : le nom et le rôle s'affichent ; le vendeur ne voit pas « Comptes ».
5. Mauvais mot de passe, puis compte désactivé : « Identifiants incorrects ».
6. Déconnexion puis retour à l'accueil : redirection.
7. Base arrêtée ou `config/config.php` renommé : page « Une erreur est survenue », rien de technique.

**Commit (étudiant)** : `feat: connexion, accueil par rôle et déconnexion`.

## Tâche 6 : API déplacées, paiement, installation

**Fichiers :** `php/api/sales_create.php` et `php/api/purchase_receive.php` déplacés vers `public/api/` (`git mv`) ; `php/` supprimé ; `README.md` ; `tests/API.md`.

**Changements :**
- les deux API incluent `../../src/web.php` au lieu de l'ancien `bootstrap.php` ;
- dans la vente, le mode de paiement est inséré dans `paiements` (montant = total TTC), dans la même transaction.

**Vérification :** `tests/API.md` liste les appels à faire avec un outil comme `curl` ou le navigateur :
- sans connexion : 401 ;
- vendeur sur `purchase_receive.php` : 403 ;
- vendeur, vente de 3 sur un stock de 10 : 201, stock à 7, une ligne dans `paiements`, un mouvement de stock (T-09).

**README :** prérequis (WAMP ou MySQL, PHP 8.2+), création de `boutique` et de l'utilisateur, import de `schema.sql` et `seed.sql`, création de `config/config.php`, premier compte, lancement, tests, prérequis du serveur de la spec.

**Étapes :** déplacer les API, mettre à jour les inclusions, lancer `php tests/run.php` (0 échec), suivre le README sur une base vide.
**Commit (étudiant)** : `feat: API sous public/, README d'installation`.
