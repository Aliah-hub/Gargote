<?php

declare(strict_types=1);

namespace app\controllers;

use app\middlewares\AuthMiddleware;
use app\models\AuditLog;
use app\models\User;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Validator;
use flight\Engine;

class AdminController
{
	protected Engine $app;
	private const PER_PAGE = 15;
	private const ALLOWED_ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function users(): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['administrateur'])) {
			return;
		}

		$request = $this->app->request();
		$search = Validator::clean($request->query['q'] ?? '');
		$page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT);
		if ($page === false || $page < 1) {
			$page = 1;
		}

		$userModel = new User($this->app->db());
		$total = $userModel->countFiltered($search);
		$totalPages = max(1, (int) ceil($total / self::PER_PAGE));
		if ($page > $totalPages) {
			$page = $totalPages;
		}

		$users = $userModel->paginate($page, self::PER_PAGE, $search);

		$this->app->render('admin/users', [
			'title' => 'Gestion des comptes — Gargote',
			'activeMenu' => 'admin_users',
			'userName' => $_SESSION['user_name'] ?? 'Admin',
			'userRole' => $_SESSION['user_role'] ?? 'administrateur',
			'currentUserId' => (int) ($_SESSION['user_id'] ?? 0),
			'users' => $users,
			'total' => $total,
			'page' => $page,
			'totalPages' => $totalPages,
			'search' => $search,
			'allowedRoles' => self::ALLOWED_ROLES,
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}

	public function updateUserRole(string $id): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['administrateur'])) {
			return;
		}

		$targetId = filter_var($id, FILTER_VALIDATE_INT);
		if ($targetId === false || $targetId < 1) {
			$this->app->notFound();
			return;
		}

		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/admin/users');
			return;
		}

		$userModel = new User($this->app->db());
		$targetUser = $userModel->findById($targetId);
		if ($targetUser === null) {
			$this->app->notFound();
			return;
		}

		$newRole = (string) ($request->data['role'] ?? '');
		$isActive = isset($request->data['is_active']) && (string) $request->data['is_active'] === '1' ? 1 : 0;

		if (!in_array($newRole, self::ALLOWED_ROLES, true)) {
			Flash::set('error', 'Rôle invalide.');
			$this->app->redirect('/admin/users');
			return;
		}

		$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
		if ($targetId === $currentUserId && ($newRole !== 'administrateur' || $isActive !== 1)) {
			Flash::set('error', 'Vous ne pouvez pas retirer votre propre rôle administrateur ni désactiver votre compte.');
			$this->app->redirect('/admin/users');
			return;
		}

		$userModel->updateRoleAndStatus($targetId, $newRole, $isActive);
		(new AuditLog($this->app->db()))->log(
			$currentUserId,
			'USER_ROLE_UPDATE',
			'user',
			$targetId,
			'Compte ' . $targetUser['email'] . ' -> rôle=' . $newRole . ', actif=' . $isActive,
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::set('success', 'Droits mis à jour pour ' . $targetUser['full_name'] . '.');
		$this->app->redirect('/admin/users');
	}

	public function logs(): void
	{
		if (!AuthMiddleware::requireRole($this->app, ['administrateur'])) {
			return;
		}

		$request = $this->app->request();
		$actionFilter = Validator::clean($request->query['action'] ?? '');
		$userFilter = Validator::clean($request->query['user_id'] ?? '');
		$dateFrom = Validator::clean($request->query['date_from'] ?? '');
		$dateTo = Validator::clean($request->query['date_to'] ?? '');

		if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) !== 1) {
			$dateFrom = '';
		}
		if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) !== 1) {
			$dateTo = '';
		}

		$page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT);
		if ($page === false || $page < 1) {
			$page = 1;
		}

		$logModel = new AuditLog($this->app->db());
		$total = $logModel->countFiltered($actionFilter, $userFilter, $dateFrom, $dateTo);
		$totalPages = max(1, (int) ceil($total / self::PER_PAGE));
		if ($page > $totalPages) {
			$page = $totalPages;
		}

		$logs = $logModel->paginate($page, self::PER_PAGE, $actionFilter, $userFilter, $dateFrom, $dateTo);

		$this->app->render('admin/logs', [
			'title' => 'Journal des actions — Gargote',
			'activeMenu' => 'admin_logs',
			'userName' => $_SESSION['user_name'] ?? 'Admin',
			'userRole' => $_SESSION['user_role'] ?? 'administrateur',
			'logs' => $logs,
			'total' => $total,
			'page' => $page,
			'totalPages' => $totalPages,
			'actionFilter' => $actionFilter,
			'userFilter' => $userFilter,
			'dateFrom' => $dateFrom,
			'dateTo' => $dateTo,
			'usersList' => $logModel->getFilterUsers(),
			'actionsList' => $logModel->getDistinctActions(),
			'csrfToken' => Csrf::token(),
		]);
	}
}

