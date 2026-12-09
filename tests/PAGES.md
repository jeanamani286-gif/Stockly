# Vérification manuelle des pages

Prérequis : la base `boutique` existe (voir le README), `config/config.php` est renseigné,
MySQL est démarré.

1. Créer un compte par rôle : `php bin/creer_compte.php` (trois fois).
2. Lancer le serveur : `php -S localhost:8000 -t public`.
3. Ouvrir `http://localhost:8000`.

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 1 | Ouvrir `/index.php` sans être connecté | Retour à la page de connexion | | |
| 2 | Se connecter avec chaque compte (un administrateur, un responsable, un vendeur) | « Bienvenue » suivi du nom, et le rôle affiché | T-01 | |
| 2 bis | Saisir un mauvais mot de passe | « Identifiants incorrects », pas connecté | T-02 | |
| 3 | Regarder l'accueil du vendeur | Seules les rubriques « Ventes » et « Historique » | T-04 (en partie) | |
| 4 | Saisir un mauvais mot de passe | « Identifiants incorrects » | T-02 | |
| 5 | Ouvrir `logs/app.log` | Ligne `connexion_echec`, aucun mot de passe | T-02, T-22 (en partie) | |
| 6 | Désactiver un compte (`UPDATE utilisateurs SET actif = 0 WHERE email = '...'`), puis se connecter | « Identifiants incorrects » | T-03 | |
| 7 | Se déconnecter, puis ouvrir `/index.php` | Retour à la page de connexion | | |
| 8 | Arrêter MySQL, puis recharger la connexion | « Une erreur est survenue », rien de technique | | |

## Produits et catégories (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 9 | Accueil du responsable : cliquer sur « Produits » | La liste des produits s'ouvre | | |
| 10 | Connecté en vendeur, ouvrir `/produits.php`, `/produit.php?id=1` et `/categories.php` | Page « Accès refusé » (403) | T-20 | |
| 11 | Catégories : créer « Textile », puis « textile » | La première est créée, la seconde est refusée (« existe déjà ») | | |
| 12 | Créer le produit `REF-001`, prix d'achat `4,50`, prix de vente `12` | La fiche s'ouvre, une variante « Standard » est à 0 | | |
| 13 | Créer un autre produit avec la référence `REF-001` (ou `ref-001`) | « Cette référence existe déjà », la saisie est conservée | T-05 | |
| 14 | Créer un produit avec un prix de vente `-3` ou `abc` | Message d'erreur, aucun produit ajouté | T-06 | |
| 15 | Créer un produit nommé `<b>test</b>` | Le nom s'affiche tel quel, sans mise en gras | | |
| 16 | Chercher par nom, par référence (en minuscules), puis `%` | Les deux premières trouvent le produit, `%` ne trouve rien | T-07 | |
| 17 | Sur la fiche : changer le nom et le prix, puis enregistrer | Les nouvelles valeurs sont affichées | | |
| 18 | Sur la fiche : ajouter la variante « Taille M », puis « taille m » | La première est ajoutée (stock 0), la seconde est refusée | T-08 (en partie) | |
| 19 | Sur la fiche : désactiver le produit | Badge « Désactivé » sur la fiche et dans la liste, produit conservé | RM-11 | |
| 20 | Ouvrir `/produit.php?id=999` | « Produit introuvable » (404) | | |

## Stock (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 21 | Accueil du responsable : cliquer sur « Stocks » | Les alertes sont en haut, puis la liste du stock | F-10 | |
| 22 | Sur une variante à 10 en stock, ajuster `+5` avec le motif « Inventaire » | Stock à 15, un mouvement « ajustement » dans l'historique | F-09, F-08 | |
| 23 | Sur une variante à 4 en stock, ajuster `-6` | « Stock insuffisant », stock inchangé | T-14 | |
| 24 | Ajuster `0`, ou sans motif | Message d'erreur, rien n'est enregistré | | |
| 25 | Ajuster `-3` avec le motif `<b>casse</b>` puis ouvrir « Historique » | Le motif s'affiche tel quel, la variation est `-3` | | |
| 26 | Variante ramenée à 0 | Badge « Rupture » dans les alertes | T-23 | |
| 27 | Variante au seuil du produit (ex. 5 pour un seuil de 5) | Badge « Stock faible » dans les alertes | T-23 | |
| 28 | Connecté en vendeur, ouvrir `/stock.php` | Page « Accès refusé » (403) | RM-12 | |
| 29 | Rechercher par référence en minuscules | La liste est filtrée, les alertes restent complètes | | |

## Vente et historique (vendeur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 30 | Accueil du vendeur : cliquer sur « Ventes » | La page de saisie s'ouvre, seuls les produits en stock sont listés | | |
| 31 | Choisir un article, quantité `100`, « Ajouter » | « Stock insuffisant », aucune ligne ajoutée | T-10 | |
| 32 | Ajouter deux fois le même article (2 puis 3) | Une seule ligne de 5 unités | T-11 (cumul) | |
| 33 | Quantité `0` ou vide, « Ajouter » | « Quantité invalide », aucune ligne | | |
| 34 | « Valider la vente » avec une ligne de 2 unités, paiement carte | « Vente n° … enregistrée », stock diminué de 2 dans la liste | T-09 | |
| 35 | Valider sans ligne | « La vente est vide » | | |
| 36 | Ouvrir « Historique des ventes » | Seules les ventes du vendeur, avec le détail des lignes | T-19 | |
| 37 | Connecté avec un autre vendeur, ouvrir l'historique | Les ventes du premier vendeur n'apparaissent pas | T-19 | |
| 38 | Connecté en responsable, ouvrir l'historique | Toutes les ventes, filtre par jour possible | F-13 | |
| 39 | Déconnecter le vendeur dans un autre onglet, puis valider une vente | « Votre session a expiré », rien n'est enregistré | | |

