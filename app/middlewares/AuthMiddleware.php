<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Flash;
use flight\Engine;

class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/**
	 * Bloque l'accès si l'utilisateur n'est pas connecté.
	 */
	public function before(array $params): bool
	{
		if (empty($_SESSION['user_id'])) {
			Flash::set('error', 'Veuillez vous connecter pour accéder à cette page.');
			$this->app->redirect('/login');
			return false;
		}

		return true;
	}

	/**
	 * Vérifie que l'utilisateur connecté possède l'un des rôles autorisés (403 sinon).
	 */
	public static function requireRole(Engine $app, array $allowedRoles): bool
	{
		$role = $_SESSION['user_role'] ?? '';
		if (!in_array($role, $allowedRoles, true)) {
			$app->response()->status(403);
			$app->render('errors/403', [
				'title' => 'Accès refusé (403)',
			]);
			return false;
		}

		return true;
	}
}

