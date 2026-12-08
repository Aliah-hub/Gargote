<?php

declare(strict_types=1);

namespace app\controllers;

use app\middlewares\AuthMiddleware;
use app\models\AuditLog;
use app\models\Category;
use app\models\Customer;
use app\models\Order;
use app\models\Product;
use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;
use PDOException;

class TrashController
{
	private const ALLOWED_TABLES = [
		'customers' => 'customers',
		'categories' => 'categories',
		'products' => 'products',
		'orders' => 'orders',
	];

	public function __construct(private Engine $app)
	{
	}

	public function index(): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		$this->app->render('trash/index', [
			'title' => 'Corbeille — Gargote',
			'customers' => (new Customer($this->app->db()))->trash(),
			'categories' => (new Category($this->app->db()))->trash(),
			'products' => (new Product($this->app->db()))->trash(),
			'orders' => (new Order($this->app->db()))->trash(),
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	public function restore(string $type, string $id): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/trash');
			return;
		}
		$models = [
			'customers' => Customer::class,
			'categories' => Category::class,
			'products' => Product::class,
			'orders' => Order::class,
		];
		if (!isset($models[$type])) {
			$this->app->notFound();
			return;
		}
		$itemId = filter_var($id, FILTER_VALIDATE_INT);
		if ($itemId === false || $itemId < 1) {
			$this->app->notFound();
			return;
		}
		$modelClass = $models[$type];
		$model = new $modelClass($this->app->db());
		if (!$model->restore($itemId)) {
			Flash::set('error', 'Élément introuvable ou catégorie parente supprimée. Restaurez d’abord la catégorie.');
			$this->app->redirect('/trash');
			return;
		}
		(new AuditLog($this->app->db()))->log(
			$_SESSION['user_id'] ?? null,
			'TRASH_RESTORE',
			$type,
			$itemId,
			'Restauration depuis la corbeille',
			$_SERVER['REMOTE_ADDR'] ?? null
		);
		Flash::set('success', 'Élément restauré.');
		$this->app->redirect('/trash');
	}

	/**
	 * Suppression définitive réservée strictement à l'administrateur (ETU004352).
	 */
	public function forceDelete(string $type, string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['administrateur'])) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/trash');
			return;
		}
		if (!isset(self::ALLOWED_TABLES[$type])) {
			$this->app->notFound();
			return;
		}
		$itemId = filter_var($id, FILTER_VALIDATE_INT);
		if ($itemId === false || $itemId < 1) {
			$this->app->notFound();
			return;
		}

		$table = self::ALLOWED_TABLES[$type];
		try {
			$stmt = $this->app->db()->prepare("DELETE FROM {$table} WHERE id = :id AND deleted_at IS NOT NULL");
			$stmt->execute(['id' => $itemId]);
		} catch (PDOException) {
			Flash::set('error', 'Impossible de supprimer définitivement cet élément car d\'autres données y sont liées.');
			$this->app->redirect('/trash');
			return;
		}

		if ($stmt->rowCount() === 0) {
			Flash::set('error', 'Élément introuvable dans la corbeille.');
			$this->app->redirect('/trash');
			return;
		}

		(new AuditLog($this->app->db()))->log(
			$_SESSION['user_id'] ?? null,
			'FORCE_DELETE',
			$type,
			$itemId,
			'Suppression définitive depuis la corbeille',
			$_SERVER['REMOTE_ADDR'] ?? null
		);
		Flash::set('success', 'Élément supprimé définitivement.');
		$this->app->redirect('/trash');
	}

	private function managerOnly(): bool
	{
		return AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur']);
	}
}
