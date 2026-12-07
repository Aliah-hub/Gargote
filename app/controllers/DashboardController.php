<?php

declare(strict_types=1);

namespace app\controllers;

use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;

class DashboardController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/**
	 * Affiche le premier écran après connexion.
	 */
	public function index(): void
	{
		$this->app->render('dashboard/index', [
			'title' => 'Tableau de bord — Gargote',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
	}
}

