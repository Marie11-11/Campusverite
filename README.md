# CampusVérité

Plateforme web anonyme de feedback étudiant — INSTI Lokossa / UNSTIM
(Département GEI & Télécommunications).

CampusVérité permet aux étudiants d'exprimer librement leurs avis,
frustrations ("coups de gueule") et suggestions concernant la vie à
l'école, **sans aucune information permettant de les identifier**
(pas de nom, pas d'e-mail, pas d'adresse IP affichée).

## Fonctionnalités

- **F1 — Soumission anonyme** : formulaire sans champ nom/e-mail,
  avec choix d'une catégorie et d'un type de publication.
- **F2 — Catégories** : Pédagogie, Infrastructure, Administration,
  Équipements.
- **F3 — Type de publication** : Coup de Gueule (problème) ou
  Suggestion (idée d'amélioration).
- **F4 — Fil d'avis public** : du plus récent au plus ancien.
- **F5 — Vote « Utile »** : un clic, sans connexion requise.
- **F6 — Filtre par catégorie / type**.
- **Bonus — Tendances** : top 5 des avis "Coup de Gueule" les plus
  soutenus par les votes.
- **Bonus — Système de pétition** : un avis ayant atteint 10 votes
  « Utile » est marqué automatiquement comme pétition.
- **Bonus — Charte d'utilisation** : affichée en pop-up avant toute
  publication.
- **Bonus — Signalement d'abus** : un avis ayant atteint 5
  signalements est automatiquement masqué du fil public.
- **Bonus — Interface responsive** : adaptée mobile / tablette /
  bureau.

## Technologies utilisées

- **PHP 8** (sans framework), avec PDO / SQLite pour le stockage.
- **HTML5 / CSS3** (police IBM Plex, design sombre type registre
  administratif).
- **JavaScript** vanilla pour les interactions AJAX (vote,
  signalement, charte).
- **SQLite** : base de données fichier (`data/campusverite.db`),
  créée automatiquement au premier chargement.

## Lancer le projet en local

### Prérequis

- PHP 8.0 ou supérieur, avec l'extension `pdo_sqlite` activée
  (incluse par défaut dans la plupart des distributions PHP).

### Démarrage

```bash
# Depuis la racine du projet
php -S localhost:8000
```

Puis ouvrir [http://localhost:8000](http://localhost:8000) dans un
navigateur.

La base de données SQLite (`data/campusverite.db`) est créée
automatiquement au premier accès — aucune configuration manuelle
n'est nécessaire.

## Structure du projet

```
.
├── index.php          # Page principale (fil, filtres, tendances, formulaire)
├── submit.php         # Traitement de la soumission d'un avis
├── vote.php           # Endpoint AJAX — vote "Utile"
├── report.php         # Endpoint AJAX — signalement d'un avis
├── includes/
│   ├── db.php         # Connexion PDO + création du schéma SQLite
│   └── functions.php  # Constantes, libellés, fonctions utilitaires
├── assets/
│   ├── style.css       # Feuille de style
│   └── script.js        # Interactions front-end (AJAX, modale charte)
└── data/
    └── campusverite.db  # Base SQLite (générée automatiquement)
```

## Anonymat

- Aucun champ nom, prénom ou e-mail n'existe dans le formulaire de
  soumission.
- Aucune adresse IP n'est stockée ni affichée côté interface.
- La modération (signalement) repose uniquement sur un compteur,
  sans panneau d'administration ni traçabilité des votants.
