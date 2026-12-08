# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Aliah-hub |
| ETU 1 (numéro étudiant du membre 1) | ETU004352 |
| Membre 2 (nom, prénom) | sharone-tech  |
| ETU 2 (numéro étudiant du membre 2) | ETU004221 |
| Contexte choisi (gargote, papeterie, autre) | Gargote |
| Nom du projet | Gargote |
| Adresse du dépôt Git | https://github.com/Aliah-hub/Gargote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours | … |
| 2 | Environnement installé | En cours | … |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-07 |
| 5 | Modèle de données et base SQLite | Terminé | 2026-12-07 |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-08 |
| 7 | Authentification et rôles | Terminé | 2026-12-08 |
| 8 | Maquettes et retours visuels | Terminé | 2026-12-08 |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès *(ETU004352)*
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Création de `.gitignore` et de `CONVENTIONS.md` (règles Git et partage du travail) par ETU004352 et ETU004221.

**Difficultés rencontrées :** Le dépôt Git est créé sur `main` et relié à `https://github.com/Aliah-hub/Gargote.git`. Il reste à envoyer les fichiers sur GitHub et ajouter ETU004221 comme collaborateur.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : à installer) *(ETU004352)*
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres *(ETU004221)*

**Difficultés rencontrées et solutions trouvées :** `php` (8.3.6), `pdo_sqlite` et `sqlite3` (3.45.1) sont prêts. Mais `composer` n'est pas encore installé sur l'ordinateur. Il faudra l'installer pour ajouter FlightPHP.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé (copié depuis le squelette `my-project` du cours)
- [x] Une première route répond dans le navigateur (`/login`, `/register`, `/dashboard`)
- [x] Choix de départ : ~~minimal~~ / squelette (architecture FlightMVC prévue dans `ARCHITECTURE.md`)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. Le navigateur demande une adresse (ex. `/login`), qui arrive dans `public/index.php` puis `app/config/bootstrap.php`.
2. `routes.php` regarde l'adresse, passe par les middlewares (`SecurityHeadersMiddleware`, `AuthMiddleware`) et appelle le contrôleur (`AuthController`).
3. Le contrôleur lit SQLite via le modèle (`User.php`) si besoin, puis renvoie la page HTML depuis `app/views/` (ou redirige).

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :** (détail complet dans `ROLES_ET_DROITS.md`)

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Inscription, connexion, mot de passe oublié | Oui | — | — | — |
| Profil personnel & changement mot de passe | Non | Oui | Oui | Oui |
| Clients : lister, voir, créer, modifier | Non | Oui | Oui | Oui |
| Clients : supprimer (suppression logique) | Non | Non | Oui | Oui |
| Produits & catégories : consulter la carte | Non | Oui | Oui | Oui |
| Produits & catégories : créer, modifier, supprimer | Non | Non | Oui | Oui |
| Commandes : créer et gérer ses commandes | Non | Oui | Oui | Oui |
| Commandes : voir/gérer toutes les commandes, annuler | Non | Non | Oui | Oui |
| Tableau de bord (indicateurs & graphique) | Non | Non | Oui | Oui |
| Gestion des comptes/rôles & journal `AuditLog` | Non | Non | Non | Oui |

**Pistes de recherche traitées :** (31 pistes complètes dans `note-recherche-gargote.md`)

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stockage des mots de passe & sessions | Les mots de passe sont hachés avec `password_hash()` (Argon2id), jamais stockés en clair. L'application utilise les sessions PHP avec régénération d'identifiant à la connexion (`session_regenerate_id(true)`). | OWASP (Password Storage, Session Management), Manuel PHP |
| Autorisation & contrôle côté serveur | L'authentification identifie l'utilisateur ; l'autorisation vérifie ses droits. Chaque route protégée utilise un middleware serveur (`AuthMiddleware`) qui vérifie le rôle en session et la propriété des commandes (code `403` en cas de refus). | OWASP Top 10 (A01), FlightPHP (Middleware) |
| Listes, pagination & problème N+1 | La pagination (`LIMIT`/`OFFSET`), la recherche, les filtres et le tri sur liste blanche se font côté serveur en SQLite via requêtes préparées PDO. Les fiches détail utilisent des `JOIN` pour éviter les requêtes multiples dans une boucle (N+1). | Documentation SQLite, Vlad Mihalcea (N+1) |
| Formulaires, PRG & suppression logique | La validation est effectuée côté serveur (`Validator`) avec conservation de la saisie en cas d'erreur, jeton CSRF et pattern Post/Redirect/Get (PRG). Les clients et produits utilisent une suppression logique (`deleted_at`) pour préserver l'historique des commandes. | OWASP (Input Validation, CSRF), Documentation SQLite |
| Design, accessibilité & tableau de bord | Grille 12 colonnes (espacements multiples de 8 px), contraste minimal 4,5:1 (WCAG 2.2) et zones tactiles de 44 × 44 px pour les boutons principaux. Le tableau de bord affiche au maximum 3 indicateurs clés avec période et 1 graphique sur 30 jours. | W3C WCAG 2.2, Material Design 3, Stephen Few, NN/g |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit (regroupé dans `gargote.sql`)
- [x] Fichier `seed.sql` avec des données de démonstration (regroupé dans `gargote.sql`)
- [x] Base SQLite créée à partir des scripts (`database/gargote.db` testée avec `sqlite3`)
- [x] Connexion PDO fonctionnelle (`app/config/services.php` avec `PRAGMA foreign_keys = ON;`)

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Il y a 7 tables dans `MODELE_DONNEES.md` et `gargote.sql` : `users`, `customers`, `categories`, `products`, `orders`, `order_lines` et `audit_logs`. Les prix sont en nombres entiers (`INTEGER`, en Ariary). On utilise `deleted_at` pour cacher les éléments supprimés au lieu de les effacer, et on protège les liens avec `ON DELETE RESTRICT` (et `CASCADE` seulement entre `orders` et `order_lines`).

