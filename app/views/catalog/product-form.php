<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
$action = $product === null ? '/products' : '/products/' . (int) $product['id'];
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<form method="POST" action="<?= $e($action) ?>">
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
			<div class="form-group"><label for="name">Nom</label><input id="name" name="name" type="text" required maxlength="150" value="<?= $e($product['name'] ?? '') ?>"></div>
			<div class="form-group"><label for="category_id">Catégorie</label><select id="category_id" name="category_id" required><option value="">Choisir</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option><?php endforeach; ?></select></div>
			<div class="form-group"><label for="price_ariary">Prix (Ariary)</label><input id="price_ariary" name="price_ariary" type="number" min="0" step="1" required value="<?= (int) ($product['price_ariary'] ?? 0) ?>"></div>
			<div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3"><?= $e($product['description'] ?? '') ?></textarea></div>
			<div class="form-group"><label><input type="checkbox" name="is_available" value="1" <?= (int) ($product['is_available'] ?? 1) === 1 ? 'checked' : '' ?>> Disponible</label></div>
			<button class="btn btn-primary" type="submit">Enregistrer</button>
		</form>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