## Comptes (administrateur seulement)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 40 | Connecté en responsable, ouvrir `/comptes.php` | Page « Accès refusé » (403) | T-20 | |
| 41 | Connecté en administrateur, créer un compte vendeur avec un mot de passe de 8 caractères | Le compte apparaît dans la liste | F-02 | |
| 42 | Créer un compte avec une adresse déjà prise (en majuscules) | « Cette adresse e-mail existe déjà » | T-04 | |
| 43 | Désactiver un compte, puis essayer de s'y connecter | « Identifiants incorrects » ; réactiver ensuite | T-03 | |
| 44 | Désactiver le seul administrateur actif (le sien) | « Impossible de désactiver le dernier administrateur actif » | RM-09 | |
| 45 | Passer un vendeur en responsable, puis se connecter avec lui | Le menu « Produits » et « Stocks » apparaît, « Comptes » reste absent | F-03 | |

## Fournisseurs (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 46 | Accueil du responsable : cliquer sur « Fournisseurs » | La liste des fournisseurs s'ouvre | F-14 | |
| 47 | Créer « Grossiste Démo » avec téléphone et e-mail | Le fournisseur apparaît dans la liste | F-14 | |
| 48 | Créer « grossiste démo » (autre casse) | « Un fournisseur porte déjà ce nom » | | |
| 49 | Créer avec l'e-mail `pas-une-adresse` | « Adresse e-mail invalide », rien n'est ajouté | | |
| 50 | Modifier le téléphone d'un fournisseur, puis enregistrer | Le nouveau téléphone est affiché | | |
| 51 | Connecté en vendeur, ouvrir `/fournisseurs.php` | Page « Accès refusé » (403) | RM-12 | |

## Commandes fournisseur (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 52 | Accueil du responsable : cliquer sur « Commandes » | La liste des commandes s'ouvre | F-15 | |
| 53 | Commander 10 unités d'un article en stock de 10 | Commande « En attente », stock toujours à 10 | T-15 | |
| 54 | Commander deux fois le même article dans une commande | « Une variante ne peut figurer qu'une fois » | | |
| 55 | Commander avec une quantité `0` | « Quantité invalide », rien n'est créé | | |
| 56 | Annuler une commande « En attente » | Elle passe à « Annulée », stock inchangé | F-17 | |
| 57 | Annuler une seconde fois la même commande | « Seule une commande sans réception peut être annulée » | | |
| 58 | Connecté en vendeur, ouvrir `/commandes.php` | Page « Accès refusé » (403) | RM-12 | |

## Réceptions (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 59 | Commande de 10 unités, réceptionner 4 | « Partiellement reçue », stock +4, reste affiché : 6 | T-16 | |
| 60 | Réceptionner 7 sur le reste de 6 | « Quantité reçue supérieure au reste à recevoir (6) », stock inchangé | T-17 | |
| 61 | Réceptionner le reste (6) | « Reçue », stock +6, la commande disparaît de la liste | T-18 | |
| 62 | Connecté en vendeur, ouvrir `/receptions.php` | Page « Accès refusé » (403) | RM-12 | |
| 63 | Ouvrir `/ventes_historique.php` après une vente, puis lire le journal | Une ligne `"type":"vente"` sans mot de passe (T-22) | T-22 | |

## Tableau de bord (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 64 | Accueil du responsable : cliquer sur « Statistiques » | Le tableau de bord s'ouvre avec le jour et le mois en cours | F-18 | |
| 65 | Faire trois ventes d'un jour connu (12 €, 24 €, 36 € TTC), puis choisir ce jour | 72,00 € TTC, 3 vente(s), panier moyen 24,00 € | T-21 | |
| 66 | Choisir une date invalide (saisie manuelle) | « Date invalide » affiché, pas d'erreur | | |
| 67 | Mettre un produit à 0 en stock, puis ouvrir le tableau | Le produit apparaît dans « Ruptures » | F-19 | |
| 68 | Mettre un produit au-dessus de son stock maximum | Il apparaît dans « Surstocks » | F-19 | |
| 69 | Connecté en vendeur, ouvrir `/tableau_bord.php` | Page « Accès refusé » (403) | RM-12 | |

## Assistant (responsable ou administrateur)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 70 | Ouvrir « Statistiques » : l'assistant est juste sous les indicateurs | La zone « Assistant » s'affiche, avec les questions proposées | F-28 | |
| 71 | Demander « Quelles sont les ruptures ? » | La liste des produits à 0 en stock (ou « Aucune rupture ») | F-28 | |
| 72 | Demander « Quelle est la capitale de la France ? » | « Je ne sais pas répondre à cette question » : aucune réponse inventée | T-26 | |
| 73 | Demander « <b>test</b> » | Le texte s'affiche tel quel, sans mise en gras | | |
| 74 | Connecté en vendeur, ouvrir « Statistiques » | Page « Accès refusé » : l'assistant n'est pas visible | RM-12 | |

## Installation mobile (T-24)

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 75 | Ouvrir le site sur Chrome (Android) ou Safari (iPhone), en HTTPS sur la VM | Le navigateur propose d'installer l'application | T-24 | |
| 76 | Installer, puis ouvrir Stockly depuis l'écran d'accueil | L'application s'ouvre sans barre d'adresse, avec l'icône « Stockly » | T-24 | |
| 77 | Ouvrir les DevTools (F12) > Application > Manifest sur le PC | Le manifest est lu sans erreur, les deux icônes sont listées | T-24 | |