**Difficultés rencontrées :** Au début, les clés étrangères SQLite n'étaient pas actives par défaut et une suppression en cascade aurait pu effacer des données liées ; on a ajouté `PRAGMA foreign_keys = ON;` dans `services.php` et `gargote.sql`, puis mis `ON DELETE RESTRICT` sur les relations métier.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-08 | ETU004352 |
| Pagination | [x] | 2026-12-08 | ETU004352 |
| Détail | [x] | 2026-12-08 | ETU004352 |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-08 | ETU004221 |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-08 | ETU004352 |
| Modification | [x] | 2026-12-08 | ETU004352 |
| Suppression avec confirmation | [x] | 2026-12-08 | ETU004352 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Architecture FlightMVC (`models/`, `controllers/`, `views/`, `middlewares/`). Requêtes préparées PDO SQLite avec `LIMIT`/`OFFSET`, validation serveur via `Validator`, pattern PRG + jeton CSRF, et pages d'erreurs `404`/`403`/`500` sans détail technique.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-07 | ETU004352 |
| Connexion avec mot de passe haché | [x] | 2026-12-07 | ETU004352 |
| Déconnexion | [x] | 2026-12-07 | ETU004352 |
| Protection des pages selon le rôle | [x] | 2026-12-08 | ETU004221 |
| Contrôle des droits sur chaque route | [x] | 2026-12-08 | ETU004221 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Connecté en serveur (`ravo@gargote.mg`), l'accès à `/orders/3` (commande d'un autre serveur), `/admin/users`, `/trash` et `POST /clients/1/delete` renvoie `403 Accès refusé`. L'accès à `/clients/99999` ou `/products/99999` renvoie `404`. Connecté en gérant (`gerant@gargote.mg`), `/admin/users` renvoie `403`.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt *(ETU004221)*
- [x] Messages de succès et d'erreur présents *(ETU004352)*
- [x] État « liste vide » présent *(ETU004221)*
- [x] Indicateur de chargement ou retour après une action *(ETU004352)*

**Décisions de design prises (couleurs, polices, composants) :** Couleur principale terre cuite (`#9a3412`), fond clair (`#faf8f5`), police système lisible, zones tactiles >= 44 px, tableaux responsives et alertes avec icône + texte.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible *(ETU004221)*
- [x] `README` expliquant comment installer et lancer le projet *(ETU004352)*
- [x] Base SQLite créée par script (`gargote.sql`) *(ETU004352)*
- [x] Liste des clients affichée depuis la base *(ETU004352)*

**Adresse du dernier commit : `0f6f460` (`https://github.com/Aliah-hub/Gargote/commit/0f6f460`)**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | 2h | Lecture des 2 PDF, mise à jour de `note-recherche-gargote.md`, création des `.md` (`README.md`, `ROLES_ET_DROITS.md`, `MODELE_DONNEES.md`, `ARCHITECTURE.md`, `CONVENTIONS.md`), `.gitignore` et `gargote.sql`. | Envoyer le dépôt sur GitHub, installer Composer et FlightMVC (`my-project`), puis coder le site après le feu vert. | `composer` absent sur le poste ; push GitHub demande l'authentification. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (`Aliah-hub` — `ETU004352`) | **Fait :** base `gargote.sql`, connexion/inscription/déconnexion (`Argon2id`, CSRF, `AuthMiddleware`), CRUD complet Clients (`Customer.php`, `CustomerController.php`, vues liste/détail/formulaire/suppression logique), Profil & mot de passe (`ProfileController.php`), Administration des comptes/rôles & journal `AuditLog` (`AdminController.php`), tests de sécurité (`403`/`404`). |
| Membre 2 (`sharone-tech` — `ETU004221`) | **Fait :** squelette FlightMVC (`routes.php`, `services.php`, pages `403`/`404`/`500`), CRUD Catégories & Produits avec filtres (`CatalogController.php`), Commandes multi-lignes avec contrôle de propriété serveur (`OrderController.php`), Tableau de bord (3 KPI + 30 jours), Corbeille/restauration (`TrashController.php`), menu commun (`layouts`). **À faire :** maquettes et dépôt Git propre. |

---

## Bilan du binôme

**Points réussis :** Le socle FlightMVC + SQLite fonctionne de bout en bout : inscription/connexion sécurisée (`Argon2id`), séparation claire des 4 rôles (`403` côté serveur), CRUD Clients, Produits, Catégories, Commandes multi-lignes, Corbeille, Profil, Administration (`AuditLog`) et Tableau de bord.

**Difficultés principales du projet :** La coordination sur Git sans écraser `routes.php` ni le menu commun, l'activation des clés étrangères SQLite (`PRAGMA foreign_keys = ON;`), et le blocage CSP des scripts en ligne (`onsubmit`) qui nous a obligés à passer par `app.js`.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Comment une route relie une URL à un contrôleur via des middlewares, pourquoi toute validation et vérification de droits doit être faite côté serveur (CSRF, PRG, `password_verify`), et comment utiliser PDO avec des requêtes préparées et des `JOIN` pour éviter les failles SQL et le problème N+1.

**Points à reprendre avec l'enseignant :** Valider nos choix sur la suppression logique (`deleted_at`) et vérifier si la gestion du mot de passe oublié par e-mail (Niveau 3) est attendue pour la soutenance finale.
