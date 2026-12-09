<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
$text = mb_strtolower(($product['category_name'] ?? '') . ' ' . ($product['name'] ?? ''));
$img = '/assets/images/hero-dish.jpg';
if (str_contains($text, 'boisson') || str_contains($text, 'jus') || str_contains($text, 'soda') || str_contains($text, 'ranonapango')) {
	$img = '/assets/images/dish-drink.jpg';
} elseif (str_contains($text, 'grill') || str_contains($text, 'masikita') || str_contains($text, 'ritra')) {
	$img = '/assets/images/dish-grill.jpg';
} elseif (str_contains($text, 'soupe') || str_contains($text, 'akoho')) {
	$img = '/assets/images/dish-soup.jpg';
} elseif (str_contains($text, 'minesao')) {
	$img = '/assets/images/dish-noodles.jpg';
} elseif (str_contains($text, 'dessert') || str_contains($text, 'salade') || str_contains($text, 'mofo')) {
	$img = '/assets/images/dish-salad.jpg';
}
?>
	<p class="breadcrumb"><a href="/products">Produits</a> &rsaquo; <?= $e($product['name']) ?></p>
	<section class="hero-sage">
		<div>
			<span class="badge"><?= $e($product['category_name']) ?></span>
			<h1><?= $e($product['name']) ?></h1>
			<p class="dish-price"><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
			<p class="subtitle"><?= nl2br($e($product['description'] ?? 'Plat préparé frais à la gargote.')) ?></p>
			<p>
				<strong>Stock :</strong> <?= (int) $product['stock_quantity'] ?> ·
				<?php if ((int) $product['is_available'] === 1): ?>
					<span class="badge status-payee">Disponible</span>
				<?php else: ?>
					<span class="badge status-annulee">Indisponible</span>
				<?php endif; ?>
			</p>
			<div class="actions page-actions">
				<a class="btn btn-secondary" href="/products">Retour à la carte</a>
				<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
					<a class="btn btn-primary btn-auto" href="/products/<?= (int) $product['id'] ?>/edit">Modifier ce plat</a>
				<?php endif; ?>
			</div>
		</div>
		<div class="hero-plate">
			<img class="dish-circle" src="<?= $e($img) ?>" alt="<?= $e($product['name']) ?>">
		</div>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
