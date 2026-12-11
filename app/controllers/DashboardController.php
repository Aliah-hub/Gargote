<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\models\PreferenceUtilisateur;
use app\models\Product;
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

	public function index(): void
	{
		if (!in_array($_SESSION['user_role'] ?? '', ['gestionnaire', 'administrateur'], true)) {
			$this->app->redirect('/orders');
			return;
		}
		$db = $this->app->db();
		$preferences = (new PreferenceUtilisateur($db))->obtenir((int) $_SESSION['user_id']);
		$productModel = new Product($db);
		$orderModel = new Order($db);
		$todayDate = date('Y-m-d');
		$requestPeriod = $this->app->request()->query['period'] ?? '30';
		$period = is_string($requestPeriod) && in_array($requestPeriod, ['7', '30', '90'], true)
			? (int) $requestPeriod
			: 30;
		$chartStart = date('Y-m-d', strtotime('-' . ($period - 1) . ' days'));
		$todayQuery = $db->prepare(
			'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND date(ordered_at) = :today'
		);
		$todayQuery->execute(['today' => $todayDate]);
		$today = $todayQuery->fetchColumn();
		$revenueQuery = $db->prepare(
			"SELECT COALESCE(SUM(total_ariary), 0) FROM orders
			 WHERE deleted_at IS NULL AND status = 'payee'
			 AND date(ordered_at) >= :chart_start AND date(ordered_at) <= :chart_end"
		);
		$revenueQuery->execute(['chart_start' => $chartStart, 'chart_end' => $todayDate]);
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
		$maxTotal = max(array_values($totals) ?: [0]);
		for ($offset = $period - 1; $offset >= 0; $offset--) {
			$day = date('Y-m-d', strtotime('-' . $offset . ' days'));
			$total = $totals[$day] ?? 0;
			$level = $maxTotal > 0 ? (int) round($total / $maxTotal * 10) : 0;
			$chart[] = ['day' => $day, 'total' => $total, 'level' => $level];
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
			'lowStockCount' => $productModel->lowStockCount(),
			'overdueOrderCount' => $orderModel->overdueCount(),
			'notificationsActives' => (int) $preferences['notifications_actives'] === 1,
			'chart' => $chart,
			'period' => $period,
			'periodRevenue' => (int) $revenue,
		]);
	}
}

