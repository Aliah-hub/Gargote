<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\models\Product;
use app\middlewares\AuthMiddleware;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Validator;
use flight\Engine;

class CatalogController
{
	public function __construct(private Engine $app)
	{
	}

	public function categories(): void
	{
		$this->app->render('catalog/categories', [
			'title' => 'Catégories — Gargote',
			'categories' => (new Category($this->app->db()))->all(),
			'userRole' => $_SESSION['user_role'] ?? '',
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function categoryForm(?string $id = null): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		$category = $id === null ? null : (new Category($this->app->db()))->find((int) $id);
		if ($id !== null && $category === null) {
			$this->notFound();
			return;
		}
		$this->app->render('catalog/category-form', [
			'title' => $category === null ? 'Nouvelle catégorie' : 'Modifier la catégorie',
			'category' => $category,
			'csrfToken' => Csrf::token(),
			'errors' => [],
			'old' => [],
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	public function saveCategory(?string $id = null): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		$data = $this->app->request()->data;
		if (!Csrf::verify($data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/categories/new');
			return;
		}
		$name = is_string($data['name'] ?? null) ? Validator::clean($data['name']) : '';
		$description = is_string($data['description'] ?? null) ? Validator::clean($data['description']) : '';
		$sortOrder = filter_var($data['sort_order'] ?? '0', FILTER_VALIDATE_INT);
		$model = new Category($this->app->db());
		$categoryId = $id === null ? null : (int) $id;
		$category = $categoryId === null ? null : $model->find($categoryId);
		if ($categoryId !== null && $category === null) {
			$this->notFound();
			return;
		}
		$errors = [];
		if ($name === '') {
			$errors['name'] = 'Saisissez le nom de la catégorie.';
		} elseif ($model->nameExists($name, $categoryId)) {
			$errors['name'] = 'Ce nom de catégorie est déjà utilisé.';
		}
		if ($sortOrder === false || $sortOrder < 0) {
			$errors['sort_order'] = 'L’ordre doit être un nombre positif ou nul.';
		}
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderCategoryForm($category, $errors, [
				'name' => $name,
				'description' => $description,
				'sort_order' => is_string($data['sort_order'] ?? null) ? $data['sort_order'] : '',
			]);
			return;
		}
		$model->save($categoryId, $name, $description, $sortOrder);
		Flash::set('success', 'Catégorie enregistrée.');
		$this->app->redirect('/categories');
	}

	public function deleteCategory(string $id): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
		} else {
			$model = new Category($this->app->db());
			$categoryId = (int) $id;
			if ($model->find($categoryId) === null) {
				$this->notFound();
				return;
			}
			if ($model->hasActiveProducts($categoryId)) {
				Flash::set('error', 'Déplacez ou supprimez les produits actifs de cette catégorie avant de la mettre à la corbeille.');
			} else {
				$model->softDelete($categoryId);
				Flash::set('success', 'Catégorie déplacée dans la corbeille.');
			}
		}
		$this->app->redirect('/categories');
	}

	public function products(): void
	{
		$query = $this->app->request()->query;
		$search = Validator::clean($query['q'] ?? '');
		$category = filter_var($query['category'] ?? '', FILTER_VALIDATE_INT);
		$lowStockOnly = ($query['stock'] ?? '') === 'low';
		$this->app->render('catalog/products', [
			'title' => 'Produits — Gargote',
			'products' => (new Product($this->app->db()))->all(
				$search,
				$category === false || $category === 0 ? null : $category,
				$lowStockOnly
			),
			'categories' => (new Category($this->app->db()))->all(),
			'search' => $search,
			'lowStockOnly' => $lowStockOnly,
			'selectedCategory' => $category === false ? '' : (string) $category,
			'userRole' => $_SESSION['user_role'] ?? '',
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function showProduct(string $id): void
	{
		$product = (new Product($this->app->db()))->find((int) $id);
		if ($product === null) {
			$this->notFound();
			return;
		}
		$this->app->render('catalog/product-detail', [
			'title' => $product['name'],
			'product' => $product,
			'userRole' => $_SESSION['user_role'] ?? '',
			'csrfToken' => Csrf::token(),
		]);
	}

	public function productForm(?string $id = null): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		$product = $id === null ? null : (new Product($this->app->db()))->find((int) $id);
		if ($id !== null && $product === null) {
			$this->notFound();
			return;
		}
		$this->app->render('catalog/product-form', [
			'title' => $product === null ? 'Nouveau produit' : 'Modifier le produit',
			'product' => $product,
			'categories' => (new Category($this->app->db()))->all(),
			'csrfToken' => Csrf::token(),
			'errors' => [],
			'old' => [],
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	public function saveProduct(?string $id = null): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		$data = $this->app->request()->data;
		if (!Csrf::verify($data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/products/new');
			return;
		}
		$name = is_string($data['name'] ?? null) ? Validator::clean($data['name']) : '';
		$description = is_string($data['description'] ?? null) ? Validator::clean($data['description']) : '';
		$categoryId = filter_var($data['category_id'] ?? '', FILTER_VALIDATE_INT);
		$price = filter_var($data['price_ariary'] ?? '', FILTER_VALIDATE_INT);
		$stock = filter_var($data['stock_quantity'] ?? '', FILTER_VALIDATE_INT);
		$model = new Product($this->app->db());
		$productId = $id === null ? null : (int) $id;
		$product = $productId === null ? null : $model->find($productId);
		if ($productId !== null && $product === null) {
			$this->notFound();
			return;
		}
		$category = $categoryId === false ? null : (new Category($this->app->db()))->find($categoryId);
		$errors = [];
		if ($name === '') {
			$errors['name'] = 'Saisissez le nom du produit.';
		}
		if ($price === false || $price < 0) {
			$errors['price_ariary'] = 'Saisissez un prix entier positif ou nul.';
		}
		if ($stock === false || $stock < 0) {
			$errors['stock_quantity'] = 'Saisissez une quantité en stock positive ou nulle.';
		}
		if ($category === null) {
			$errors['category_id'] = 'Sélectionnez une catégorie valide.';
		}
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderProductForm($product, $errors, [
				'name' => $name,
				'category_id' => is_scalar($data['category_id'] ?? null) ? (string) $data['category_id'] : '',
				'price_ariary' => is_scalar($data['price_ariary'] ?? null) ? (string) $data['price_ariary'] : '',
				'stock_quantity' => is_scalar($data['stock_quantity'] ?? null) ? (string) $data['stock_quantity'] : '',
				'description' => $description,
				'is_available' => isset($data['is_available']),
			]);
			return;
		}
		$model->save($productId, $categoryId, $name, $description, $price, $stock, isset($data['is_available']));
		Flash::set('success', 'Produit enregistré.');
		$this->app->redirect('/products');
	}

	public function deleteProduct(string $id): void
	{
		if (!$this->managerOnly()) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
		} else {
			$model = new Product($this->app->db());
			if ($model->find((int) $id) === null) {
				$this->notFound();
				return;
			}
			$model->softDelete((int) $id);
			Flash::set('success', 'Produit déplacé dans la corbeille.');
		}
		$this->app->redirect('/products');
	}

	private function managerOnly(): bool
	{
		return AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur']);
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('errors/404', ['title' => 'Page introuvable (404)']);
	}

	private function renderCategoryForm(?array $category, array $errors, array $old): void
	{
		$this->app->render('catalog/category-form', [
			'title' => $category === null ? 'Nouvelle catégorie' : 'Modifier la catégorie',
			'category' => $category,
			'csrfToken' => Csrf::token(),
			'errors' => $errors,
			'old' => $old,
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	private function renderProductForm(?array $product, array $errors, array $old): void
	{
		$this->app->render('catalog/product-form', [
			'title' => $product === null ? 'Nouveau produit' : 'Modifier le produit',
			'product' => $product,
			'categories' => (new Category($this->app->db()))->all(),
			'csrfToken' => Csrf::token(),
			'errors' => $errors,
			'old' => $old,
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}
}
