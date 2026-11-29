# Vérification manuelle des pages

Prérequis : la base `boutique` existe (voir le README), `config/config.php` est renseigné,
MySQL est démarré.

1. Créer un compte par rôle : `php bin/creer_compte.php` (trois fois).
2. Lancer le serveur : `php -S localhost:8000 -t public`.
3. Ouvrir `http://localhost:8000`.

| N° | Action | Résultat attendu | Test du cahier | OK / KO |
|---|---|---|---|---|
| 1 | Ouvrir `/index.php` sans être connecté | Retour à la page de connexion | | |
| 2 | Se connecter avec chaque rôle | Nom et rôle affichés | T-01 | |
| 3 | Regarder l'accueil du vendeur | Seule la rubrique « Ventes » | T-04 (en partie) | |
| 4 | Saisir un mauvais mot de passe | « Identifiants incorrects » | T-02 | |
| 5 | Ouvrir `logs/app.log` | Ligne `connexion_echec`, aucun mot de passe | T-02, T-22 (en partie) | |
| 6 | Désactiver un compte (`UPDATE utilisateurs SET actif = 0 WHERE email = '...'`), puis se connecter | « Identifiants incorrects » | T-03 | |
| 7 | Se déconnecter, puis ouvrir `/index.php` | Retour à la page de connexion | | |
| 8 | Arrêter MySQL, puis recharger la connexion | « Une erreur est survenue », rien de technique | | |
