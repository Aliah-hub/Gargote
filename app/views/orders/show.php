<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'orders';
include __DIR__ . '/../layouts/header.php';
$canManage = in_array($userRole, ['gestionnaire', 'administrateur'], true);
$statuses = ['en_attente' => 'En attente', 'en_preparation' => 'En préparation', 'servie' => 'Servie', 'payee' => 'Payée', 'annulee' => 'Annulée'];
?>
	<p class="breadcrumb"><a href="/orders">Commandes</a> / <?= $e($order['order_number']) ?></p>
	<section class="card">
		<div class="page-heading">
			<div><h1><?= $e($order['order_number']) ?></h1><p>Client : <?= $e($order['customer_name']) ?></p></div>
			<span class="badge"><?= $e($statuses[$order['status']] ?? $order['status']) ?></span>
		</div>
		<p><strong>Serveur :</strong> <?= $e($order['user_name']) ?></p>
		<p><strong>Table :</strong> <?= $e($order['table_label'] ?? 'Non précisée') ?></p>
		<?php if (!empty($order['notes'])): ?><p><strong>Notes :</strong> <?= $e($order['notes']) ?></p><?php endif; ?>
		<div class="table-wrap"><table>
			<thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Total</th></tr></thead>
			<tbody><?php foreach ($lines as $line): ?><tr>
				<td><?= $e($line['product_name']) ?></td>
				<td><?= (int) $line['quantity'] ?></td>
				<td><?= number_format((int) $line['unit_price_ariary'], 0, ',', ' ') ?> Ar</td>
				<td><?= number_format((int) $line['line_total_ariary'], 0, ',', ' ') ?> Ar</td>
			</tr><?php endforeach; ?></tbody>
			<tfoot><tr><th colspan="3">Total</th><th><?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</th></tr></tfoot>
		</table></div>
		<div class="actions page-actions">
			<?php if ($canEdit): ?><a class="btn btn-secondary" href="/orders/<?= (int) $order['id'] ?>/edit">Modifier</a><?php endif; ?>
			<?php if ($canManage && !in_array($order['status'], ['payee', 'annulee'], true)): ?>
				<form method="POST" action="/orders/<?= (int) $order['id'] ?>/status" class="status-form">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
					<label for="next_status">Changer le statut</label>
					<select id="next_status" name="status" required>
						<?php if ($order['status'] === 'en_attente'): ?><option value="en_preparation">Valider / préparer</option><?php endif; ?>
						<?php if ($order['status'] === 'en_preparation'): ?><option value="servie">Marquer comme servie</option><?php endif; ?>
						<?php if ($order['status'] === 'servie'): ?><option value="payee">Marquer comme payée</option><?php endif; ?>
					</select>
					<button class="btn btn-secondary" type="submit">Mettre à jour</button>
				</form>
			<?php endif; ?>
			<?php if ($canManage && $order['status'] !== 'annulee' && $order['status'] !== 'payee'): ?>
				<form method="POST" action="/orders/<?= (int) $order['id'] ?>/cancel" onsubmit="return confirm('Annuler cette commande ?')">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
					<button class="btn btn-secondary" type="submit">Annuler</button>
				</form>
				<form method="POST" action="/orders/<?= (int) $order['id'] ?>/delete" onsubmit="return confirm('Mettre cette commande dans la corbeille ?')">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
					<button class="btn btn-secondary" type="submit">Supprimer</button>
				</form>
			<?php endif; ?>
		</div>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
