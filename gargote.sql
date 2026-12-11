-- ============================================================================
-- Base de données SQLite : Application de gestion Gargote
-- Architecture : FlightPHP (FlightMVC) + SQLite 3
-- Binôme : KOJA RAZAFITSOTRA Aliah Sakina (ETU004352) & ANDRIAMANGA Sharone (ETU004221)
-- ============================================================================

PRAGMA foreign_keys = ON;

-- Suppression préalable dans l'ordre inverse des dépendances
DROP TABLE IF EXISTS password_reset_requests;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS preferences_utilisateur;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

-- ============================================================================
-- 1. Table des utilisateurs (comptes et rôles)
-- ============================================================================
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    reset_token_hash TEXT NULL,
    reset_expires_at TEXT NULL,
    email_verified_at TEXT NULL,
    pending_email TEXT NULL,
    email_verification_token_hash TEXT NULL,
    email_verification_expires_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL
);

-- ============================================================================
-- 1 bis. Préférences personnelles des utilisateurs
-- ============================================================================
CREATE TABLE preferences_utilisateur (
    utilisateur_id INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg')),
    notifications_actives INTEGER NOT NULL DEFAULT 1 CHECK (notifications_actives IN (0, 1)),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================================
-- 2. Table des clients
-- ============================================================================
CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    email TEXT NULL,
    address TEXT NULL,
    notes TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL
);

-- ============================================================================
-- 3. Table des catégories de produits
-- ============================================================================
CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL
);

