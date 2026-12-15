# Stockly

> Application web de gestion commerciale pour boutique généraliste : produits, stocks, ventes, fournisseurs, utilisateurs, tableau de bord et assistant intelligent local.

Projet transversal — EPSI Bachelor 2 (Licence 2 Informatique). Côté développement : application, base de données, intelligence artificielle et tests.

## Objectifs

- Centraliser la gestion commerciale d'une boutique.
- Limiter les ruptures et les surstocks grâce aux seuils d'alerte.
- Suivre les ventes, les performances commerciales et les marges brutes.
- Sécuriser les accès selon le rôle de chaque utilisateur.
- Aider les responsables à prendre des décisions grâce à une IA générative, Stockly AI.

Le MVP initial était prévu sur quatre semaines. Le projet a évolué avec la gestion des approvisionnements et l'intégration d'un assistant génératif local, qui remplace l'ancien assistant à requêtes prédéfinies.

## Périmètre

- Une seule boutique ; gestion multi-boutiques exclue.
- Produits physiques uniquement.
- Pas de retours ni de remboursements dans cette version.
- Interface web responsive ; validation sur tablette et mobile à compléter. L'installation PWA n'est pas confirmée dans l'architecture actuelle.
- IA locale d'aide à la décision, sans exécution autonome d'achats ni modification des données métier.

## Acteurs et rôles

Les autorisations sont contrôlées côté serveur. Les rôles sont définis dans `utilisateurs.role` (`vendeur`, `responsable`, `admin`), et non par des tables de permissions individuelles.

| Fonction                   | Vendeur    | Responsable       | Administrateur    |
| -------------------------- | ---------- | ----------------- | ----------------- |
| Tableau de bord            | Ses ventes | Toutes les ventes | Toutes les ventes |
| Enregistrement d'une vente | Oui        | Oui               | Oui               |
| Historique des ventes      | Ses ventes | Toutes            | Toutes            |
| Produits et stocks         | Non        | Oui               | Oui               |
| Fournisseurs et commandes  | Non        | Oui               | Oui               |
| Stockly AI                 | Non        | Oui               | Oui               |
| Gestion des comptes        | Non        | Non               | Oui               |
| Journal applicatif         | Non        | Non               | Oui               |

Le portail principal est accessible à `http://localhost:8000/` et le portail administrateur à `http://localhost:8000/admin/`. Les conversations IA sont associées au compte connecté, indépendamment du rôle.

## Fonctionnalités et traçabilité

Priorités historiques : **M** obligatoire, **S** souhaitable, **C** bonus. Les identifiants initiaux sont conservés pour faciliter le suivi pédagogique. « Présent » désigne une fonctionnalité observée dans le code ou les échanges de développement, sans certification de recette complète. « À vérifier » signifie que son implémentation actuelle ou sa validation n'est pas suffisamment documentée.

