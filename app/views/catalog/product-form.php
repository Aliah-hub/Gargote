<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
$action = $product === null ? '/products' : '/products/' . (int) $product['id'];
$value = static fn(string $key): string => (string) ($old[$key] ?? $product[$key] ?? '');
$available = $old['is_available'] ?? ((int) ($product['is_available'] ?? 1) === 1);
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<form method="POST" action="<?= $e($action) ?>" data-prevent-double-submit>
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
			<div class="form-group"><label for="name">Nom</label><input id="name" name="name" type="text" required maxlength="150" aria-describedby="name-error" value="<?= $e($value('name')) ?>"><?php if (!empty($errors['name'])): ?><small class="field-error" id="name-error"><?= $e($errors['name']) ?></small><?php endif; ?></div>
			<div class="form-group"><label for="category_id">Catégorie</label><select id="category_id" name="category_id" required aria-describedby="category-error"><option value="">Choisir</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $value('category_id') === (int) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['category_id'])): ?><small class="field-error" id="category-error"><?= $e($errors['category_id']) ?></small><?php endif; ?></div>
			<div class="form-group"><label for="price_ariary">Prix (Ariary)</label><input id="price_ariary" name="price_ariary" type="number" min="0" step="1" required aria-describedby="price-error" value="<?= $e($value('price_ariary') !== '' ? $value('price_ariary') : '0') ?>"><?php if (!empty($errors['price_ariary'])): ?><small class="field-error" id="price-error"><?= $e($errors['price_ariary']) ?></small><?php endif; ?></div>
			<div class="form-group"><label for="stock_quantity">Stock (quantité)</label><input id="stock_quantity" name="stock_quantity" type="number" min="0" step="1" required aria-describedby="stock-error" value="<?= $e($value('stock_quantity') !== '' ? $value('stock_quantity') : '0') ?>"><?php if (!empty($errors['stock_quantity'])): ?><small class="field-error" id="stock-error"><?= $e($errors['stock_quantity']) ?></small><?php endif; ?></div>
			<div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3"><?= $e($value('description')) ?></textarea></div>
			<div class="form-group"><label><input type="checkbox" name="is_available" value="1" <?= $available ? 'checked' : '' ?>> Disponible</label></div>
			<button class="btn btn-primary" type="submit">Enregistrer</button>
		</form>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
