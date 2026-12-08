<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'products';
include __DIR__ . '/../layouts/header.php';
$canManage = in_array($userRole, ['gestionnaire', 'administrateur'], true);
?>
	<section class="page-heading">
		<div><h1>Produits</h1><p>Plats, boissons et desserts disponibles.</p></div>
		<?php if ($canManage): ?><a class="btn btn-primary btn-fit" href="/products/new">Ajouter un produit</a><?php endif; ?>
	</section>
	<form class="filter-form" method="GET" action="/products" data-search-debounce>
		<div class="form-group"><label for="q">Rechercher</label><input id="q" name="q" type="search" data-search-input value="<?= $e($search) ?>" placeholder="Nom du produit"></div>
		<div class="form-group"><label for="category">Catégorie</label><select id="category" name="category"><option value="">Toutes</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option><?php endforeach; ?></select></div>
		<button class="btn btn-secondary" type="submit">Filtrer</button>
	</form>
	<?php if ($products === []): ?>
		<section class="card empty-state"><h2>Aucun produit trouvé</h2><p>Essayez une autre recherche ou retirez le filtre.</p></section>
	<?php else: ?>
		<div class="table-wrap"><table>
			<thead><tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Disponibilité</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
			<tbody><?php foreach ($products as $product): ?>
				<tr>
					<td><a href="/products/<?= (int) $product['id'] ?>"><?= $e($product['name']) ?></a></td>
					<td><?= $e($product['category_name']) ?></td>
					<td><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</td>
					<td><?= (int) $product['stock_quantity'] ?></td>
					<td><?= (int) $product['is_available'] === 1 ? 'Disponible' : 'Indisponible' ?></td>
					<?php if ($canManage): ?><td class="actions">
						<a href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
						<form method="POST" action="/products/<?= (int) $product['id'] ?>/delete" onsubmit="return confirm('Mettre ce produit dans la corbeille ?')">
							<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
							<button type="submit" class="link-button">Supprimer</button>
						</form>
					</td><?php endif; ?>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
