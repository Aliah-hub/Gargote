<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
?>
	<p class="breadcrumb"><a href="/products">Produits</a> / <?= $e($product['name']) ?></p>
	<section class="card">
		<h1><?= $e($product['name']) ?></h1>
		<p><strong>Catégorie :</strong> <?= $e($product['category_name']) ?></p>
		<p><strong>Prix :</strong> <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
		<p><strong>Stock :</strong> <?= (int) $product['stock_quantity'] ?></p>
		<p><strong>Disponibilité :</strong> <?= (int) $product['is_available'] === 1 ? 'Disponible' : 'Indisponible' ?></p>
		<p><?= nl2br($e($product['description'] ?? '')) ?></p>
		<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?><a class="btn btn-secondary" href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a><?php endif; ?>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