| ID   | Fonctionnalité                                                                        | Rôle                  | Priorité | État actuel                                               | Code principal / tests                                                       |
| ---- | ------------------------------------------------------------------------------------- | --------------------- | -------- | --------------------------------------------------------- | ---------------------------------------------------------------------------- |
| F-01 | Connexion et déconnexion                                                              | Tous                  | M        | Présent                                                   | `actions/connexion.php`, `actions/deconnexion.php` ; T-01 à T-03             |
| F-02 | Création, modification, activation, désactivation et suppression encadrée des comptes | Admin                 | M        | Gestion présente ; suppression et modification à vérifier | `actions/utilisateurs.php`, `activation.php`, `suppression.php` ; T-04, T-29 |
| F-03 | Attribution d'un rôle                                                                 | Admin                 | M        | Présent ; droits fixes par rôle                           | `includes/auth.php` ; T-04, T-20                                             |
| F-04 | Gestion des catégories                                                                | Resp./Admin           | M        | Table présente ; interface à vérifier                     | `categories` ; T-30                                                          |
| F-05 | Création, modification, désactivation et recherche de produits                        | Resp./Admin           | M        | Gestion des stocks présente ; CRUD complet à vérifier     | `pages/stocks.php` ; T-05, T-07                                              |
| F-06 | Variantes avec stocks distincts                                                       | Resp./Admin           | M        | Présent                                                   | `variantes`, `actions/ventes.php` ; T-08                                     |
| F-07 | Référence, prix d'achat, prix de vente, seuils min/max                                | Resp./Admin           | M        | Champs présents ; validation et édition à vérifier        | `variantes` ; T-06, T-23                                                     |
| F-08 | Consultation du stock et des mouvements                                               | Resp./Admin           | M        | Présent ; affichage complet à vérifier                    | `pages/stocks.php`, `mouvements`                                             |
| F-09 | Ajustement motivé du stock                                                            | Resp./Admin           | M        | Présent                                                   | `actions/stocks.php` ; T-14                                                  |
| F-10 | Alertes rupture, stock faible et surstock                                             | Resp./Admin           | M        | Présent                                                   | `pages/dashboard.php` ; T-23                                                 |
| F-11 | Vente avec plusieurs lignes                                                           | Tous                  | M        | Présent                                                   | `pages/ventes.php` ; T-09                                                    |
| F-12 | Validation atomique, paiement et déduction du stock                                   | Tous                  | M        | Présent                                                   | `actions/ventes.php` ; T-09 à T-13                                           |
| F-13 | Historique des ventes selon le rôle                                                   | Tous                  | M        | Présent ; recherche à vérifier                            | `pages/historique.php` ; T-19                                                |
| F-14 | Gestion des fournisseurs et association aux variantes                                 | Resp./Admin           | M        | Présent ; recette à compléter                             | `pages/fournisseurs.php`, `actions/fournisseurs.php`                         |
| F-15 | Commandes fournisseurs et statuts                                                     | Resp./Admin           | M        | Module présent ; recette à compléter                      | `actions/commandes.php` ; T-15                                               |
| F-16 | Réception partielle ou totale                                                         | Resp./Admin           | M        | À vérifier                                                | `actions/commandes.php` ; T-16 à T-18                                        |
| F-17 | Annulation de commande                                                                | Resp./Admin           | M        | À vérifier                                                | `actions/commandes.php` ; T-31                                               |
| F-18 | CA jour/mois/global, nombre de ventes, panier moyen                                   | Tous, selon périmètre | M        | Présent                                                   | `pages/dashboard.php` ; T-21                                                 |
| F-19 | Produits les plus/moins vendus, ruptures et surstocks                                 | Resp./Admin           | M        | Alertes présentes ; classements à vérifier                | `pages/dashboard.php`, `includes/ai_context.php`                             |
| F-20 | Analyse de marge brute                                                                | Resp./Admin           | S        | Données de coût présentes ; analyse IA à valider          | `lignes_vente`, `includes/ai_context.php`                                    |
| F-21 | Comparaison de périodes                                                               | Resp./Admin           | C        | À développer / vérifier                                   | —                                                                            |
| F-22 | Export de rapports CSV/PDF                                                            | Resp./Admin           | C        | Prévu                                                     | —                                                                            |
| F-23 | Journal applicatif                                                                    | Admin                 | M        | Présent ; couverture des événements à vérifier            | `pages/journal.php`, `journal` ; T-22                                        |
| F-24 | Installation PWA                                                                      | Tous                  | S        | Non confirmée                                             | T-24                                                                         |
| F-25 | Prévisions chiffrées étiquetées ESTIMATION                                            | Resp./Admin           | C        | Prévu ; pas de moteur prédictif validé                    | T-25                                                                         |
| F-26 | Détection de faible rotation                                                          | Resp./Admin           | C        | À approfondir                                             | —                                                                            |
| F-27 | Recommandations de réapprovisionnement                                                | Resp./Admin           | C        | Conseils IA présents ; quantités optimales non validées   | `includes/ai_context.php` ; T-32                                             |
| F-28 | Assistant génératif local en français                                                 | Resp./Admin           | M        | Opérationnel, testé                                       | `actions/assistant.php`, `includes/ai.php` ; T-26, T-33                      |
| F-29 | Mémoire et sauvegarde des échanges IA                                                 | Resp./Admin           | S        | Tests réussis                                             | `includes/ai_history.php` ; T-34                                             |
| F-30 | Historique latéral, reprise, renommage et suppression des discussions                 | Resp./Admin           | S        | Interface présente ; recette complète en cours            | `pages/assistant.php`, `actions/conversations.php` ; T-35 à T-40             |
| F-31 | Réponse progressive et arrêt de génération                                            | Resp./Admin           | C        | Prévu                                                     | —                                                                            |

