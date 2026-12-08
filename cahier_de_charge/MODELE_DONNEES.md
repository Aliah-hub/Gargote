# Modèle de données — Gargote (SQLite)

Ce fichier explique les tables de la base de données SQLite (`gargote.sql`).
On active les liens entre tables avec `PRAGMA foreign_keys = ON;`.

## 1. Le schéma des tables

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "prend"
    USERS ||--o{ AUDIT_LOGS : "fait"
    CUSTOMERS ||--o{ ORDERS : "passe"
    CATEGORIES ||--o{ PRODUCTS : "contient"
    ORDERS ||--|{ ORDER_LINES : "a"
    PRODUCTS ||--o{ ORDER_LINES : "est dans"

    USERS {
        INTEGER id PK
        TEXT full_name
        TEXT email UK
        TEXT password_hash
        TEXT role
        INTEGER is_active
        TEXT reset_token_hash
        TEXT reset_expires_at
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at
    }

    CUSTOMERS {
        INTEGER id PK
        TEXT full_name
        TEXT phone UK
        TEXT email
        TEXT address
        TEXT notes
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at
    }

    CATEGORIES {
        INTEGER id PK
        TEXT name UK
        TEXT description
        INTEGER sort_order
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at
    }

    PRODUCTS {
        INTEGER id PK
        INTEGER category_id FK
        TEXT name
        TEXT description
        INTEGER price_ariary
        INTEGER stock_quantity
        INTEGER is_available
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at
    }

    ORDERS {
        INTEGER id PK
        TEXT order_number UK
        INTEGER customer_id FK
        INTEGER user_id FK
        TEXT status
        TEXT table_label
        INTEGER total_ariary
        TEXT notes
        TEXT ordered_at
        TEXT updated_at
        TEXT deleted_at
    }

    ORDER_LINES {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER product_id FK
        INTEGER quantity
        INTEGER unit_price_ariary
        INTEGER line_total_ariary
    }

    AUDIT_LOGS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT action
        TEXT entity_type
        INTEGER entity_id
        TEXT details
        TEXT ip_address
        TEXT created_at
    }
```

## 2. Les 7 tables en détail

### `users` (les comptes)
Garde les personnes qui utilisent le site.
- `id` : numéro unique (`PRIMARY KEY`).
- `full_name` : nom complet (`NOT NULL`).
- `email` : adresse email unique (`UNIQUE`, `NOT NULL`).
- `password_hash` : mot de passe haché (jamais en clair).
- `role` : `'utilisateur'`, `'gestionnaire'` ou `'administrateur'`.
- `is_active` : `1` si actif, `0` si bloqué.
- `reset_token_hash`, `reset_expires_at` : pour le mot de passe oublié.
- `created_at`, `updated_at`, `deleted_at` : dates de création, modification et suppression.

### `customers` (les clients)
Garde les clients de la gargote.
- `id` : numéro unique (`PRIMARY KEY`).
- `full_name` : nom du client (`NOT NULL`).
- `phone` : téléphone unique (`UNIQUE`, `NOT NULL`).
- `email`, `address`, `notes` : infos en plus (peuvent être vides).
- `created_at`, `updated_at`, `deleted_at` : dates.

### `categories` (les catégories)
Exemple : *Plats chauds*, *Grillades*, *Boissons*, *Desserts*.
- `id` : numéro unique (`PRIMARY KEY`).
- `name` : nom unique de la catégorie (`UNIQUE`, `NOT NULL`).
- `description` : texte court.
- `sort_order` : ordre d'affichage.
- `created_at`, `updated_at`, `deleted_at` : dates.

### `products` (les plats et boissons)
- `id` : numéro unique (`PRIMARY KEY`).
- `category_id` : lien vers `categories(id)` (`ON DELETE RESTRICT`).
- `name` : nom du plat (`NOT NULL`).
- `description` : détails du plat.
- `price_ariary` : prix en Ariary (nombre entier `>= 0`).
- `stock_quantity` : quantité disponible (`>= 0`), diminuée à la création d'une commande et rendue si elle est annulée.
- `is_available` : `1` si disponible, `0` sinon.
- `created_at`, `updated_at`, `deleted_at` : dates.

### `orders` (les commandes)
Un client peut passer plusieurs commandes.
- `id` : numéro unique (`PRIMARY KEY`).
- `order_number` : code unique, comme `CMD-2026-0001`.
- `customer_id` : lien vers `customers(id)` (`ON DELETE RESTRICT`).
- `user_id` : lien vers `users(id)` (`ON DELETE RESTRICT`, le serveur qui a saisi la commande).
- `status` : `'en_attente'`, `'en_preparation'`, `'servie'`, `'payee'` ou `'annulee'`.
- `table_label` : exemple `Table 2` ou `À emporter`.
- `total_ariary` : total à payer en Ariary (`>= 0`).
- `notes` : remarque du client.
- `ordered_at`, `updated_at`, `deleted_at` : dates.

### `order_lines` (les lignes d'une commande)
Une commande a une ou plusieurs lignes. Chaque ligne concerne un plat.
- `id` : numéro unique (`PRIMARY KEY`).
- `order_id` : lien vers `orders(id)` (`ON DELETE CASCADE`).
- `product_id` : lien vers `products(id)` (`ON DELETE RESTRICT`).
- `quantity` : quantité (`> 0`).
- `unit_price_ariary` : prix du plat au moment de la commande.
- `line_total_ariary` : `quantity * unit_price_ariary`.

### `audit_logs` (le journal des actions)
Sert à noter qui a fait quoi (connexion, suppression, changement de rôle).
- `id` : numéro unique (`PRIMARY KEY`).
- `user_id` : lien vers `users(id)` (`ON DELETE SET NULL`).
- `action` : nom de l'action (ex. `ORDER_CREATE`).
- `entity_type` et `entity_id` : quel élément a été touché.
- `details`, `ip_address`, `created_at` : infos utiles.

## 3. Règles simples de la base

1. **On ne supprime pas vraiment les clients ni les plats** : on remplit `deleted_at`. Comme ça, les anciennes commandes gardent leurs infos.
2. **On garde le prix dans `order_lines`** : si le prix d'un plat change demain, les vieilles commandes gardent le bon prix.
3. **On met des index** sur les colonnes souvent cherchées (`full_name`, `name`, `status`, `deleted_at`) pour que les listes restent rapides même avec beaucoup de lignes.
