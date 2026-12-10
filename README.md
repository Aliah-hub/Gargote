# Gargote — Application de gestion

C'est une application web pour gérer une **gargote**.
Elle permet de gérer les clients, les plats, les boissons et les commandes.
On utilise **FlightPHP (FlightMVC)** et une base de données **SQLite**.

## Le binôme

| Rôle | Nom et prénom | Numéro étudiant |
|---|---|---|
| Membre 1 | Aliah-hub | ETU004352 |
| Membre 2 | sharone-tech | ETU004221 |

## Ce qu'il faut sur l'ordinateur

- PHP 8.2 ou plus (avec `pdo_sqlite` et `sqlite3`)
- Composer
- SQLite 3

## Comment installer et lancer le projet

1. **Télécharger le projet et installer FlightPHP :**
   ```bash
   git clone https://github.com/Aliah-hub/Gargote.git
   cd Gargote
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

## Comptes de démonstration

Tous les comptes utilisent le mot de passe : `Gargote2026!`

| Rôle | E-mail |
|---|---|
| Administrateur | `admin@gargote.mg` |
| Gestionnaire | `gerant@gargote.mg` |
| Serveur 1 (utilisateur) | `ravo@gargote.mg` |
| Serveur 2 (utilisateur) | `miora@gargote.mg` |

## Envoi des e-mails

En local, le site n'envoie pas de vrais e-mails. Les liens de vérification et de mot de passe oublié sont écrits dans le fichier `app/log/emails.log`.

## Les fichiers du projet

- [note-recherche-gargote.md](cahier_de_charge/note-recherche-gargote.md) : nos réponses aux questions de recherche.
- [ROLES_ET_DROITS.md](cahier_de_charge/ROLES_ET_DROITS.md) : qui a le droit de faire quoi dans le site.
- [MODELE_DONNEES.md](cahier_de_charge/MODELE_DONNEES.md) : les tables et le schéma de la base de données.
- [ARCHITECTURE.md](cahier_de_charge/ARCHITECTURE.md) : les dossiers du site (modèle FlightMVC) et les règles de sécurité.
- [CONVENTIONS.md](cahier_de_charge/CONVENTIONS.md) : nos règles Git et le partage du travail à deux.
- [Flightphp-Avancement-20260712.md](cahier_de_charge/Flightphp-Avancement-20260712.md) : suivi niveau 1.
- [Flightphp-Avancement-20261208.md](cahier_de_charge/Flightphp-Avancement-20261208.md) : suivi niveau 2.
- [Avancement_binome_niveau3_partie1.md](cahier_de_charge/Avancement_binome_niveau3_partie1.md) : suivi niveau 3 partie 1.
- [gargote.sql](gargote.sql) : le fichier SQL pour créer les tables et les données de test.
