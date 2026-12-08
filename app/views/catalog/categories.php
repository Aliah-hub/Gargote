<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'categories';
include __DIR__ . '/../layouts/header.php';
?>
	<section class="page-heading">
		<div><h1>Catégories</h1><p>Organisation des produits de la gargote.</p></div>
		<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
			<a class="btn btn-primary btn-fit" href="/categories/new">Ajouter une catégorie</a>
		<?php endif; ?>
	</section>
	<?php if ($categories === []): ?>
		<section class="card empty-state"><h2>Aucune catégorie</h2><p>Ajoutez une catégorie pour organiser les produits.</p></section>
	<?php else: ?>
		<div class="table-wrap"><table>
			<thead><tr><th>Catégorie</th><th>Description</th><th>Ordre</th><?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?><th>Actions</th><?php endif; ?></tr></thead>
			<tbody><?php foreach ($categories as $category): ?>
				<tr>
					<td><?= $e($category['name']) ?></td>
					<td><?= $e($category['description'] ?? '') ?></td>
					<td><?= (int) $category['sort_order'] ?></td>
					<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
						<td class="actions">
							<a href="/categories/<?= (int) $category['id'] ?>/edit">Modifier</a>
							<form method="POST" action="/categories/<?= (int) $category['id'] ?>/delete" onsubmit="return confirm('Mettre cette catégorie dans la corbeille ?')">
								<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
								<button type="submit" class="link-button">Supprimer</button>
							</form>
						</td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
