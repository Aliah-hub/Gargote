<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
$canManage = in_array($userRole, ['gestionnaire', 'administrateur'], true);

$productImage = static function (string $catName, string $prodName): string {
	$text = mb_strtolower($catName . ' ' . $prodName);
	if (str_contains($text, 'boisson') || str_contains($text, 'jus') || str_contains($text, 'soda') || str_contains($text, 'ranonapango')) {
		return '/assets/images/dish-drink.jpg';
	}
	if (str_contains($text, 'grill') || str_contains($text, 'masikita') || str_contains($text, 'brochette') || str_contains($text, 'ritra')) {
		return '/assets/images/dish-grill.jpg';
	}
	if (str_contains($text, 'soupe') || str_contains($text, 'akoho')) {
		return '/assets/images/dish-soup.jpg';
	}
	if (str_contains($text, 'minesao') || str_contains($text, 'nouille')) {
		return '/assets/images/dish-noodles.jpg';
	}
	if (str_contains($text, 'dessert') || str_contains($text, 'salade') || str_contains($text, 'mofo')) {
		return '/assets/images/dish-salad.jpg';
	}
	return '/assets/images/hero-dish.jpg';
};
?>
	<section class="page-banner">
		<div class="page-banner-left">
			<img class="page-banner-img" src="/assets/images/dish-noodles.jpg" alt="Carte de la gargote">
			<div>
				<h1>Carte des produits</h1>
				<p>Plats chauds, grillades, soupes, boissons et desserts du jour.</p>
			</div>
		</div>
		<?php if ($canManage): ?>
			<a class="btn btn-primary btn-fit" href="/products/new">+ Ajouter un produit</a>
		<?php endif; ?>
	</section>

	<section class="card">
		<form class="filter-form" method="GET" action="/products">
			<div class="form-group">
				<label for="q">Rechercher</label>
				<input id="q" name="q" type="search" value="<?= $e($search) ?>" placeholder="Nom du produit">
			</div>
			<div class="form-group">
				<label for="category">Catégorie</label>
				<select id="category" name="category">
					<option value="">Toutes</option>
					<?php foreach ($categories as $category): ?>
						<option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>>
							<?= $e($category['name']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="form-group">
				<label for="stock">Stock</label>
				<select id="stock" name="stock">
					<option value="" <?= !$lowStockOnly ? 'selected' : '' ?>>Tous les stocks</option>
					<option value="low" <?= $lowStockOnly ? 'selected' : '' ?>>Stock bas (5 unités ou moins)</option>
				</select>
			</div>
			<button class="btn btn-secondary" type="submit">Filtrer</button>
		</form>
	</section>

	<?php if ($products === []): ?>
		<section class="card empty-state">
			<h2>Aucun produit trouvé</h2>
			<p>Essayez une autre recherche ou retirez le filtre.</p>
		</section>
	<?php else: ?>
		<section class="product-card-grid">
			<?php foreach ($products as $product): ?>
				<?php $img = $productImage((string) $product['category_name'], (string) $product['name']); ?>
				<article class="product-card">
					<img class="product-card-img" src="<?= $e($img) ?>" alt="<?= $e($product['name']) ?>">
					<span class="badge"><?= $e($product['category_name']) ?></span>
					<h3><a href="/products/<?= (int) $product['id'] ?>"><?= $e($product['name']) ?></a></h3>
					<p class="dish-price"><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
					<p class="product-meta">
						Stock : <strong><?= (int) ($product['stock_quantity'] ?? 0) ?></strong> ·
						<?php if ((int) $product['is_available'] === 1): ?>
							<span class="badge status-payee">Disponible</span>
						<?php else: ?>
							<span class="badge status-annulee">Indisponible</span>
						<?php endif; ?>
					</p>
					<div class="actions">
						<a class="btn btn-secondary btn-sm" href="/products/<?= (int) $product['id'] ?>">Détail</a>
						<?php if ($canManage): ?>
							<a class="btn btn-secondary btn-sm" href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
							<form method="POST" action="/products/<?= (int) $product['id'] ?>/delete" class="inline-form" data-prevent-double-submit="1" data-confirm="Mettre ce produit dans la corbeille ?">
								<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
								<button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
							</form>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
