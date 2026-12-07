# Règles de travail et partage du binôme

## 1. Règles Git

- **La branche `main`** doit toujours marcher. On ne pousse pas de code cassé dessus.
- **Une branche par tâche** :
  - `feat/nom-tache` pour ajouter quelque chose (exemple : `feat/crud-clients`).
  - `fix/nom-bug` pour corriger un bug (exemple : `fix/page-404`).
  - `docs/nom-doc` pour modifier la documentation.
- **Messages de commit simples et clairs** :
  - `feat: ajout de la liste des clients`
  - `fix: correction du filtre sur les commandes`
  - `docs: mise a jour du fichier README`
- **Vérification à deux** : chacun teste le travail de l'autre avant de le mettre sur `main`.

## 2. Règles pour le code PHP

- Bien indenter le code (4 espaces).
- Toujours protéger les textes affichés en HTML avec `htmlspecialchars()`.
- Toujours utiliser des requêtes préparées PDO pour parler à SQLite.
- Ne jamais envoyer `vendor/`, `.env` ou les fichiers `.db` sur GitHub.

## 3. Partage équitable du travail

Le travail est coupé en deux parts égales :

### Membre 1 — KOJA RAZAFITSOTRA Aliah Sakina (`ETU004352`)
1. **Git et base de données** : dépôt Git, `.gitignore`, tables `users`, `customers`, `audit_logs`.
2. **Connexion et droits** : inscription, connexion (`Argon2id`), déconnexion, `AuthMiddleware` (4 rôles) et jeton CSRF.
3. **Pages Clients** : liste avec pages/recherche/tri, fiche client avec ses commandes, formulaire ajout/modif, suppression logique.
4. **Profil et Admin** : page profil (changer mot de passe), gestion des comptes et des rôles (admin), journal des actions.
5. **Tests et README** : rédaction du `README.md` et tests de sécurité (vérifier les erreurs 403 et 404).

### Membre 2 — ANDRIAMANGA Sharone (`ETU004221`)
1. **Squelette FlightMVC** : installer FlightPHP, brancher SQLite (`services.php`), remplir `routes.php`, créer les pages 403, 404 et 500.
2. **Base de données (Carte et Commandes)** : tables `categories`, `products`, `orders`, `order_lines` et index SQLite.
3. **Pages Catégories et Plats** : liste avec filtres et tri, fiche plat, formulaire ajout/modif, suppression logique.
4. **Pages Commandes** : créer une commande avec plusieurs plats, calculer le total en Ariary, changer le statut, fiche détail.
5. **Tableau de bord, Maquettes et Corbeille** : tableau de bord (3 chiffres + 1 graphique), maquettes des écrans, corbeille pour restaurer.
