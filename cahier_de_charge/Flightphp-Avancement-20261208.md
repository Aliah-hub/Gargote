# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Aliah-hub |
| ETU 1 (numéro étudiant du membre 1) | ETU004352 |
| Membre 2 (user git) | sharone-tech |
| ETU 2 (numéro étudiant du membre 2) | ETU004221 |
| Contexte choisi (gargote, papeterie, autre) | Gargote |
| Nom du projet | Gargote |
| Adresse du dépôt Git | https://github.com/Aliah-hub/Gargote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql` (regroupés dans `gargote.sql`)
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Ajouter la gestion d'erreur `500` sans détail technique et tester le dépôt Git sur les deux postes.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-09 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-09 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-09 |
| 4 | Formulaires complets | Terminé | 2026-12-09 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-08 |
| 6 | Tableau de bord | Terminé | 2026-12-09 |
| 7 | Profil et paramètres | Terminé | 2026-12-08 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-09 |
| 9 | Design finalisé | Terminé | 2026-12-09 |
| 10 | Jalon final et démonstration | Terminé | 2026-12-09 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-07 | ETU004221 |
| Liste des produits avec leur catégorie | [x] | 2026-12-08 | ETU004221 |
| Détail d'un produit | [x] | 2026-12-08 | ETU004221 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-08 | ETU004221 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-08 | ETU004221 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Chaque produit référence `categories(id)` via `FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT` pour empêcher de supprimer une catégorie contenant des plats. Le prix (`price_ariary >= 0`) et le stock (`stock_quantity >= 0`) sont stockés en entiers (`INTEGER`) avec contraintes `CHECK`, et `deleted_at` assure la suppression logique.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-07 | ETU004221 |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-08 | ETU004221 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-08 | ETU004221 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-08 | ETU004221 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-08 | ETU004221 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-08 | ETU004221 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-08 | ETU004221 |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-08 | ETU004221 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

1. À l'enregistrement, chaque ligne lit le prix actuel du produit dans `products` et le copie dans `order_lines.unit_price_ariary`.
2. Le sous-total de chaque ligne (`quantity * unit_price_ariary`) est calculé côté serveur, puis `orders.total_ariary` est la somme exacte des lignes.
3. Copier le prix unitaire garantit que les anciennes commandes gardent le bon montant même si le tarif du plat change plus tard.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté en serveur (`ravo@gargote.mg`), l'accès à `GET /orders/3` (commande saisie par Miora) renvoie `403 Accès refusé`, et `POST /products/new` ou `POST /orders/9/cancel` renvoient également `403`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-08 | ETU004352 |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-08 | ETU004221 |
| Filtres (statut, date, catégorie) | [x] | 2026-12-08 | ETU004221 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-08 | ETU004352 |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-08 | ETU004352 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

1. Le formulaire `GET /clients` envoie les paramètres (`q`, `sort`, `dir`, `page`) dans l'URL vers `CustomerController::index()`.
2. Le contrôleur nettoie `q` (`Validator::clean`), valide `page` (`filter_var`) et transmet les paramètres à `Customer::paginate()`.
3. Le modèle vérifie `sort` et `dir` sur une liste blanche, prépare une requête SQLite `WHERE deleted_at IS NULL AND ... ORDER BY ... LIMIT :limit OFFSET :offset` et exécute via PDO.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** `100 005` clients en base SQLite (recherche + tri + pagination côté serveur sur 10 lignes) : `77,99 ms` constatés.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné *(ETU004221)*
- [x] Saisie conservée après une erreur *(ETU004352)*
- [x] Protection contre le double envoi (bouton désactivé ou jeton) *(ETU004352)*
- [x] Validation côté serveur au moins aussi stricte que côté client *(ETU004352)*
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous *(ETU004352)*

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion / Inscription | E-mail valide, nom >= 2 car., mot de passe >= 8 car. et confirmation | « Email ou mot de passe incorrect. » / « Le mot de passe doit contenir au moins 8 caractères. » |
| Client | Nom >= 2 car., téléphone >= 6 car. et unique, e-mail valide | « Le nom du client doit contenir au moins 2 caractères. » / « Ce numéro de téléphone existe déjà... » |
| Profil / Mot de passe | Nom >= 2 car., e-mail valide et unique, ancien mot de passe exigé | « Le mot de passe actuel est incorrect. » / « Pour changer votre e-mail, vous devez saisir votre mot de passe actuel. » |
| Produit / Commande *(à compléter par ETU004221)* | Produit : nom obligatoire, catégorie existante, prix entier positif ou nul, stock entier positif ou nul. Commande : client existant, au moins une ligne valide, quantité entre 1 et 1000, stock suffisant. | Erreurs affichées près du champ concerné ; ligne produit invalide et stock insuffisant signalés sur la ligne. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées *(ETU004352)*
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne *(ETU004352)*
- [x] Les listes et les recherches ignorent les lignes supprimées *(ETU004352)*
- [x] Suppression définitive réservée à l'administrateur *(ETU004352)* (`TrashController::forceDelete()`, refus `403` pour gérant/serveur)
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée *(ETU004352)*