-- ============================================================================
-- 4. Table des produits (plats, grillades, boissons, desserts)
-- ============================================================================
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    description TEXT NULL,
    price_ariary INTEGER NOT NULL CHECK (price_ariary >= 0),
    stock_quantity INTEGER NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
    is_available INTEGER NOT NULL DEFAULT 1 CHECK (is_available IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- ============================================================================
-- 5. Table des commandes
-- ============================================================================
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_number TEXT NOT NULL UNIQUE,
    customer_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (status IN ('en_attente', 'en_preparation', 'servie', 'payee', 'annulee')),
    table_label TEXT NULL,
    total_ariary INTEGER NOT NULL DEFAULT 0 CHECK (total_ariary >= 0),
    notes TEXT NULL,
    submission_key_hash TEXT NULL,
    ordered_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- ============================================================================
-- 6. Table des lignes de commande
-- ============================================================================
CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price_ariary INTEGER NOT NULL CHECK (unit_price_ariary >= 0),
    line_total_ariary INTEGER NOT NULL CHECK (line_total_ariary >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- ============================================================================
-- 7. Historique des changements de statut des commandes (Niveau 3)
-- ============================================================================
CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    old_status TEXT NULL,
    new_status TEXT NOT NULL
        CHECK (new_status IN ('en_attente', 'en_preparation', 'servie', 'payee', 'annulee')),
    user_id INTEGER NULL,
    changed_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================================
-- 8. Table du journal des actions (AuditLog - Niveau avancé)
-- ============================================================================
CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NULL,
    details TEXT NULL,
    ip_address TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================================
-- 9. Table de limitation des demandes de réinitialisation (Niveau 3)
-- ============================================================================
CREATE TABLE password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip_address TEXT NULL,
    requested_at TEXT NOT NULL
);

-- ============================================================================
-- Index pour les recherches, tris, filtres et jointures côté serveur
-- ============================================================================
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_deleted ON users(deleted_at);

CREATE INDEX idx_customers_name ON customers(full_name);
CREATE INDEX idx_customers_deleted ON customers(deleted_at);

CREATE INDEX idx_categories_sort ON categories(sort_order);
CREATE INDEX idx_categories_deleted ON categories(deleted_at);

CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_name ON products(name);
CREATE INDEX idx_products_available ON products(is_available);
CREATE INDEX idx_products_deleted ON products(deleted_at);

CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status_date ON orders(status, ordered_at);
CREATE UNIQUE INDEX idx_orders_submission_key_hash ON orders(submission_key_hash);
CREATE INDEX idx_orders_deleted ON orders(deleted_at);

CREATE INDEX idx_order_lines_order ON order_lines(order_id);
CREATE INDEX idx_order_lines_product ON order_lines(product_id);
CREATE INDEX idx_order_status_history_order ON order_status_history(order_id, changed_at);

CREATE INDEX idx_audit_logs_user ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_created ON audit_logs(created_at);
CREATE INDEX idx_password_reset_email_date ON password_reset_requests(email, requested_at);

-- ============================================================================
-- Jeu de données de démonstration
-- Mot de passe de démonstration pour tous les comptes : Gargote2026!
-- ============================================================================

INSERT INTO users (id, full_name, email, password_hash, role, is_active, email_verified_at) VALUES
(1, 'Aliah Sakina (Admin)', 'admin@gargote.mg', '$argon2id$v=19$m=65536,t=4,p=1$OC9xWEFyUGk1QVo2REpsdA$4n3NfpBgSc9I01dKQSVvRe5ofPQV3gMADMAn0SrHvC4', 'administrateur', 1, datetime('now')),
(2, 'Sharone (Gestionnaire)', 'gerant@gargote.mg', '$argon2id$v=19$m=65536,t=4,p=1$OC9xWEFyUGk1QVo2REpsdA$4n3NfpBgSc9I01dKQSVvRe5ofPQV3gMADMAn0SrHvC4', 'gestionnaire', 1, datetime('now')),
(3, 'Ravo (Serveur 1)', 'ravo@gargote.mg', '$argon2id$v=19$m=65536,t=4,p=1$OC9xWEFyUGk1QVo2REpsdA$4n3NfpBgSc9I01dKQSVvRe5ofPQV3gMADMAn0SrHvC4', 'utilisateur', 1, datetime('now')),
(4, 'Miora (Serveur 2)', 'miora@gargote.mg', '$argon2id$v=19$m=65536,t=4,p=1$OC9xWEFyUGk1QVo2REpsdA$4n3NfpBgSc9I01dKQSVvRe5ofPQV3gMADMAn0SrHvC4', 'utilisateur', 1, datetime('now'));

INSERT INTO customers (id, full_name, phone, email, address, notes) VALUES
(1, 'Rakoto Jean', '034 12 345 67', 'rakoto.jean@mail.mg', 'Analakely, Antananarivo', 'Client régulier du midi'),
(2, 'Rasoa Lalaina', '033 45 678 90', 'rasoa.l@mail.mg', 'Andoharanofotsy', 'Sans piment'),
(3, 'Randria Hery', '032 98 765 43', NULL, 'Behoririka', 'Préfère les commandes à emporter'),
(4, 'Ravelo Fanja', '034 55 112 23', 'fanja.ravelo@mail.mg', 'Ambanidia', NULL),
(5, 'Andrianaivo Tovo', '038 11 223 34', NULL, 'Isoraka', 'Allergie aux arachides');

INSERT INTO categories (id, name, description, sort_order) VALUES
(1, 'Plats chauds', 'Plats traditionnels servis avec du riz et achards', 1),
(2, 'Grillades', 'Brochettes, côtelettes et poissons grillés au feu de bois', 2),
(3, 'Soupes & Minesao', 'Soupes chinoises, minesao et ravitoto', 3),
(4, 'Boissons', 'Jus naturels, ranonapango, sodas et eaux', 4),
(5, 'Desserts', 'Mofo gasy, bananes flambées et salades de fruits', 5);

INSERT INTO products (id, category_id, name, description, price_ariary, is_available) VALUES
(1, 1, 'Vary amin''anana sy hena kisoa', 'Riz aux brèdes et porc sauté', 8000, 1),
(2, 1, 'Ravitoto sy hena omby', 'Feuilles de manioc pilées au bœuf et riz blanc', 12000, 1),
(3, 1, 'Akoho rony', 'Bouillon de poulet fermier au gingembre et riz', 10000, 1),
(4, 2, 'Masikita omby (3 brochettes)', 'Brochettes de zébu marinées, achards et riz', 9000, 1),
(5, 2, 'Henan''omby ritra', 'Viande de zébu mijotée et dorée, servie avec riz', 11000, 1),
(6, 3, 'Minesao akoho', 'Nouilles sautées au poulet et légumes croquants', 9500, 1),
(7, 3, 'Soupe spéciale gargote', 'Bouillon garni, boulettes, œuf et ciboulette', 8500, 1),
(8, 4, 'Ranonapango frais', 'Eau de riz grillé servie fraîche (carafe 1L)', 2000, 1),
(9, 4, 'Jus de corossol naturel', 'Verre de jus pressé sans sucre ajouté', 3500, 1),
(10, 4, 'Soda local 33cl', 'Boisson gazeuse fraîche', 3000, 1),
(11, 5, 'Salade de fruits tropicaux', 'Mangue, ananas, papaye et menthe fraîche', 4000, 1),
(12, 5, 'Mofo akondro (portion de 3)', 'Beignets de banane chauds', 2500, 0);

UPDATE products SET stock_quantity = CASE WHEN is_available = 1 THEN 20 ELSE 0 END;

INSERT INTO orders (id, order_number, customer_id, user_id, status, table_label, total_ariary, notes, ordered_at) VALUES
(1, 'CMD-2026-0001', 1, 3, 'payee', 'Table 2', 20000, 'Bien chaud', datetime('now', '+3 hours', '-2 days')),
(2, 'CMD-2026-0002', 2, 3, 'payee', 'Table 4', 15500, 'Sans piment sur la table', datetime('now', '+3 hours', '-1 day')),
(3, 'CMD-2026-0003', 3, 4, 'servie', 'À emporter', 18000, NULL, datetime('now', '+3 hours', '-3 hours')),
(4, 'CMD-2026-0004', 4, 3, 'en_preparation', 'Table 1', 13000, NULL, datetime('now', '+3 hours', '-25 minutes')),
(5, 'CMD-2026-0005', 5, 4, 'en_attente', 'Table 5', 14000, 'Attention allergie arachides', datetime('now', '+3 hours', '-5 minutes')),
(6, 'CMD-2026-0006', 1, 3, 'payee', 'Table 3', 21500, 'Service midi', datetime('now', '+3 hours')),
(7, 'CMD-2026-0007', 2, 4, 'payee', 'Table 6', 20500, NULL, datetime('now', '+3 hours')),
(8, 'CMD-2026-0008', 4, 3, 'en_attente', 'À emporter', 12000, 'Sans oignon', datetime('now', '+3 hours'));

INSERT INTO order_lines (order_id, product_id, quantity, unit_price_ariary, line_total_ariary) VALUES
-- CMD-2026-0001 (20 000 Ar)
(1, 2, 1, 12000, 12000),
(1, 1, 1, 8000, 8000),
-- CMD-2026-0002 (15 500 Ar)
(2, 6, 1, 9500, 9500),
(2, 10, 2, 3000, 6000),
-- CMD-2026-0003 (18 000 Ar)
(3, 4, 2, 9000, 18000),
-- CMD-2026-0004 (13 000 Ar)
(4, 3, 1, 10000, 10000),
(4, 10, 1, 3000, 3000),
-- CMD-2026-0005 (14 000 Ar)
(5, 5, 1, 11000, 11000),
(5, 10, 1, 3000, 3000),
-- CMD-2026-0006 (21 500 Ar)
(6, 4, 2, 9000, 18000),
(6, 9, 1, 3500, 3500),
-- CMD-2026-0007 (19 500 Ar)
(7, 2, 1, 12000, 12000),
(7, 7, 1, 8500, 8500),
-- CMD-2026-0008 (12 000 Ar)
(8, 1, 1, 8000, 8000),
(8, 11, 1, 4000, 4000);

UPDATE products
SET stock_quantity = stock_quantity - COALESCE(
    (SELECT SUM(quantity) FROM order_lines WHERE order_lines.product_id = products.id),
    0
);

INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address) VALUES
(1, 'SEED_INIT', 'system', NULL, 'Initialisation du jeu de données de démonstration', '127.0.0.1'),
(3, 'ORDER_CREATE', 'order', 1, 'Création commande CMD-2026-0001', '127.0.0.1'),
(4, 'ORDER_CREATE', 'order', 5, 'Création commande CMD-2026-0005', '127.0.0.1');

