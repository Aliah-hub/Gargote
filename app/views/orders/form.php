<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'orders';
include __DIR__ . '/../layouts/header.php';
$action = $order === null ? '/orders' : '/orders/' . (int) $order['id'];
$rowCount = max(4, count($lines));
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<?php if ($customers === [] || $products === []): ?>
			<p class="empty-state">Ajoutez au moins un client et un produit disponible avant de créer une commande.</p>
		<?php else: ?>
			<form method="POST" action="<?= $e($action) ?>">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
				<div class="form-group"><label for="customer_id">Client</label><select id="customer_id" name="customer_id" required><option value="">Choisir</option><?php foreach ($customers as $customer): ?><option value="<?= (int) $customer['id'] ?>" <?= (int) ($order['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= $e($customer['full_name']) ?></option><?php endforeach; ?></select></div>
				<div class="form-group"><label for="table_label">Table</label><input id="table_label" name="table_label" type="text" maxlength="60" value="<?= $e($order['table_label'] ?? '') ?>"></div>
				<div class="form-group"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="2"><?= $e($order['notes'] ?? '') ?></textarea></div>
				<h2>Produits commandés</h2>
				<?php for ($index = 0; $index < $rowCount; $index++): $line = $lines[$index] ?? []; ?>
					<div class="order-line">
						<div class="form-group"><label for="product_<?= $index ?>">Produit</label><select id="product_<?= $index ?>" name="items[<?= $index ?>][product_id]"><option value="">Aucun</option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>" <?= (int) ($line['product_id'] ?? 0) === (int) $product['id'] ? 'selected' : '' ?>><?= $e($product['name']) ?> — <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</option><?php endforeach; ?></select></div>
						<div class="form-group"><label for="quantity_<?= $index ?>">Quantité</label><input id="quantity_<?= $index ?>" name="items[<?= $index ?>][quantity]" type="number" min="1" max="1000" value="<?= (int) ($line['quantity'] ?? '') ?>"></div>
					</div>
				<?php endfor; ?>
				<button class="btn btn-primary" type="submit">Enregistrer la commande</button>
			</form>
		<?php endif; ?>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