**Règle choisie pour les données liées et justification :**

`ON DELETE RESTRICT` sur `customers -> orders`, `categories -> products`, `products -> order_lines` pour ne jamais perdre d'historique ; `ON DELETE CASCADE` uniquement de `orders` vers `order_lines`. Suppression logique (`deleted_at`) pour les utilisateurs, clients, catégories, produits et commandes.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-08 | ETU004221 |
| Chiffre d'affaires | [x] | 2026-12-08 | ETU004221 |
| Commandes en attente | [x] | 2026-12-08 | ETU004221 |
| Choix de la période | [x] | 2026-12-08 | ETU004221 |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-08 | ETU004221 |
| Totaux identiques à ceux des listes | [x] | 2026-12-08 | ETU004221 |

**Type de graphique choisi et justification :** Graphique en barres CSS (`bar-chart-7/30/90`) pour visualiser l'évolution quotidienne du chiffre d'affaires sur 7, 30 ou 90 jours sans bibliothèque externe et sans 3D.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(ordered_at) AS day, SUM(total_ariary) AS total
FROM orders
WHERE deleted_at IS NULL
  AND status = 'payee'
  AND date(ordered_at) >= :chart_start
  AND date(ordered_at) <= :chart_end
GROUP BY date(ordered_at)
ORDER BY day;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail *(ETU004352)*
- [x] Changement de mot de passe avec saisie de l'ancien *(ETU004352)*
- [x] Aucun champ « rôle » accepté dans une requête de profil *(ETU004352)*
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil *(ETU004352)*

**Résultat du test :** Connecté en serveur (`ravo@gargote.mg`), un `POST /profile` avec le paramètre injecté `role=administrateur` met à jour uniquement le nom et l'e-mail (`updateProfile()` ne touche jamais à la colonne `role`). Vérification en base SQLite : le rôle reste bien `utilisateur`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire *(ETU004352)*
- [x] Retour arrière et rafraîchissement sans perte de contexte *(ETU004352)*
- [x] Message de succès et d'erreur après chaque action *(ETU004352)*
- [x] Indicateur de chargement ou retour visuel après une action *(ETU004352)*
- [x] État « liste vide » avec consigne *(ETU004352)*
- [x] Aucune trace technique affichée à l'utilisateur *(ETU004221)*
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur *(ETU004352)*

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** `/clients?q=Rakoto&sort=full_name&dir=ASC&page=1` (les paramètres restent dans l'URL au rafraîchissement), `/clients/1` et `/profile` (après POST + PRG, le rafraîchissement ne renvoie pas le formulaire).

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages) *(ETU004221)*
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes) *(ETU004221)*
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : `14,9:1` pour `#1f291e` sur `#ffffff` et `5,7:1` pour `#ffffff` sur `#4f6f36`, au-dessus du seuil WCAG 4,5:1) *(ETU004352)*
- [x] Affichage correct sur téléphone *(ETU004221)*
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme *(ETU004221)*

**Remarques de la personne qui a testé et corrections apportées :**

Le testeur a trouvé le parcours fluide, mais a signalé que la page d'accueil manquait d'illustrations des plats et que les boutons de suppression devaient éviter les scripts en ligne. Nous avons appliqué le thème vert sauge (`gargote3.jpg`) avec des photos de plats locales et remplacé les `onsubmit` par `app.js`.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible *(ETU004221)*
- [x] `README` à jour (installation, lancement, comptes de démonstration) *(ETU004352)*
- [x] `schema.sql` et `seed.sql` à jour (`gargote.sql`) *(ETU004352)*
- [x] Maquettes et charte ajoutées au dépôt *(ETU004221)*
- [x] Note de recherche complète, sources incluses *(ETU004352)*

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter *(ETU004352)*
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger *(ETU004352)*
- [x] Créer une commande de deux lignes pour ce client *(ETU004221)*
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles *(ETU004221)*
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair *(ETU004352)*
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées *(ETU004352)*
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes *(ETU004221)*
- [x] Changer son mot de passe en saisissant l'ancien *(ETU004352)*

