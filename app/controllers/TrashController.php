<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Order;
use app\models\Product;
use app\middlewares\AuthMiddleware;
use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;

class TrashController
{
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
			'categories' => Category::class,
			'products' => Product::class,
			'orders' => Order::class,
		];
		if (!isset($models[$type])) {
			$this->app->response()->status(404);
			$this->app->render('errors/404', ['title' => 'Page introuvable (404)']);
			return;
		}
		$modelClass = $models[$type];
		$model = new $modelClass($this->app->db());
		if (!$model->restore((int) $id)) {
			Flash::set('error', 'Élément introuvable ou catégorie parente supprimée. Restaurez d’abord la catégorie.');
			$this->app->redirect('/trash');
			return;
		}
		Flash::set('success', 'Élément restauré.');
		$this->app->redirect('/trash');
	}

	private function managerOnly(): bool
	{
		return AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur']);
	}
}
