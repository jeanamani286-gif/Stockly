# Stockly, lot 4 (livraison) : plan

> **Pour l'exécution :** suivre les tâches dans l'ordre. Chaque tâche se termine par un commit de l'étudiant.

**Objectif :** l'assistant répond aux questions prévues, l'application s'installe sur mobile, la recette du cahier est jouée et documentée, et le dossier est prêt pour le rendu du 18 décembre.

**Spec :** [2026-11-29-fondations-design.md](../specs/2026-11-29-fondations-design.md) et le cahier des charges (F-24, F-28, T-01 à T-28, chapitre Recette).

## Règles du lot

Les règles des lots précédents restent valables : PHP 8.2+, pas de framework, code explicable, requêtes préparées, `e()` pour l'affichage. Aucune bibliothèque d'intelligence artificielle : l'assistant répond à des questions prédéfinies, ce qui le rend explicable à l'oral.

## Décisions à valider

- **Assistant (F-28)** : le cahier le classe obligatoire (M) dans la liste des fonctionnalités, mais en extension dans la partie architecture. Je propose de le faire **sous sa forme simple** : des questions prédéfinies reconnues par mots-clés, des réponses tirées de la base, et une limite affichée pour tout le reste (T-26). Pas de modèle de langage. À confirmer avec l'enseignant ; si la réponse est « extension », la tâche 1 se réduit à la page de limite.
- **Icônes de la PWA** : générées avec un script simple (Pillow), à remplacer par un vrai logo si l'équipe en a un.
- **Jeu de données** : `sql/seed.sql` reste la référence ; les ventes et commandes de démonstration ne sont pas ajoutées au seed, la recette les crée à la main (tâche 3).

## Fichiers

| Fichier | Rôle | Tâche |
|---|---|---|
| `src/assistant.php`, `tests/test_assistant.php`, `public/assistant.php` | Questions prédéfinies et limite (F-28, T-26) | 1 |
| `public/manifest.webmanifest`, `public/sw.js`, `public/img/icone-192.png`, `public/img/icone-512.png`, `src/vues/entete.php`, `tests/test_pwa.php` | Installation sur mobile (F-24, T-24) | 2 |
| `tests/RECETTE.md` | Une ligne par test T-01 à T-28 : étapes, résultat, date, responsable | 3 |
| `README.md`, `docs/superpowers/` | Dossier : installation, traçabilité finale, limites | 4 |

---

## Tâche 1 : assistant (F-28, T-26)

**Fonctions de `src/assistant.php` :**
- `repondre($pdo, $question)` : normalise la question (minuscules, sans accents, sans ponctuation), repère une intention par mots-clés, appelle la fonction du lot correspondant et renvoie une phrase. Intentions prévues : chiffre d'affaires du jour (`indicateurs_periode`), ruptures (`alertes_stock`), surstocks (`lister_surstocks`), produit le plus vendu du mois (`produits_vendus`), dernières commandes (`lister_commandes`).
- Question sans intention reconnue : la fonction renvoie une limite explicite (« Je ne sais pas répondre à cette question, je peux seulement… »), jamais une réponse inventée.

**Tests (`tests/test_assistant.php`) :** une question par intention renvoie le bon chiffre sur le jeu de données connu ; une question hors liste renvoie la limite ; une question vide ou très longue est refusée proprement.

**Page :** `public/assistant.php`, réservée à `ai.use` (responsable). Un champ, une réponse, la liste des questions possibles.

**Commit (étudiant)** : `feat: assistant à questions prédéfinies`.

## Tâche 2 : installation mobile (F-24, T-24)

**Fichiers :**
- `public/manifest.webmanifest` : nom « Stockly », couleurs, icônes 192 et 512, `display: standalone`, `start_url: index.php`.
- `public/sw.js` : met en cache uniquement la coquille statique (CSS, icônes, manifest). Jamais les pages ni les API, qui dépendent de la session.
- `src/vues/entete.php` : lien vers le manifest, balise `theme-color`, enregistrement du service worker.
- `tests/test_pwa.php` : le manifest est du JSON valide, les deux icônes existent et ont la bonne taille, le service worker ne met en cache aucune page PHP.

**Vérification manuelle (T-24)** : ouvrir le site en HTTPS sur un téléphone ; le navigateur propose l'installation. HTTPS n'est possible qu'en ligne : sur le PC, `localhost` suffit pour la vérification du manifest.

**Commit (étudiant)** : `feat: installation mobile (PWA)`.

## Tâche 3 : recette (T-01 à T-28)

- `tests/RECETTE.md` : un tableau avec, pour chaque test du cahier, la commande ou la page qui le vérifie, le résultat (OK, KO, ou « non fait » avec la raison) et la date de passage.
- Les tests T-27 (HTTPS en ligne) et T-28 (sauvegarde restaurée) ne sont faisables qu'avec la VM du référent réseau : ils restent marqués « à faire sur la VM ».
- Le tableau reprend les tests automatisés (`php tests/run.php`) et les parcours manuels (`tests/PAGES.md`, `tests/API.md`).

**Commit (étudiant)** : `docs: recette du cahier des charges`.

## Tâche 4 : dossier

- `README.md` : installation finale (Windows et Linux), tableau de traçabilité complet (F-01 à F-28, avec l'état de chaque fonctionnalité), limites connues et ce qui reste à faire.
- `docs/superpowers/` : les conceptions et les plans des lots restent dans le dépôt, pour que le jury voie la démarche.

**Commit (étudiant)** : `docs: dossier final du projet`.

---

## Points à valider avant la tâche 1

1. Assistant en version « questions prédéfinies, sans modèle de langage » : oui ou non ?
2. Icônes générées par script : oui, ou tu as déjà un logo ?
