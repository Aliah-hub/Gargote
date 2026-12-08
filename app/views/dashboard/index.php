<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'dashboard';
include __DIR__ . '/../layouts/header.php';
$maxTotal = max(array_column($chart, 'total') ?: [0]);
$labelStep = $period >= 90 ? 14 : ($period >= 30 ? 7 : 1);
?>
	<section class="page-heading">
		<div>
			<h1>Bonjour, <?= $e($userName) ?></h1>
			<p>Résumé de l'activité de la gargote.</p>
		</div>
		<span class="badge"><?= $e($userRole) ?></span>
	</section>
	<section class="kpi-grid" aria-label="Indicateurs">
		<article class="card kpi-card"><span>Commandes aujourd'hui</span><strong><?= (int) $ordersToday ?></strong></article>
		<article class="card kpi-card"><span>Chiffre d'affaires — <?= (int) $period ?> jours</span><strong><?= number_format((int) $periodRevenue, 0, ',', ' ') ?> Ar</strong></article>
		<article class="card kpi-card"><span>Commandes en attente</span><strong><?= (int) $pendingOrders ?></strong></article>
	</section>
	<section class="card chart-card">
		<div class="page-heading">
			<h2>Chiffre d'affaires payé</h2>
			<form method="GET" action="/dashboard" class="period-form">
				<label for="period">Période</label>
				<select id="period" name="period" data-auto-submit>
					<option value="7" <?= $period === 7 ? 'selected' : '' ?>>7 jours</option>
					<option value="30" <?= $period === 30 ? 'selected' : '' ?>>30 jours</option>
					<option value="90" <?= $period === 90 ? 'selected' : '' ?>>90 jours</option>
				</select>
			</form>
		</div>
		<?php if ($maxTotal === 0): ?>
			<p class="empty-state">Aucune commande payée sur cette période.</p>
		<?php else: ?>
			<div class="bar-chart bar-chart-<?= (int) $period ?>" role="img" aria-label="Chiffre d'affaires journalier sur <?= (int) $period ?> jours">
				<?php foreach ($chart as $index => $point): ?>
					<div class="bar-column" title="<?= $e($point['day']) ?> : <?= number_format((int) $point['total'], 0, ',', ' ') ?> Ar">
						<div class="bar bar-level-<?= (int) $point['level'] ?>"></div>
						<?php if ($index % $labelStep === 0 || $index === count($chart) - 1): ?><span><?= $e(substr($point['day'], 5)) ?></span><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