## Règles métier

| ID    | Règle                                                                                                                                                                              | Fonctionnalités |
| ----- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------- |
| RM-01 | Référence unique par variante ; prix non négatifs (contraintes à vérifier).                                                                                                        | F-05, F-07      |
| RM-02 | Vente, lignes, paiement, déduction du stock et mouvements dans une transaction atomique ; verrouillage `FOR UPDATE`, `COMMIT` ou `ROLLBACK`.                                       | F-12            |
| RM-03 | Le stock ne doit jamais devenir négatif.                                                                                                                                           | F-09, F-12      |
| RM-04 | Une commande non réceptionnée ne modifie pas le stock.                                                                                                                             | F-15, F-17      |
| RM-05 | Seules les quantités reçues augmentent le stock ; elles ne dépassent pas la quantité commandée.                                                                                    | F-16            |
| RM-06 | Prix de vente et coût unitaire sont conservés sur les lignes de vente.                                                                                                             | F-12, F-20      |
| RM-07 | Un vendeur ne consulte que ses propres ventes.                                                                                                                                     | F-13, F-18      |
| RM-08 | Paiement enregistré par carte ou espèces dans la transaction de vente. Aucun calcul de TVA distinct n'est confirmé dans le schéma actuel.                                          | F-12            |
| RM-09 | Seul l'administrateur gère les comptes ; privilégier la désactivation pour préserver l'historique. Toute suppression doit être contrôlée et ne pas compromettre les données liées. | F-02            |
| RM-10 | Pas de retours ni de remboursements.                                                                                                                                               | F-13            |
| RM-11 | Préserver l'historique des produits ; privilégier la désactivation des produits liés à des ventes.                                                                                 | F-05            |
| RM-12 | Vérifier les autorisations côté serveur et le jeton CSRF pour les actions POST.                                                                                                    | Toutes          |
| RM-13 | Une prévision doit être distinguée d'un résultat réel et étiquetée ESTIMATION.                                                                                                     | F-25            |
| RM-14 | Une recommandation IA ne déclenche jamais une commande ; validation humaine obligatoire.                                                                                           | F-27, F-28      |
| RM-15 | La marge brute n'est pas le bénéfice net.                                                                                                                                          | F-20            |
| RM-16 | Journaliser les événements sensibles sans enregistrer les mots de passe.                                                                                                           | F-23            |
| RM-17 | Rupture : stock = 0 ; stock faible : 0 < stock ≤ seuil minimum ; surstock : stock > seuil maximum ; sinon stock normal.                                                            | F-10, F-28      |
| RM-18 | Les données métier actualisées priment sur les anciennes réponses IA ; les informations manquantes doivent être signalées.                                                         | F-28, F-29      |
| RM-19 | Seul le propriétaire d'une conversation peut la consulter, la poursuivre, la renommer ou la supprimer.                                                                             | F-29, F-30      |
| RM-20 | La question et la réponse sont sauvegardées ensemble après génération réussie ; redirection HTTP 303 après enregistrement.                                                         | F-29, F-30      |

Les règles de réception, de suppression et les contraintes SQL doivent être vérifiées sur la version finale avant validation de la recette.

## Architecture et technologies

