# Architecture du site — Gargote (FlightMVC + SQLite)

## 1. Les dossiers du projet (modèle FlightMVC du cours)

On utilise exactement la même structure que le squelette **FlightMVC** (`my-project`) :

```text
GARGOTE/
├── app/
│   ├── cache/                  # Cache de l'application
│   ├── commands/               # Commandes en ligne (runway)
│   ├── config/
│   │   ├── bootstrap.php       # Démarrage de FlightPHP
│   │   ├── config.php          # Réglages du projet (base, session...)
│   │   ├── config_sample.php   # Exemple de réglages sans secrets
│   │   ├── routes.php          # Toutes les adresses (URLs) du site
│   │   └── services.php        # Connexion PDO SQLite et services
│   ├── controllers/            # Reçoit la demande et renvoie la page
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── CustomerController.php
│   │   ├── CategoryController.php
│   │   ├── ProductController.php
│   │   ├── OrderController.php
│   │   ├── ProfileController.php
│   │   └── AdminController.php
│   ├── log/                    # Journaux d'erreurs du serveur
│   ├── middlewares/            # Vérifications avant d'ouvrir une page
│   │   ├── SecurityHeadersMiddleware.php
│   │   ├── AuthMiddleware.php
│   │   └── CsrfMiddleware.php
│   ├── models/                 # Parle avec la base SQLite
│   │   ├── User.php
│   │   ├── Customer.php
│   │   ├── Category.php
│   │   ├── Product.php
│   │   ├── Order.php
│   │   ├── OrderLine.php
│   │   └── AuditLog.php
│   ├── utils/                  # Petits outils (ex. Validator.php)
│   └── views/                  # Les pages HTML/PHP affichées
│       ├── layouts/
│       ├── auth/
│       ├── dashboard/
│       ├── customers/
│       ├── products/
│       ├── orders/
│       ├── profile/
│       ├── admin/
│       └── errors/             # Pages 403, 404, 500
├── database/
│   └── gargote.db              # Base SQLite créée depuis gargote.sql
├── public/
│   ├── .htaccess               # Envoie toutes les URLs vers index.php
│   ├── index.php               # Porte d'entrée du site
│   └── assets/                 # CSS, images, icônes
├── composer.json               # Liste des paquets PHP (FlightPHP)
├── gargote.sql                 # Script SQL (tables + données de test)
├── runway                      # Outil en ligne de commande de Flight
└── .gitignore
```

## 2. Les 10 règles de base à respecter

1. **Connexion** : les mots de passe sont hachés (`Argon2id`). En cas d'erreur, on dit juste « Email ou mot de passe incorrect ».
2. **Droits** : chaque page vérifie le rôle côté serveur (`AuthMiddleware`). Si c'est interdit, on renvoie **403**.
3. **Navigation** : une page = une adresse simple. Si la page n'existe pas, on affiche une vraie page **404**.
4. **Listes** : la recherche, le tri, les filtres et les pages (`LIMIT`/`OFFSET`) se font en SQL côté serveur. Si la liste est vide, on affiche un message clair.
5. **Détail** : on vérifie que l'ID est un entier. On utilise des `JOIN` en SQL pour éviter de faire trop de requêtes (problème N+1).
6. **Formulaires** : le serveur vérifie toutes les données (`Validator`). On garde ce que l'utilisateur a écrit s'il y a une erreur. On ajoute un jeton CSRF et on redirige après un POST (PRG).
7. **Suppression** : on demande toujours confirmation. On cache la ligne (`deleted_at`) au lieu de la détruire.
8. **Tableau de bord** : au maximum **3 chiffres clés** avec leur date/période, et **1 graphique** sur les 30 derniers jours.
9. **Profil** : il faut retaper l'ancien mot de passe pour changer le mot de passe ou l'email.
10. **Messages à l'écran** : chaque page prévoit 4 cas : chargement, succès, erreur, liste vide. On ne montre jamais d'erreur SQL à l'utilisateur.

## 3. Les 3 niveaux du projet

- **Niveau 1 (de base)** : inscription, connexion, 4 rôles, gestion des clients (liste, détail, ajout, modif, suppression), page 404/403.
- **Niveau 2 (complet)** : catégories, plats, commandes avec plusieurs lignes, tri/recherche/filtres, tableau de bord, page profil.
- **Niveau 3 (avancé)** : mot de passe oublié, historique sur les fiches, corbeille pour restaurer, journal des actions (`audit_logs`).
