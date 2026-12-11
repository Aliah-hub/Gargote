<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\models\OrderLine;
use app\middlewares\AuthMiddleware;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Validator;
use flight\Engine;
use DateTimeImmutable;
use InvalidArgumentException;

class OrderController
{
	public function __construct(private Engine $app)
	{
	}

	public function index(): void
	{
		$query = $this->app->request()->query;
		$model = new Order($this->app->db());
		$search = is_string($query['q'] ?? null) ? Validator::clean($query['q']) : '';
		$status = is_string($query['status'] ?? null) ? Validator::clean($query['status']) : '';
		$validStatuses = ['en_attente', 'en_preparation', 'servie', 'payee', 'annulee'];
		if (!in_array($status, $validStatuses, true)) {
			$status = '';
		}
		$dateFrom = $this->validDate($query['date_from'] ?? '');
		$dateTo = $this->validDate($query['date_to'] ?? '');
		if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
			$dateFrom = '';
			$dateTo = '';
		}
		$categoryId = filter_var($query['category'] ?? '', FILTER_VALIDATE_INT);
		$categoryId = $categoryId !== false && $categoryId > 0 ? $categoryId : null;
		$overdueOnly = ($query['overdue'] ?? '') === '1';
		$sort = is_string($query['sort'] ?? null) ? $query['sort'] : 'ordered_at';
		$sortColumns = ['order_number', 'customer_name', 'status', 'total_ariary', 'ordered_at'];
		if (!in_array($sort, $sortColumns, true)) {
			$sort = 'ordered_at';
		}
		$direction = ($query['dir'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
		$this->app->render('orders/index', [
			'title' => 'Commandes — Gargote',
			'orders' => $model->all(
				(int) $_SESSION['user_id'],
				$this->isManager(),
				$search,
				$status,
				$dateFrom,
				$dateTo,
				$categoryId,
				$sort,
				$direction,
				$overdueOnly
			),
			'search' => $search,
			'status' => $status,
			'dateFrom' => $dateFrom,
			'dateTo' => $dateTo,
			'categoryId' => $categoryId,
			'overdueOnly' => $overdueOnly,
			'sort' => $sort,
			'direction' => $direction,
			'categories' => $model->categories(),
			'userRole' => $_SESSION['user_role'] ?? '',
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function show(string $id): void
	{
		$orderModel = new Order($this->app->db());
		$orderId = (int) $id;
		$order = $orderModel->find($orderId, (int) $_SESSION['user_id'], $this->isManager());
		if ($order === null) {
			$this->denyOrNotFound($orderModel, $orderId);
			return;
		}
		$this->app->render('orders/show', [
			'title' => 'Commande ' . $order['order_number'],
			'order' => $order,
			'lines' => (new OrderLine($this->app->db()))->forOrder($orderId),
			'statusHistory' => $orderModel->statusHistory($orderId),
			'userRole' => $_SESSION['user_role'] ?? '',
			'canEdit' => !in_array($order['status'], ['payee', 'annulee'], true)
				&& ($this->isManager() || ((int) $order['user_id'] === (int) $_SESSION['user_id'] && $order['status'] === 'en_attente')),
			'csrfToken' => Csrf::token(),
		]);
	}

	public function form(?string $id = null): void
	{
		$model = new Order($this->app->db());
		$order = null;
		$lines = [];
		if ($id !== null) {
			$order = $model->find((int) $id, (int) $_SESSION['user_id'], $this->isManager());
			if (
				$order === null
				|| in_array($order['status'], ['payee', 'annulee'], true)
				|| (!$this->isManager() && $order['status'] !== 'en_attente')
			) {
				if ($order === null) {
					$this->denyOrNotFound($model, (int) $id);
				} else {
					$this->app->response()->status(403);
					$this->app->render('errors/403', ['title' => 'Accès refusé (403)']);
				}
				return;
			}
			$lines = (new OrderLine($this->app->db()))->forOrder((int) $id);
		}
		$this->renderForm($order, $lines);
	}

	public function save(?string $id = null): void
	{
		$data = $this->app->request()->data;
		if (!Csrf::verify($data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/orders/new');
			return;
		}
		$model = new Order($this->app->db());
		$submissionToken = null;
		if ($id === null) {
			$submittedToken = $data['submission_key'] ?? null;
			$submissionToken = is_string($submittedToken) && preg_match('/\A[a-f0-9]{64}\z/', $submittedToken)
				? $submittedToken
				: bin2hex(random_bytes(32));
			$existingOrderId = $model->findBySubmissionKey(
				hash('sha256', $submissionToken),
				(int) $_SESSION['user_id']
			);
			if ($existingOrderId !== null) {
				$this->app->redirect('/orders/' . $existingOrderId);
				return;
			}
		}
		$customerId = filter_var($data['customer_id'] ?? '', FILTER_VALIDATE_INT);
		$old = [
			'customer_id' => is_scalar($data['customer_id'] ?? null) ? (string) $data['customer_id'] : '',
			'table_label' => is_string($data['table_label'] ?? null) ? Validator::clean($data['table_label']) : '',
			'notes' => is_string($data['notes'] ?? null) ? Validator::clean($data['notes']) : '',
			'items' => is_array($data['items'] ?? null) ? $data['items'] : [],
		];
		$errors = [];
		$validCustomers = array_map('intval', array_column($model->customers(), 'id'));
		if ($customerId === false || !in_array($customerId, $validCustomers, true)) {
			$errors['customer_id'] = 'Sélectionnez un client valide.';
		}
		$order = null;
		$lines = [];
		if ($id !== null) {
			$order = $model->find((int) $id, (int) $_SESSION['user_id'], $this->isManager());
			if ($order === null) {
				$this->denyOrNotFound($model, (int) $id);
				return;
			}
			if (in_array($order['status'], ['payee', 'annulee'], true)) {
				$this->app->response()->status(403);
				$this->app->render('errors/403', ['title' => 'Accès refusé (403)']);
				return;
			}
			if (!$this->isManager() && $order['status'] !== 'en_attente') {
				$this->app->response()->status(403);
				$this->app->render('errors/403', ['title' => 'Accès refusé (403)']);
				return;
			}
			$lines = (new OrderLine($this->app->db()))->forOrder((int) $id);
		}
		$productStocks = [];
		foreach ($model->availableProducts($id === null ? null : (int) $id) as $product) {
			$productStocks[(int) $product['id']] = (int) $product['stock_quantity'];
		}
		$items = $old['items'];
		$hasValidItem = false;
		foreach ($items as $index => $item) {
			if (!is_array($item)) {
				$errors['items_' . $index] = 'Sélectionnez un produit et une quantité valide.';
				continue;
			}
			$productId = filter_var($item['product_id'] ?? '', FILTER_VALIDATE_INT);
			$quantity = filter_var($item['quantity'] ?? '', FILTER_VALIDATE_INT);
			if (($productId === false || $productId <= 0) && ($quantity === false || $quantity <= 0)) {
				continue;
			}
			if ($productId === false || $productId <= 0 || $quantity === false || $quantity <= 0 || $quantity > 1000) {
				$errors['items_' . $index] = 'Sélectionnez un produit et une quantité entre 1 et 1000.';
			} elseif (!isset($productStocks[$productId])) {
				$errors['items_' . $index] = 'Ce produit n’est pas disponible.';
			} elseif ($quantity > $productStocks[$productId]) {
				$errors['items_' . $index] = 'Le stock disponible est de ' . $productStocks[$productId] . '.';
			} else {
				$hasValidItem = true;
			}
		}
		if (!$hasValidItem && !isset($errors['items_0'])) {
			$errors['items'] = 'Ajoutez au moins un produit avec une quantité valide.';
		}
		if ($errors !== []) {
			$this->app->response()->status(422);
			$this->renderForm($order, $lines, $errors, $old, $submissionToken);
			return;
		}
		try {
			if ($id === null) {
				$orderId = $model->create(
					$customerId,
					(int) $_SESSION['user_id'],
					$old['table_label'],
					$old['notes'],
					$items,
					hash('sha256', (string) $submissionToken)
				);
			} else {
				$orderId = (int) $id;
				$order = $model->find($orderId, (int) $_SESSION['user_id'], $this->isManager());
				if (
					$order === null
					|| in_array($order['status'], ['payee', 'annulee'], true)
					|| (!$this->isManager() && $order['status'] !== 'en_attente')
				) {
					if ($order === null) {
						$this->denyOrNotFound($model, $orderId);
					} else {
						$this->app->response()->status(403);
						$this->app->render('errors/403', ['title' => 'Accès refusé (403)']);
					}
					return;
				}
				$model->update(
					$orderId,
					$customerId,
					$old['table_label'],
					$old['notes'],
					$items
				);
			}
		} catch (InvalidArgumentException $error) {
			$this->app->response()->status(422);
			$errorIndex = 0;
			foreach ($items as $index => $item) {
				if (is_array($item) && (int) ($item['product_id'] ?? 0) > 0) {
					$errorIndex = (int) $index;
					break;
				}
			}
			$this->renderForm(
				$order,
				$lines,
				['items_' . $errorIndex => $error->getMessage()],
				$old,
				$submissionToken
			);
			return;
		}
		Flash::set('success', 'Commande enregistrée.');
		$this->app->redirect('/orders/' . $orderId);
	}

	public function cancel(string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur'])) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
		} else {
			$model = new Order($this->app->db());
			if ($model->find((int) $id, (int) $_SESSION['user_id'], true) === null) {
				$this->notFound();
				return;
			}
			if ($model->cancel((int) $id, (int) $_SESSION['user_id'])) {
				Flash::set('success', 'Commande annulée.');
			} else {
				Flash::set('error', 'Cette commande est déjà annulée ou payée.');
			}
		}
		$this->app->redirect('/orders');
	}

	public function updateStatus(string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur'])) {
			return;
		}
		$data = $this->app->request()->data;
		if (!Csrf::verify($data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/orders/' . $id);
			return;
		}
		$status = is_string($data['status'] ?? null) ? $data['status'] : '';
		$model = new Order($this->app->db());
		if ($model->find((int) $id, (int) $_SESSION['user_id'], true) === null) {
			$this->notFound();
			return;
		}
		if (!$model->updateStatus((int) $id, $status, (int) $_SESSION['user_id'])) {
			Flash::set('error', 'Ce changement de statut n’est pas autorisé.');
			$this->app->redirect('/orders/' . $id);
			return;
		}
		Flash::set('success', 'Statut de la commande mis à jour.');
		$this->app->redirect('/orders/' . $id);
	}

	public function delete(string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur'])) {
			return;
		}
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
		} else {
			$model = new Order($this->app->db());
			if ($model->find((int) $id, (int) $_SESSION['user_id'], true) === null) {
				$this->notFound();
				return;
			}
			if ($model->softDelete((int) $id)) {
				Flash::set('success', 'Commande déplacée dans la corbeille.');
			} else {
				Flash::set('error', 'Cette commande est déjà dans la corbeille.');
			}
		}
		$this->app->redirect('/orders');
	}

	private function isManager(): bool
	{
		return in_array($_SESSION['user_role'] ?? '', ['gestionnaire', 'administrateur'], true);
	}

	private function notFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('errors/404', ['title' => 'Page introuvable (404)']);
	}

	private function denyOrNotFound(Order $model, int $id): void
	{
		if ($model->exists($id)) {
			$this->app->response()->status(403);
			$this->app->render('errors/403', ['title' => 'Accès refusé (403)']);
			return;
		}
		$this->notFound();
	}

	private function renderForm(
		?array $order,
		array $lines,
		array $errors = [],
		array $old = [],
		?string $submissionToken = null
	): void
	{
		if ($order === null && $submissionToken === null) {
			$submissionToken = bin2hex(random_bytes(32));
		}
		$model = new Order($this->app->db());
		$this->app->render('orders/form', [
			'title' => $order === null ? 'Nouvelle commande' : 'Modifier la commande',
			'order' => $order,
			'lines' => $lines,
			'customers' => $model->customers(),
			'products' => $model->availableProducts(isset($order['id']) ? (int) $order['id'] : null),
			'csrfToken' => Csrf::token(),
			'errors' => $errors,
			'old' => $old,
			'submissionToken' => $submissionToken,
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	private function validDate(mixed $value): string
	{
		if (!is_string($value) || $value === '') {
			return '';
		}
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
	}
}
