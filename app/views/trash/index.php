<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'trash';
include __DIR__ . '/../layouts/header.php';
$groups = [
	'customers' => ['Clients', $customers ?? []],
	'categories' => ['Catégories', $categories ?? []],
	'products' => ['Produits', $products ?? []],
	'orders' => ['Commandes', $orders ?? []],
];
$isAdmin = ($userRole ?? '') === 'administrateur';
?>
	<section class="page-heading"><div><h1>Corbeille</h1><p>Les éléments restaurés réapparaissent dans leurs listes.</p></div></section>
	<?php foreach ($groups as $type => [$label, $items]): ?>
		<section class="card trash-section">
			<h2><?= $e($label) ?></h2>
			<?php if ($items === []): ?>
				<p class="empty-state">La corbeille est vide.</p>
			<?php else: ?>
				<div class="table-wrap"><table><thead><tr><th>Élément</th><th>Supprimé le</th><th>Actions</th></tr></thead>
					<tbody><?php foreach ($items as $item): ?><tr>
						<td><?= $e((string) $item['name']) ?></td><td><?= $e((string) $item['deleted_at']) ?></td>
						<td>
							<div class="actions-row">
								<form method="POST" action="/trash/<?= $e($type) ?>/<?= (int) $item['id'] ?>/restore" class="inline-form" data-prevent-double-submit="1">
									<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
									<button class="btn btn-secondary btn-sm" type="submit">Restaurer</button>
								</form>
								<?php if ($isAdmin): ?>
									<form
										method="POST"
										action="/trash/<?= $e($type) ?>/<?= (int) $item['id'] ?>/force-delete"
										class="inline-form"
										data-prevent-double-submit="1"
										data-confirm="Supprimer définitivement cet élément ? Cette action est irréversible."
									>
										<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
										<button class="btn btn-danger btn-sm" type="submit">Supprimer définitivement</button>
									</form>
								<?php endif; ?>
							</div>
						</td>
					</tr><?php endforeach; ?></tbody>
				</table></div>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
