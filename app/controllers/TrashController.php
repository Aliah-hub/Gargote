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
		$baseDeDonnees = $this->app->db();
		$baseDeDonnees->beginTransaction();
		try {
			if (!$model->restore($itemId)) {
				$baseDeDonnees->rollBack();
				Flash::set('error', $this->messageErreurRestauration($type));
				$this->app->redirect('/trash');
				return;
			}
			(new AuditLog($baseDeDonnees))->log(
				$_SESSION['user_id'] ?? null,
				'TRASH_RESTORE',
				$type,
				$itemId,
				'Restauration depuis la corbeille',
				$_SERVER['REMOTE_ADDR'] ?? null
			);
			$baseDeDonnees->commit();
		} catch (PDOException) {
			if ($baseDeDonnees->inTransaction()) {
				$baseDeDonnees->rollBack();
			}
			Flash::set('error', 'La restauration ou son inscription au journal a échoué. Aucun changement n’a été conservé.');
			$this->app->redirect('/trash');
			return;
		}
		Flash::set('success', 'Élément restauré.');
		$this->app->redirect('/trash');
	}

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
		$baseDeDonnees = $this->app->db();
		$baseDeDonnees->beginTransaction();
		try {
			$requeteSuppression = $baseDeDonnees->prepare("DELETE FROM {$table} WHERE id = :id AND deleted_at IS NOT NULL");
			$requeteSuppression->execute(['id' => $itemId]);
			if ($requeteSuppression->rowCount() === 0) {
				$baseDeDonnees->rollBack();
				Flash::set('error', 'Élément introuvable dans la corbeille.');
				$this->app->redirect('/trash');
				return;
			}
			(new AuditLog($baseDeDonnees))->log(
				$_SESSION['user_id'] ?? null,
				'TRASH_FORCE_DELETE',
				$type,
				$itemId,
				'Suppression définitive depuis la corbeille',
				$_SERVER['REMOTE_ADDR'] ?? null
			);
			$baseDeDonnees->commit();
		} catch (PDOException) {
			if ($baseDeDonnees->inTransaction()) {
				$baseDeDonnees->rollBack();
			}
			Flash::set('error', 'Suppression définitive impossible : des données liées existent ou le journal n’a pas pu être écrit.');
			$this->app->redirect('/trash');
			return;
		}

		Flash::set('success', 'Élément supprimé définitivement.');
		$this->app->redirect('/trash');
	}

	private function messageErreurRestauration(string $type): string
	{
		if ($type === 'products') {
			return 'Impossible de restaurer ce produit : vérifiez qu’il est encore dans la corbeille et restaurez d’abord sa catégorie.';
		}

		return 'Élément introuvable dans la corbeille ou déjà restauré.';
	}

	private function managerOnly(): bool
	{
		return AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur']);
	}
}