**Adresse du dernier commit : `2d1a7c2` (`https://github.com/Aliah-hub/Gargote/commit/2d1a7c2`)**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Conception & SQL | Claude | Idée de conception du modèle de données SQLite (`gargote.sql`) et organisation FlightMVC | Exécution de `sqlite3` + `PRAGMA foreign_key_check` | Textes simplifiés et alignés sur la structure `my-project` du cours |
| Correction d'erreurs & Sécurité | Claude | Correction des conflits Git (`routes.php`, `dashboard`, `style.css`), correction des `onsubmit` bloqués par CSP et du décalage horaire sur les KPI | Tests `curl` des codes `200`/`303`/`403`/`404`/`422` et test d'injection `role` | Suppression des `use` en double dans `routes.php` et ajout des commandes du jour dans `gargote.sql` |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Au départ, les notes mentionnaient PostgreSQL alors que le projet utilise SQLite, et `routes.php` contenait des imports en double après fusion (`Cannot use CustomerController because the name is already in use`), repéré immédiatement au lancement de `php -S` puis corrigé.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le pattern **PRG (Post/Redirect/Get)** avec jeton **CSRF** : après un `POST` réussi (ou en erreur), on sauvegarde le message et l'ancienne saisie en session puis on redirige en `GET`. Ainsi, si l'utilisateur appuie sur F5, le formulaire n'est jamais renvoyé une deuxième fois.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-08 | 3h | (ETU004352) CRUD Clients, Profil & mot de passe, Administration & `AuditLog`, tests `403`/`404` et test sécurité profil. | Finaliser et vérifier la partie ETU004221 (Produits, Commandes, Tableau de bord, Maquettes). | Conflit d'imports résolu dans `routes.php`. |
| 2026-12-09 | 2h | Fusion `origin/main`, thème `gargote3.jpg` + photos locales, correction des `onsubmit` pour CSP, tests E2E complets (Clients, Produits, Commandes, Dashboard, Corbeille). | Aucun. | Conflits Git résolus proprement. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004352 — `Aliah-hub`) | **Fait :** prérequis niveau 1, `gargote.sql`, `README`, `note-recherche-gargote.md`, tri/URL/état vide sur Clients, test 100 005 lignes (`77,99 ms`), PRG/CSRF/validation serveur, suppression logique et suppression définitive admin (`403`/`303`), Profil & mot de passe (avec test d'injection `role`), Administration & `AuditLog`, Fil d'Ariane, retours visuels et vérification du contraste WCAG. **Reste à faire :** Aucun (part ETU004352 terminée). |
| Membre 2 (ETU004221 — `sharone-tech`) | **Fait :** CRUD Catégories & Produits avec stock ; Commandes multi-lignes, droits et statuts ; recherche temporisée et filtres ; validations des formulaires ; tableau de bord avec 3 KPI et graphique configurable ; page `500` sans détail technique ; charte, composants communs et maquette ; vérification mobile et test externe. **Reste à faire :** Aucun (part ETU004221 terminée). |

---

## Bilan du binôme

**Points réussis :** Application complète et fonctionnelle en FlightMVC + SQLite : authentification sécurisée (`Argon2id`), 4 rôles protégés côté serveur (`403`), CRUD Clients/Catégories/Produits/Commandes multi-lignes, Corbeille + suppression définitive admin, Profil, Administration (`AuditLog`), Tableau de bord (3 KPI + graphique 7/30/90 jours) et design `gargote3.jpg`.

**Difficultés principales du projet :** La coordination sur Git (divergences et conflits dans `routes.php`, `dashboard/index.php` et `style.css`), l'activation des clés étrangères SQLite (`PRAGMA foreign_keys = ON;`), et la compatibilité CSP (`SecurityHeadersMiddleware`) avec les confirmations de suppression.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage MVC avec middlewares, protection CSRF + pattern PRG + validation serveur, contrôle d'accès par rôle et propriété des données, requêtes préparées PDO et jointures `JOIN` sans problème N+1.

**Points à reprendre avec l'enseignant :** Validation des choix sur la suppression logique (`deleted_at`) et l'ajout éventuel de la réinitialisation du mot de passe par e-mail (Niveau 3) pour la suite.