| Couche                    | Technologies                            |
| ------------------------- | --------------------------------------- |
| Interface                 | HTML5, CSS, JavaScript                  |
| Backend                   | PHP, PDO, sessions, requêtes préparées  |
| Données                   | MySQL, InnoDB, utf8mb4                  |
| Intelligence artificielle | Ollama, Qwen3 8B, API HTTP locale       |
| Développement             | Windows, WAMP, phpMyAdmin, VS Code, Git |

L'architecture actuelle ne nécessite ni Python, ni Flask, ni clé d'API Gemini pour Stockly AI. Le navigateur communique avec PHP ; PHP interroge MySQL et le service Ollama local.

## Base de données

Nom : `stockly`. Les 13 tables métier ont été converties en InnoDB ; deux tables supplémentaires assurent la persistance des conversations IA.

| Table                    | Utilité                                                        |
| ------------------------ | -------------------------------------------------------------- |
| `utilisateurs`           | Comptes, identifiants, mots de passe hachés, rôles, activation |
| `categories`             | Catégories de produits                                         |
| `produits`               | Catalogue et état actif                                        |
| `variantes`              | Références, stocks, prix et seuils                             |
| `ventes`                 | En-têtes de ventes et totaux                                   |
| `lignes_vente`           | Quantités, prix et coûts unitaires historiques                 |
| `paiements`              | Mode et montant du paiement                                    |
| `mouvements`             | Variations de stock, motifs et dates                           |
| `fournisseurs`           | Coordonnées, spécialités, délais et état actif                 |
| `fournisseurs_variantes` | Association fournisseur-variante et prix d'achat               |
| `commandes`              | Commandes fournisseurs et statuts                              |
| `lignes_commande`        | Quantités commandées, reçues et prix d'achat                   |
| `journal`                | Événements applicatifs                                         |
| `ai_conversations`       | Discussions et propriétaire                                    |
| `ai_messages`            | Questions et réponses associées à une discussion               |

Les statuts des commandes sont `commandee`, `partielle`, `recue`, `annulee`. Les seuils de stock sont propres à chaque variante (valeurs par défaut observées : 5 et 80).

La conversion en InnoDB ne recrée pas automatiquement les clés étrangères manquantes : contrôler les contraintes, index et relations dans phpMyAdmin avant livraison.

## Stockly AI

Il dispose d'une page dédiée (`?page=assistant`), réservée aux responsables et administrateurs.

### Fonctionnement

1. PHP valide la session, le rôle, le jeton CSRF et la question (1 000 caractères maximum).
2. `includes/ai_context.php` prépare les données métier via des requêtes SQL contrôlées.
3. `includes/ai_history.php` récupère les échanges récents de la conversation appartenant à l'utilisateur.
4. `includes/ai.php` transmet les instructions, les données actualisées, l'historique et la question à Ollama.
5. Qwen3 génère une réponse en français ; PHP enregistre la question et la réponse dans une transaction MySQL.
6. Une redirection HTTP 303 permet de retrouver la conversation sans renvoyer le formulaire lors d'une actualisation normale.

```mermaid
flowchart TD
    A[Navigateur Stockly AI] --> B[Backend PHP : contrôle des accès]
    B --> C[(MySQL : données métier et historique)]
    C --> B
    B --> D[Ollama : Qwen3 8B]
    D --> B
    B --> E[(MySQL : sauvegarde des échanges)]
    B --> A
```

### Capacités et limites

- Questions libres en français sur les ventes, stocks, fournisseurs, marges et performances de l'équipe, dans la limite des données transmises.
- Suggestions de questions, affichage formaté et copie des réponses.
- Mémoire persistante en MySQL et contexte récent transmis au modèle ; la mémoire du modèle n'est pas illimitée.
- Historique latéral, nouvelle discussion, reprise, renommage et suppression : interface intégrée, tests fonctionnels complets à terminer.
- Classification des stocks calculée côté SQL, recommandations textuelles et distinction entre faits et estimations.
- Aucun accès SQL direct ni outil d'écriture métier donné au modèle. Les instructions réduisent les erreurs mais ne garantissent pas l'exactitude des réponses.
- Génération actuellement synchrone ; streaming et arrêt de génération prévus.

