<?php

declare(strict_types=1);

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/**
 * @var array  $config
 * @var Engine $app
 */
$ds = DIRECTORY_SEPARATOR;

// Démarrage sécurisé de la session PHP (hors CLI)
if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_start();
}

// Configuration Tracy (journaux dans app/log)
Debugger::enable(Debugger::Production);
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log';
Debugger::$strictMode = true;
if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
	new TracyExtensionLoader($app);
}

// Connexion PDO SQLite avec activation des clés étrangères
$dbPath = $config['database']['file_path'];
$dsn = 'sqlite:' . $dbPath;
$pdoClass = Debugger::$showBar === true ? PdoQueryCapture::class : PdoWrapper::class;

$app->register('db', $pdoClass, [$dsn, null, null, [
	PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
	PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	PDO::ATTR_EMULATE_PREPARES => false,
]]);

// Activer les clés étrangères SQLite à chaque requête
$app->db()->exec('PRAGMA foreign_keys = ON;');

$productColumns = $app->db()->query('PRAGMA table_info(products)')->fetchAll();
if (!in_array('stock_quantity', array_column($productColumns, 'name'), true)) {
	$app->db()->exec(
		'ALTER TABLE products ADD COLUMN stock_quantity INTEGER NOT NULL DEFAULT 20 CHECK (stock_quantity >= 0)'
	);
	$app->db()->exec('UPDATE products SET stock_quantity = 0 WHERE is_available = 0');
	$app->db()->exec(
		'UPDATE products
		 SET stock_quantity = stock_quantity - COALESCE(
			(SELECT SUM(quantity) FROM order_lines WHERE order_lines.product_id = products.id), 0
		 )'
	);
}

// Page 404 personnalisée (respecte le code HTTP 404)
$app->map('notFound', function () use ($app): void {
	$app->response()->status(404);
	$app->render('errors/404', [
		'title' => 'Page introuvable (404)',
	]);
});

$app->map('error', function (\Throwable $error) use ($app): void {
	$app->response()->status(500);
	$app->render('errors/500', [
		'title' => 'Erreur serveur (500)',
	]);
});

