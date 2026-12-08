<?php

declare(strict_types=1);

namespace app\controllers;

use app\middlewares\AuthMiddleware;
use app\models\AuditLog;
use app\models\Customer;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Validator;
use flight\Engine;

class CustomerController
{
	protected Engine $app;
	private const PER_PAGE = 10;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$request = $this->app->request();
		$search = Validator::clean($request->query['q'] ?? '');
		$sort = (string) ($request->query['sort'] ?? 'full_name');
		$dir = strtoupper((string) ($request->query['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

		$page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT);
		if ($page === false || $page < 1) {
			$page = 1;
		}

		$model = new Customer($this->app->db());
		$total = $model->countFiltered($search);
		$totalPages = max(1, (int) ceil($total / self::PER_PAGE));
		if ($page > $totalPages) {
			$page = $totalPages;
		}

		$customers = $model->paginate($page, self::PER_PAGE, $search, $sort, $dir);

		$this->app->render('customers/index', [
			'title' => 'Clients — Gargote',
			'activeMenu' => 'clients',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'customers' => $customers,
			'total' => $total,
			'page' => $page,
			'totalPages' => $totalPages,
			'search' => $search,
			'sort' => $sort,
			'dir' => $dir,
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function show(string $id): void
	{
		$customerId = filter_var($id, FILTER_VALIDATE_INT);
		if ($customerId === false || $customerId < 1) {
			$this->app->notFound();
			return;
		}

		$model = new Customer($this->app->db());
		$customer = $model->findById($customerId);
		if ($customer === null) {
			$this->app->notFound();
			return;
		}

		$orders = $model->getOrdersByCustomerId($customerId);

		$this->app->render('customers/show', [
			'title' => $customer['full_name'] . ' — Clients — Gargote',
			'activeMenu' => 'clients',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'customer' => $customer,
			'orders' => $orders,
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function showCreate(): void
	{
		$this->app->render('customers/form', [
			'title' => 'Nouveau client — Gargote',
			'activeMenu' => 'clients',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'isEdit' => false,
			'actionUrl' => '/clients/create',
			'customer' => [
				'full_name' => Flash::old('full_name'),
				'phone' => Flash::old('phone'),
				'email' => Flash::old('email'),
				'address' => Flash::old('address'),
				'notes' => Flash::old('notes'),
			],
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
		]);
		Flash::clearOld();
	}

	public function store(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/clients/create');
			return;
		}

		$data = $this->extractFormData($request->data->getData());
		$error = $this->validateCustomerData($data);

		if ($error !== null) {
			Flash::setOld($data);
			Flash::set('error', $error);
			$this->app->redirect('/clients/create');
			return;
		}

		$model = new Customer($this->app->db());
		if ($model->phoneExists($data['phone'])) {
			Flash::setOld($data);
			Flash::set('error', 'Ce numéro de téléphone existe déjà pour un autre client.');
			$this->app->redirect('/clients/create');
			return;
		}

		$newId = $model->create($data);
		(new AuditLog($this->app->db()))->log(
			$_SESSION['user_id'] ?? null,
			'CUSTOMER_CREATE',
			'customer',
			$newId,
			'Création client : ' . $data['full_name'],
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::clearOld();
		Flash::set('success', 'Client ajouté avec succès.');
		$this->app->redirect('/clients/' . $newId);
	}

	public function showEdit(string $id): void
	{
		$customerId = filter_var($id, FILTER_VALIDATE_INT);
		if ($customerId === false || $customerId < 1) {
			$this->app->notFound();
			return;
		}

		$model = new Customer($this->app->db());
		$existing = $model->findById($customerId);
		if ($existing === null) {
			$this->app->notFound();
			return;
		}

		$customer = [
			'id' => $existing['id'],
			'full_name' => Flash::old('full_name', (string) $existing['full_name']),
			'phone' => Flash::old('phone', (string) $existing['phone']),
			'email' => Flash::old('email', (string) ($existing['email'] ?? '')),
			'address' => Flash::old('address', (string) ($existing['address'] ?? '')),
			'notes' => Flash::old('notes', (string) ($existing['notes'] ?? '')),
		];
		Flash::clearOld();

		$this->app->render('customers/form', [
			'title' => 'Modifier ' . $existing['full_name'] . ' — Gargote',
			'activeMenu' => 'clients',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'isEdit' => true,
			'actionUrl' => '/clients/' . $customerId . '/edit',
			'customer' => $customer,
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
		]);
	}

	public function update(string $id): void
	{
		$customerId = filter_var($id, FILTER_VALIDATE_INT);
		if ($customerId === false || $customerId < 1) {
			$this->app->notFound();
			return;
		}

		$model = new Customer($this->app->db());
		$existing = $model->findById($customerId);
		if ($existing === null) {
			$this->app->notFound();
			return;
		}

		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/clients/' . $customerId . '/edit');
			return;
		}

		$data = $this->extractFormData($request->data->getData());
		$error = $this->validateCustomerData($data);

		if ($error !== null) {
			Flash::setOld($data);
			Flash::set('error', $error);
			$this->app->redirect('/clients/' . $customerId . '/edit');
			return;
		}

		if ($model->phoneExists($data['phone'], $customerId)) {
			Flash::setOld($data);
			Flash::set('error', 'Ce numéro de téléphone est déjà utilisé par un autre client.');
			$this->app->redirect('/clients/' . $customerId . '/edit');
			return;
		}

		$model->update($customerId, $data);
		(new AuditLog($this->app->db()))->log(
			$_SESSION['user_id'] ?? null,
			'CUSTOMER_UPDATE',
			'customer',
			$customerId,
			'Modification client : ' . $data['full_name'],
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::clearOld();
		Flash::set('success', 'Fiche client mise à jour.');
		$this->app->redirect('/clients/' . $customerId);
	}

	public function delete(string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['gestionnaire', 'administrateur'])) {
			return;
		}

		$customerId = filter_var($id, FILTER_VALIDATE_INT);
		if ($customerId === false || $customerId < 1) {
			$this->app->notFound();
			return;
		}

		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/clients');
			return;
		}

		$model = new Customer($this->app->db());
		$existing = $model->findById($customerId);
		if ($existing === null) {
			$this->app->notFound();
			return;
		}

		$model->softDelete($customerId);
		(new AuditLog($this->app->db()))->log(
			$_SESSION['user_id'] ?? null,
			'CUSTOMER_DELETE',
			'customer',
			$customerId,
			'Suppression logique du client : ' . $existing['full_name'],
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::set('success', 'Le client « ' . $existing['full_name'] . ' » a été supprimé.');
		$this->app->redirect('/clients');
	}

	private function extractFormData(array $input): array
	{
		return [
			'full_name' => Validator::clean($input['full_name'] ?? ''),
			'phone' => Validator::clean($input['phone'] ?? ''),
			'email' => strtolower(Validator::clean($input['email'] ?? '')),
			'address' => Validator::clean($input['address'] ?? ''),
			'notes' => Validator::clean($input['notes'] ?? ''),
		];
	}

	private function validateCustomerData(array $data): ?string
	{
		if (!Validator::minLength($data['full_name'], 2)) {
			return 'Le nom du client doit contenir au moins 2 caractères.';
		}

		if (!Validator::minLength($data['phone'], 6)) {
			return 'Le numéro de téléphone doit contenir au moins 6 caractères.';
		}

		if ($data['email'] !== '' && !Validator::email($data['email'])) {
			return 'L\'adresse e-mail saisie n\'est pas valide.';
		}

		return null;
	}
}