## Installation sur Windows (développement)

### 1. Prérequis

- WAMP avec MySQL démarré, phpMyAdmin et PHP 8.2 ou supérieur recommandé.
- Extensions PHP `pdo_mysql`, `mbstring`, `curl` activées.
- Git et VS Code.
- Ollama pour les fonctionnalités IA ; une carte graphique compatible est recommandée, mais pas obligatoire.

Configuration utilisée pendant les essais IA : Intel Core i7-13620H, 16 Go de RAM, NVIDIA RTX 4070 Laptop avec 8 Go de VRAM. Qwen3 8B a fonctionné sur le GPU lors du test initial ; vérifier à nouveau après augmentation du contexte.

### 2. Récupérer le projet

```powershell
git clone <url-du-depot> Stockly
cd Stockly
php -v
php -m
```

Si le projet est déjà présent, ouvrir directement son dossier dans VS Code.

### 3. Préparer MySQL

Dans phpMyAdmin, créer la base si elle n'existe pas :

```sql
CREATE DATABASE IF NOT EXISTS stockly
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Importer un export SQL à jour du projet, comprenant les tables métier et les deux tables IA. Les noms et l'emplacement des scripts SQL de la version actuelle restent à confirmer ; ne pas réutiliser aveuglément les anciens scripts de la base `boutique`.

Sur une installation existante, sauvegarder la base avant toute migration. Ne pas réimporter les données de démonstration sur une base contenant des ventes réelles.

### 4. Configurer PHP

Adapter le fichier `config.php` à la configuration MySQL locale, en conservant les clés attendues par `config/database.php` : hôte `localhost`, base `stockly`, utilisateur MySQL et mot de passe.

Utiliser un compte MySQL dédié et des droits limités hors développement. Ne jamais publier les identifiants réels ni les mots de passe de démonstration dans le dépôt. Prévoir un modèle de configuration sans secret.

Les comptes applicatifs doivent être créés avec des mots de passe hachés via `password_hash()` et vérifiés via `password_verify()`. Les identifiants initiaux doivent être communiqués séparément et les mots de passe changés.

### 5. Installer et configurer Ollama

Installer Ollama depuis <https://ollama.com/download>, puis dans PowerShell :

```powershell
ollama pull qwen3:8b
ollama run qwen3:8b
```

Tester une question, puis quitter le chat avec `/bye`. Vérifier le service et, pendant une génération, le placement du modèle :

```powershell
Invoke-RestMethod -Uri "http://127.0.0.1:11434/api/tags"
ollama ps
```

Si `ollama` n'est pas reconnu, redémarrer VS Code ou vérifier le PATH Windows. Le téléchargement initial nécessite Internet ; les générations locales peuvent ensuite fonctionner hors ligne.

Configuration de référence dans `config/ollama.php` :

```php
<?php
if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}
return [
    'url' => 'http://127.0.0.1:11434/api/chat',
    'model' => 'qwen3:8b',
    'timeout' => 180,
    'temperature' => 0.3,
    'num_ctx' => 8192
];
```

Réduire `num_ctx` si la mémoire disponible est insuffisante. Ne pas exposer l'API Ollama directement sur Internet.

### 6. Lancer Stockly

Depuis la racine du projet (celle qui contient `index.php`) :

```powershell
php -S localhost:8000
```

- Portail vendeur et responsable : <http://localhost:8000/>
- Portail administrateur : <http://localhost:8000/admin/>

Le serveur PHP intégré est réservé au développement. MySQL et Ollama doivent rester démarrés pour les fonctionnalités qui en dépendent.

## Sécurité et exigences non fonctionnelles

- Mots de passe hachés ; sessions avec cookies `HttpOnly`, `SameSite` et option `Secure` sous HTTPS.
- Contrôle des rôles et de la propriété des conversations côté serveur, requêtes préparées et jetons CSRF.
- Expiration d'inactivité de 900 secondes prévue dans le code de session communiqué ; vérifier la configuration finale et l'isolation des sessions des deux portails.
- Échappement HTML des réponses IA avant mise en forme limitée ; ne pas injecter du HTML brut produit par le modèle.
- Transactions InnoDB et verrouillage des stocks lors des ventes ; vérifier les clés étrangères et contraintes.
- Journal applicatif en base et erreurs PDO envoyées au journal PHP. Ne pas exposer les détails techniques aux utilisateurs.
- Objectif historique de réponse inférieur à deux secondes pour les opérations courantes, à mesurer ; la génération IA a une latence distincte.
- Avant déploiement : HTTPS, sauvegardes testées, limitation des tentatives de connexion, protection des fichiers de configuration et restriction des accès au service IA.

## Tests et cahier de recette

Les scénarios suivants constituent le cahier de recette actualisé. Ils ne représentent pas tous des tests exécutés. Les anciens scripts automatiques et fichiers de recette doivent être vérifiés avant réutilisation avec la nouvelle architecture ; ne jamais lancer un test destructif sur `stockly`.

Vérification de syntaxe depuis PowerShell :

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Utiliser une base de test séparée et des données fictives. Les données de démonstration utilisées pendant le développement comprennent notamment cinq employés, un administrateur, trois fournisseurs et une douzaine de variantes ; les nombres de ventes évoluent avec les essais.

| ID   | Exigence / règle | Scénario                                                            | Résultat attendu                                                          |
| ---- | ---------------- | ------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| T-01 | F-01             | Connexion valide                                                    | Accueil correspondant au rôle                                             |
| T-02 | F-01, F-23       | Mot de passe incorrect                                              | Refus générique ; événement journalisé si prévu                           |
| T-03 | F-02             | Compte désactivé                                                    | Connexion refusée                                                         |
| T-04 | F-02, F-03       | Création d'un vendeur                                               | Accès limité à son périmètre                                              |
| T-05 | RM-01            | Référence déjà utilisée                                             | Création refusée                                                          |
| T-06 | RM-01            | Prix négatif                                                        | Enregistrement refusé                                                     |
| T-07 | F-05             | Recherche d'un produit existant                                     | Produit retrouvé                                                          |
| T-08 | F-06             | Vente de 2 unités d'une variante parmi deux stocks de 5             | Stocks 3 et 5                                                             |
| T-09 | RM-02            | Vente de 3 sur un stock de 10                                       | Stock 7, vente, paiement et mouvement enregistrés                         |
| T-10 | RM-03            | Vente de 3 sur un stock de 2                                        | Refus, stock inchangé                                                     |
| T-11 | RM-02            | Demande cumulée de 4 sur un stock de 3                              | Refus, stock inchangé                                                     |
| T-12 | RM-02            | Échec simulé du paiement                                            | Annulation complète de la transaction                                     |
| T-13 | RM-06            | Modification du prix après une vente                                | Ancien prix et coût conservés                                             |
| T-14 | RM-03            | Ajustement de -6 sur un stock de 4                                  | Refus                                                                     |
| T-15 | RM-04            | Création d'une commande de 10                                       | Stock inchangé                                                            |
| T-16 | RM-05            | Réception de 4 sur 10                                               | Stock +4, statut partiel, reste 6                                         |
| T-17 | RM-05            | Réception supérieure au restant                                     | Refus                                                                     |
| T-18 | F-16             | Réception des 6 unités restantes                                    | Stock +6, statut reçu                                                     |
| T-19 | RM-07            | Deux vendeurs consultent leurs ventes                               | Aucun accès aux ventes de l'autre                                         |
| T-20 | RM-12            | Vendeur accédant aux stocks, comptes ou IA par URL/POST             | Refus serveur                                                             |
| T-21 | F-18             | Tableau de bord sur données connues                                 | Indicateurs conformes aux calculs SQL                                     |
| T-22 | F-23             | Connexion, vente, réception                                         | Événements attendus, sans mot de passe                                    |
| T-23 | RM-17            | Stocks à 0, au minimum, au maximum et au-dessus                     | Classification conforme aux seuils propres à chaque variante              |
| T-24 | F-24             | Installation mobile                                                 | À jouer si la PWA est intégrée                                            |
| T-25 | RM-13            | Prévision chiffrée                                                  | Mention ESTIMATION ; à jouer après intégration                            |
| T-26 | F-28             | Question sans données suffisantes                                   | Limite signalée, aucun chiffre inventé                                    |
| T-27 | Infra            | Déploiement HTTPS                                                   | Certificat valide et redirection HTTPS                                    |
| T-28 | Infra            | Restauration d'une sauvegarde                                       | Données retrouvées à l'identique                                          |
| T-29 | RM-09            | Suppression d'un compte lié à un historique                         | Refus ou traitement préservant les données ; compte admin protégé         |
| T-30 | F-04             | Gestion d'une catégorie                                             | Comportement conforme au catalogue                                        |
| T-31 | F-17             | Annulation d'une commande non reçue                                 | Statut annulé, stock inchangé                                             |
| T-32 | RM-14, RM-17     | Demander une analyse de stocks                                      | Catégories correctes, conseils sans achat automatique                     |
| T-33 | F-28             | Question sur CA global et nombre de ventes                          | Réponse générée cohérente avec MySQL                                      |
| T-34 | F-29             | Trois questions liées successives                                   | Contexte compris, une conversation et six messages si nouvelle discussion |
| T-35 | F-30             | Ouvrir une ancienne discussion                                      | Tous les messages affichés                                                |
| T-36 | F-30             | Nouvelle discussion puis renommage                                  | Nouvelle conversation indépendante, titre enregistré                      |
| T-37 | F-30             | Annuler puis confirmer une suppression de test                      | Conservation puis suppression des messages liés                           |
| T-38 | RM-20            | F5 après réponse                                                    | Aucun nouvel échange enregistré                                           |
| T-39 | RM-19            | Reconnexion et tentative d'accès à une discussion d'un autre compte | Historique personnel retrouvé, accès tiers refusé                         |
| T-40 | F-29             | Ollama indisponible                                                 | Erreur gérée, pas de conversation vide ni échange incomplet               |
| T-41 | RM-12            | POST sans jeton CSRF valide                                         | Action refusée                                                            |
| T-42 | F-28             | Réponse contenant du HTML non fiable                                | Aucun script exécuté                                                      |

### État des validations

- Génération locale Qwen3 et intégration PHP : essais réussis, réponse sur le CA et le nombre de ventes observée ; concordance exacte à vérifier par SQL.
- Analyse des stocks : génération observée ; erreurs de classification relevées dans une première version, puis instructions et contexte renforcés. Rejouer T-32 pour confirmer la correction.
- Mémoire conversationnelle et enregistrement MySQL : tests déclarés réussis par le développeur.
- Interface de l'historique : panneau latéral et liste des discussions visibles après correction CSS.
- Renommage, suppression, persistance après reconnexion, isolation des comptes et absence de doublons : recette complète à confirmer.
- Les autres scénarios ne sont pas déclarés réussis sans preuve de leur exécution sur la version actuelle.

## Limites connues et suite du développement

- Finaliser les tests de l'historique IA et corriger le défilement automatique de l'écran d'accueil.
- Ajouter la génération progressive sans rechargement et le bouton d'arrêt.
- Approfondir les analyses de rotation, délais fournisseurs, commandes en cours et quantités de réapprovisionnement à partir de données fiables.
- Développer les prévisions, comparaisons de périodes, graphiques et exports CSV/PDF selon les priorités du projet.
- Vérifier le CRUD complet des produits, catégories, comptes et fournisseurs, ainsi que les réceptions et annulations.
- Vérifier la PWA, les contraintes SQL, les protections de connexion, les sauvegardes et le déploiement HTTPS.
- Préparer un export SQL reproductible, un modèle de configuration sans secrets et une recette finale documentée.

Stockly AI reste un outil d'aide à la décision : les réponses peuvent contenir des erreurs et doivent être vérifiées avant toute décision commerciale.
