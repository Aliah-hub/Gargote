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
		if (!in_array($_SESSION['user_role'] ?? '', ['gestionnaire', 'administrateur'], true)) {
			$this->app->redirect('/orders');
			return;
		}
		$db = $this->app->db();
		$todayDate = date('Y-m-d');
		$chartStart = date('Y-m-d', strtotime('-29 days'));
		$todayQuery = $db->prepare(
			'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND date(ordered_at) = :today'
		);
		$todayQuery->execute(['today' => $todayDate]);
		$today = $todayQuery->fetchColumn();
		$revenueQuery = $db->prepare(
			"SELECT COALESCE(SUM(total_ariary), 0) FROM orders
			 WHERE deleted_at IS NULL AND status = 'payee' AND date(ordered_at) = :today"
		);
		$revenueQuery->execute(['today' => $todayDate]);
		$revenue = $revenueQuery->fetchColumn();
		$pending = $db->query(
			"SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'en_attente'"
		)->fetchColumn();
		$dailyQuery = $db->prepare(
			"SELECT date(ordered_at) AS day, SUM(total_ariary) AS total
			 FROM orders
			 WHERE deleted_at IS NULL AND status = 'payee'
			 AND date(ordered_at) >= :chart_start AND date(ordered_at) <= :chart_end
			 GROUP BY date(ordered_at) ORDER BY day"
		);
		$dailyQuery->execute(['chart_start' => $chartStart, 'chart_end' => $todayDate]);
		$daily = $dailyQuery->fetchAll();
		$totals = [];
		foreach ($daily as $row) {
			$totals[$row['day']] = (int) $row['total'];
		}
		$chart = [];
		for ($offset = 29; $offset >= 0; $offset--) {
			$day = date('Y-m-d', strtotime('-' . $offset . ' days'));
			$chart[] = ['day' => $day, 'total' => $totals[$day] ?? 0];
		}
		$this->app->render('dashboard/index', [
			'title' => 'Tableau de bord — Gargote',
			'userName' => $_SESSION['user_name'] ?? 'Utilisateur',
			'userRole' => $_SESSION['user_role'] ?? 'utilisateur',
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
			'ordersToday' => (int) $today,
			'revenueToday' => (int) $revenue,
			'pendingOrders' => (int) $pending,
			'chart' => $chart,
		]);
	}
}

