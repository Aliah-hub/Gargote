# Gargote — Application de gestion

C'est une application web pour gérer une **gargote**.
Elle permet de gérer les clients, les plats, les boissons et les commandes.
On utilise **FlightPHP (FlightMVC)** et une base de données **SQLite**.

## Le binôme

| Rôle | Nom et prénom | Numéro étudiant |
|---|---|---|
| Membre 1 | KOJA RAZAFITSOTRA Aliah Sakina | ETU004352 |
| Membre 2 | ANDRIAMANGA Sharone | ETU004221 |

## Ce qu'il faut sur l'ordinateur

- PHP 8.2 ou plus (avec `pdo_sqlite` et `sqlite3`)
- Composer
- SQLite 3

## Comment installer et lancer le projet

1. **Télécharger le projet et installer FlightPHP :**
   ```bash
   git clone https://github.com/Aliah-hub/Gargote.git
   cd GARGOTE
   composer install
   ```

2. **Créer la base de données avec `gargote.sql` :**
   ```bash
   mkdir -p database
   sqlite3 database/gargote.db < gargote.sql
   ```

3. **Lancer le site en local :**
   ```bash
   php -S localhost:8000 -t public
   ```
   Ensuite, ouvrir `http://localhost:8000` dans le navigateur.

## Les fichiers du projet

- [note-recherche-gargote.md](file:///home/aliah/Documents/GARGOTE/note-recherche-gargote.md) : nos réponses aux questions de recherche.
- [ROLES_ET_DROITS.md](file:///home/aliah/Documents/GARGOTE/ROLES_ET_DROITS.md) : qui a le droit de faire quoi dans le site.
- [MODELE_DONNEES.md](file:///home/aliah/Documents/GARGOTE/MODELE_DONNEES.md) : les tables et le schéma de la base de données.
- [ARCHITECTURE.md](file:///home/aliah/Documents/GARGOTE/ARCHITECTURE.md) : les dossiers du site (modèle FlightMVC) et les règles de sécurité.
- [CONVENTIONS.md](file:///home/aliah/Documents/GARGOTE/CONVENTIONS.md) : nos règles Git et le partage du travail à deux.
- [Flightphp-Avancement-20260712.md](file:///home/aliah/Documents/GARGOTE/Flightphp-Avancement-20260712.md) : notre fiche de suivi.
- [gargote.sql](file:///home/aliah/Documents/GARGOTE/gargote.sql) : le fichier SQL pour créer les tables et les données de test.

## Ce qu'on doit montrer le jour de la démo

1. Créer un compte et se connecter.
2. Ajouter un client et une commande.
3. Filtrer et trier une liste.
4. Essayer une action interdite et voir le refus (page 403).
5. Supprimer un élément avec confirmation.
6. Ouvrir le tableau de bord et voir les chiffres.
