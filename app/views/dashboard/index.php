<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$activeMenu = 'dashboard';
$maxChart = 1;
foreach ($chart ?? [] as $point) {
	if ((int) $point['total'] > $maxChart) {
		$maxChart = (int) $point['total'];
	}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Tableau de bord — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<?php if (!empty($success)): ?>
			<div class="alert alert-success" role="status">
				<span aria-hidden="true">✓</span>
				<span><?= $e($success) ?></span>
			</div>
		<?php endif; ?>

		<?php if (!empty($error)): ?>
			<div class="alert alert-error" role="alert">
				<span aria-hidden="true">⚠</span>
				<span><?= $e($error) ?></span>
			</div>
		<?php endif; ?>

		<section class="card">
			<h1>Tableau de bord — Bonjour, <?= $e($userName) ?></h1>
			<p class="subtitle">
				Rôle : <span class="badge"><?= $e($userRole) ?></span>
			</p>

			<div class="detail-grid">
				<div class="card">
					<strong>Commandes du jour</strong>
					<p class="kpi-value"><?= (int) ($ordersToday ?? 0) ?></p>
				</div>
				<div class="card">
					<strong>Chiffre d'affaires du jour (payé)</strong>
					<p class="kpi-value"><?= number_format((int) ($revenueToday ?? 0), 0, ',', ' ') ?> Ar</p>
				</div>
				<div class="card">
					<strong>Commandes en attente</strong>
					<p class="kpi-value"><?= (int) ($pendingOrders ?? 0) ?></p>
				</div>
			</div>

			<div class="quick-actions">
				<a href="/orders/new" class="btn btn-primary btn-auto">Nouvelle commande</a>
				<a href="/clients" class="btn btn-secondary">Clients</a>
				<a href="/products" class="btn btn-secondary">Produits</a>
				<a href="/orders" class="btn btn-secondary">Commandes</a>
			</div>
		</section>

		<section class="card">
			<h2>Chiffre d'affaires sur les 30 derniers jours (commandes payées)</h2>
			<div class="table-responsive">
				<table>
					<thead>
						<tr>
							<th>Date</th>
							<th>Total (Ariary)</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$hasRevenue = false;
						foreach ($chart ?? [] as $point):
							if ((int) $point['total'] > 0):
								$hasRevenue = true;
						?>
								<tr>
									<td><?= $e((string) $point['day']) ?></td>
									<td><?= number_format((int) $point['total'], 0, ',', ' ') ?> Ar</td>
								</tr>
						<?php
							endif;
						endforeach;
						if (!$hasRevenue):
						?>
							<tr>
								<td colspan="2">Aucune commande payée sur les 30 derniers jours.</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
	</main>
</body>
</html>
