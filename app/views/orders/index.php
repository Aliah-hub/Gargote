<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'orders';
include __DIR__ . '/../layouts/header.php';
$canManage = in_array($userRole, ['gestionnaire', 'administrateur'], true);
$statuses = ['en_attente' => 'En attente', 'en_preparation' => 'En préparation', 'servie' => 'Servie', 'payee' => 'Payée', 'annulee' => 'Annulée'];
?>
	<section class="page-heading">
		<div><h1>Commandes</h1><p><?= $canManage ? 'Toutes les commandes' : 'Vos commandes' ?></p></div>
		<a class="btn btn-primary btn-fit" href="/orders/new">Nouvelle commande</a>
	</section>
	<form class="filter-form" method="GET" action="/orders">
		<div class="form-group"><label for="q">Recherche</label><input id="q" name="q" type="search" value="<?= $e($search) ?>" placeholder="Numéro ou client"></div>
		<div class="form-group"><label for="status">Statut</label><select id="status" name="status"><option value="">Tous</option><?php foreach ($statuses as $key => $label): ?><option value="<?= $e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select></div>
		<button class="btn btn-secondary" type="submit">Filtrer</button>
	</form>
	<?php if ($orders === []): ?>
		<section class="card empty-state"><h2>Aucune commande trouvée</h2><p>Créez une commande ou changez les filtres.</p></section>
	<?php else: ?>
		<div class="table-wrap"><table>
			<thead><tr><th>Numéro</th><th>Client</th><?php if ($canManage): ?><th>Serveur</th><?php endif; ?><th>Statut</th><th>Total</th><th>Date</th></tr></thead>
			<tbody><?php foreach ($orders as $order): ?>
				<tr>
					<td><a href="/orders/<?= (int) $order['id'] ?>"><?= $e($order['order_number']) ?></a></td>
					<td><?= $e($order['customer_name']) ?></td>
					<?php if ($canManage): ?><td><?= $e($order['user_name']) ?></td><?php endif; ?>
					<td><?= $e($statuses[$order['status']] ?? $order['status']) ?></td>
					<td><?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</td>
					<td><?= $e($order['ordered_at']) ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
