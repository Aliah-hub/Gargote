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

	public function before(array $params): bool
	{
		if (empty($_SESSION['user_id'])) {
			Flash::set('error', 'Veuillez vous connecter pour accéder à cette page.');
			$this->app->redirect('/login');
			return false;
		}

		$requete = $this->app->db()->prepare(
			'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = :utilisateur_id'
		);
		$requete->execute(['utilisateur_id' => (int) $_SESSION['user_id']]);
		$langue = $requete->fetchColumn();
		$_SESSION['langue'] = $langue === 'mg' ? 'mg' : 'fr';

		return true;
	}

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

