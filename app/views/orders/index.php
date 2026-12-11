<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'orders';
include __DIR__ . '/../layouts/header.php';
$canManage = in_array($userRole, ['gestionnaire', 'administrateur'], true);
$statuses = ['en_attente' => 'En attente', 'en_preparation' => 'En préparation', 'servie' => 'Servie', 'payee' => 'Payée', 'annulee' => 'Annulée'];
?>
	<section class="page-banner">
		<div class="page-banner-left">
			<img class="page-banner-img" src="/assets/images/dish-grill.jpg" alt="Commandes gargote">
			<div>
				<h1>Commandes</h1>
				<p><?= $canManage ? 'Toutes les commandes de la gargote' : 'Vos commandes en salle et à emporter' ?></p>
			</div>
		</div>
		<a class="btn btn-primary btn-fit" href="/orders/new">+ Nouvelle commande</a>
	</section>

	<section class="card">
		<form class="filter-form" method="GET" action="/orders" data-search-debounce>
			<div class="form-group"><label for="q">Recherche</label><input id="q" name="q" type="search" data-search-input value="<?= $e($search) ?>" placeholder="Numéro ou client"></div>
			<div class="form-group"><label for="status">Statut</label><select id="status" name="status"><option value="">Tous</option><?php foreach ($statuses as $key => $label): ?><option value="<?= $e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></div>
			<div class="form-group"><label for="overdue">Délai</label><select id="overdue" name="overdue"><option value="" <?= !$overdueOnly ? 'selected' : '' ?>>Toutes les commandes</option><option value="1" <?= $overdueOnly ? 'selected' : '' ?>>En retard (30 min ou plus)</option></select></div>
			<div class="form-group"><label for="date_from">Du</label><input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>"></div>
			<div class="form-group"><label for="date_to">Au</label><input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>"></div>
			<div class="form-group"><label for="category">Catégorie</label><select id="category" name="category"><option value="">Toutes</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option><?php endforeach; ?></select></div>
			<div class="form-group"><label for="sort">Trier par</label><select id="sort" name="sort"><?php foreach (['ordered_at' => 'Date', 'order_number' => 'Numéro', 'customer_name' => 'Client', 'status' => 'Statut', 'total_ariary' => 'Total'] as $key => $label): ?><option value="<?= $e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></div>
			<div class="form-group"><label for="dir">Ordre</label><select id="dir" name="dir"><option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Décroissant</option><option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Croissant</option></select></div>
			<button class="btn btn-secondary" type="submit">Filtrer</button>
		</form>
	</section>

	<?php if ($orders === []): ?>
		<section class="card empty-state"><h2>Aucune commande trouvée</h2><p>Créez une commande ou changez les filtres.</p></section>
	<?php else: ?>
		<section class="card">
			<div class="table-wrap"><table>
				<thead><tr><th>Numéro</th><th>Client</th><?php if ($canManage): ?><th>Serveur</th><?php endif; ?><th>Statut</th><th>Total</th><th>Date</th></tr></thead>
				<tbody><?php foreach ($orders as $order): ?>
					<tr>
						<td><a href="/orders/<?= (int) $order['id'] ?>"><strong><?= $e($order['order_number']) ?></strong></a></td>
						<td><?= $e($order['customer_name']) ?></td>
						<?php if ($canManage): ?><td><?= $e($order['user_name']) ?></td><?php endif; ?>
						<td><span class="badge status-<?= $e($order['status']) ?>"><?= $e($statuses[$order['status']] ?? $order['status']) ?></span></td>
						<td><strong><?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</strong></td>
						<td><?= $e($order['ordered_at']) ?></td>
					</tr>
				<?php endforeach; ?></tbody>
			</table></div>
		</section>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
