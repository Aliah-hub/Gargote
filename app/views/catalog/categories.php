<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'categories';
include __DIR__ . '/../layouts/header.php';
?>
	<section class="page-banner">
		<div class="page-banner-left">
			<img class="page-banner-img" src="/assets/images/dish-salad.jpg" alt="Catégories de la carte">
			<div>
				<h1>Catégories</h1>
				<p>Organisation des plats et boissons de la gargote.</p>
			</div>
		</div>
		<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
			<a class="btn btn-primary btn-fit" href="/categories/new">+ Ajouter une catégorie</a>
		<?php endif; ?>
	</section>
	<?php if ($categories === []): ?>
		<section class="card empty-state"><h2>Aucune catégorie</h2><p>Ajoutez une catégorie pour organiser les produits.</p></section>
	<?php else: ?>
		<section class="card">
			<div class="table-wrap"><table>
				<thead><tr><th>Catégorie</th><th>Description</th><th>Ordre</th><?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?><th>Actions</th><?php endif; ?></tr></thead>
				<tbody><?php foreach ($categories as $category): ?>
					<tr>
						<td><strong><?= $e($category['name']) ?></strong></td>
						<td><?= $e($category['description'] ?? '') ?></td>
						<td><span class="badge"><?= (int) $category['sort_order'] ?></span></td>
						<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
							<td class="actions">
								<a class="btn btn-secondary btn-sm" href="/categories/<?= (int) $category['id'] ?>/edit">Modifier</a>
								<form method="POST" action="/categories/<?= (int) $category['id'] ?>/delete" class="inline-form" data-prevent-double-submit="1" data-confirm="Mettre cette catégorie dans la corbeille ?">
									<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
									<button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
								</form>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?></tbody>
			</table></div>
		</section>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
