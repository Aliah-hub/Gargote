<?php

use app\utils\Traduction;

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$traduire = static fn(string $texte): string => Traduction::traduire($texte);
$active = 'dashboard';
include __DIR__ . '/../layouts/header.php';
$period = (int) ($period ?? 30);
$chart = $chart ?? [];
$maxTotal = max(array_column($chart, 'total') ?: [0]);
$labelStep = $period >= 90 ? 14 : ($period >= 30 ? 7 : 1);
$displayRevenue = (int) ($periodRevenue ?? $revenueToday ?? 0);
?>

	<section class="hero-sage">
		<div>
			<h1>Partagez la fraîcheur de notre Gargote</h1>
			<p class="subtitle">
				Bonjour <strong><?= $e($userName) ?></strong> (<span class="badge"><?= $e($userRole) ?></span>).
				Suivez vos commandes du jour, votre carte et vos clients en un coup d'œil.
			</p>
			<div class="quick-actions">
				<a href="/orders/new" class="btn btn-primary btn-auto">Nouvelle commande</a>
				<a href="/products" class="btn btn-secondary">Voir la carte</a>
			</div>
		</div>
		<div class="hero-plate">
			<img class="dish-circle" src="/assets/images/hero-dish.jpg" alt="Plat du jour de la gargote">
		</div>
	</section>

	<section class="kpi-grid" aria-label="Indicateurs">
		<article class="card kpi-card">
			<span>Commandes aujourd'hui</span>
			<strong><?= (int) ($ordersToday ?? 0) ?></strong>
		</article>
		<article class="card kpi-card">
			<span>Chiffre d'affaires — <?= $period ?> jours</span>
			<strong><?= number_format($displayRevenue, 0, ',', ' ') ?> Ar</strong>
		</article>
		<article class="card kpi-card">
			<span>Commandes en attente</span>
			<strong><?= (int) ($pendingOrders ?? 0) ?></strong>
		</article>
	</section>

	<?php if ($notificationsActives ?? true): ?>
	<section class="dashboard-alerts" aria-label="<?= $e($traduire('Notifications')) ?>">
		<article class="card dashboard-alert">
			<span class="dashboard-alert-icon" aria-hidden="true">⚠</span>
			<div>
				<h2><?= $e($traduire('Stock bas')) ?></h2>
				<p>
					<?php if ((int) ($lowStockCount ?? 0) === 0): ?>
						<?= $e($traduire("Aucun produit n'a un stock bas (seuil : 5 unités).")) ?>
					<?php else: ?>
						<strong><?= (int) $lowStockCount ?></strong> <?= $e($traduire('produit(s) ont un stock inférieur ou égal à 5 unités.')) ?>
					<?php endif; ?>
				</p>
				<a href="/products?stock=low"><?= $e($traduire('Voir les produits concernés')) ?></a>
			</div>
		</article>
		<article class="card dashboard-alert">
			<span class="dashboard-alert-icon" aria-hidden="true">◷</span>
			<div>
				<h2><?= $e($traduire('Commandes en retard')) ?></h2>
				<p>
					<?php if ((int) ($overdueOrderCount ?? 0) === 0): ?>
						<?= $e($traduire('Aucune commande non terminée depuis au moins 30 minutes.')) ?>
					<?php else: ?>
						<strong><?= (int) $overdueOrderCount ?></strong> <?= $e($traduire('commande(s) non terminée(s) depuis au moins 30 minutes.')) ?>
					<?php endif; ?>
				</p>
				<a href="/orders?overdue=1"><?= $e($traduire('Voir les commandes concernées')) ?></a>
			</div>
		</article>
	</section>
	<?php endif; ?>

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
			<div class="bar-chart bar-chart-<?= $period ?>" role="img" aria-label="Chiffre d'affaires journalier sur <?= $period ?> jours">
				<?php foreach ($chart as $index => $point): ?>
					<div class="bar-column" title="<?= $e((string) $point['day']) ?> : <?= number_format((int) $point['total'], 0, ',', ' ') ?> Ar">
						<div class="bar bar-level-<?= (int) ($point['level'] ?? 0) ?>"></div>
						<?php if ($index % $labelStep === 0 || $index === count($chart) - 1): ?>
							<span><?= $e(substr((string) $point['day'], 5)) ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="featured-banner">
		<img class="dish-circle-sm" src="/assets/images/dish-noodles.jpg" alt="Minesao akoho">
		<div>
			<span class="badge">Plat du moment</span>
			<h2>Minesao akoho &amp; Assiettes fraîcheur</h2>
			<p class="subtitle">Préparés à la commande avec des produits frais du marché.</p>
			<a href="/products" class="btn btn-primary btn-auto">Gérer les produits</a>
		</div>
		<img class="dish-circle-sm" src="/assets/images/dish-salad.jpg" alt="Assiette fraîcheur">
	</section>

	<h2 class="section-title">Nos incontournables à la carte</h2>
	<section class="dish-grid">
		<article class="dish-card">
			<img class="dish-circle-sm" src="/assets/images/dish-grill.jpg" alt="Masikita omby">
			<h3>Masikita omby</h3>
			<p class="subtitle">Brochettes de zébu grillées et riz blanc</p>
			<p class="dish-price">9 000 Ar</p>
			<a href="/orders/new" class="btn btn-secondary btn-sm">Commander</a>
		</article>
		<article class="dish-card">
			<img class="dish-circle-sm" src="/assets/images/dish-soup.jpg" alt="Soupe spéciale">
			<h3>Soupe spéciale</h3>
			<p class="subtitle">Bouillon chaud, boulettes et ciboulette</p>
			<p class="dish-price">8 500 Ar</p>
			<a href="/orders/new" class="btn btn-secondary btn-sm">Commander</a>
		</article>
		<article class="dish-card">
			<img class="dish-circle-sm" src="/assets/images/dish-drink.jpg" alt="Jus naturel">
			<h3>Jus de corossol</h3>
			<p class="subtitle">Jus frais pressé sans sucre ajouté</p>
			<p class="dish-price">3 500 Ar</p>
			<a href="/orders/new" class="btn btn-secondary btn-sm">Commander</a>
		</article>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
