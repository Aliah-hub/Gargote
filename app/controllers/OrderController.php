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
		$this->app->render('orders/index', [
			'title' => 'Commandes — Gargote',
			'orders' => $model->all(
				(int) $_SESSION['user_id'],
				$this->isManager(),
				Validator::clean($query['q'] ?? ''),
				Validator::clean($query['status'] ?? '')
			),
			'search' => Validator::clean($query['q'] ?? ''),
			'status' => Validator::clean($query['status'] ?? ''),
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
			'userRole' => $_SESSION['user_role'] ?? '',
			'canEdit' => $this->isManager() || ((int) $order['user_id'] === (int) $_SESSION['user_id'] && $order['status'] === 'en_attente'),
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
			if ($order === null || (!$this->isManager() && $order['status'] !== 'en_attente')) {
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
		$this->app->render('orders/form', [
			'title' => $order === null ? 'Nouvelle commande' : 'Modifier la commande',
			'order' => $order,
			'lines' => $lines,
			'customers' => $model->customers(),
			'products' => $model->availableProducts(),
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
			'userRole' => $_SESSION['user_role'] ?? '',
		]);
	}

	public function save(?string $id = null): void
	{
		$data = $this->app->request()->data;
		if (!Csrf::verify($data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Réessayez.');
			$this->app->redirect('/orders/new');
			return;
		}
		$customerId = filter_var($data['customer_id'] ?? '', FILTER_VALIDATE_INT);
		$model = new Order($this->app->db());
		$validCustomers = array_column($model->customers(), 'id');
		if ($customerId === false || !in_array($customerId, array_map('intval', $validCustomers), true)) {
			Flash::set('error', 'Sélectionnez un client valide.');
			$this->app->redirect($id === null ? '/orders/new' : '/orders/' . $id . '/edit');
			return;
		}
		$items = is_array($data['items'] ?? null) ? $data['items'] : [];
		try {
			if ($id === null) {
				$orderId = $model->create(
					$customerId,
					(int) $_SESSION['user_id'],
					Validator::clean($data['table_label'] ?? ''),
					Validator::clean($data['notes'] ?? ''),
					$items
				);
			} else {
				$orderId = (int) $id;
				$order = $model->find($orderId, (int) $_SESSION['user_id'], $this->isManager());
				if ($order === null || (!$this->isManager() && $order['status'] !== 'en_attente')) {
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
					Validator::clean($data['table_label'] ?? ''),
					Validator::clean($data['notes'] ?? ''),
					$items
				);
			}
		} catch (InvalidArgumentException $error) {
			Flash::set('error', $error->getMessage());
			$this->app->redirect($id === null ? '/orders/new' : '/orders/' . $id . '/edit');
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
			if ($model->cancel((int) $id)) {
				Flash::set('success', 'Commande annulée.');
			} else {
				Flash::set('error', 'Cette commande est déjà annulée ou payée.');
			}
		}
		$this->app->redirect('/orders');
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
}
