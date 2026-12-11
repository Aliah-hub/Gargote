<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'orders';
include __DIR__ . '/../layouts/header.php';
$action = $order === null ? '/orders' : '/orders/' . (int) $order['id'];
$oldItems = is_array($old['items'] ?? null) ? $old['items'] : [];
$rowCount = max(4, count($lines), count($oldItems));
$oldValue = static function (string $key) use ($old, $order): string {
	return (string) ($old[$key] ?? $order[$key] ?? '');
};
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<?php if ($customers === [] || $products === []): ?>
			<p class="empty-state">Ajoutez au moins un client et un produit disponible avant de créer une commande.</p>
		<?php else: ?>
			<form method="POST" action="<?= $e($action) ?>" data-prevent-double-submit<?= $order === null ? ' data-network-retry' : '' ?>>
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
				<?php if ($order === null): ?>
					<input type="hidden" name="submission_key" value="<?= $e($submissionToken) ?>">
					<div class="network-feedback" data-network-feedback role="status" aria-live="polite" hidden>
						<p data-network-message></p>
						<button class="btn btn-secondary btn-sm" type="button" data-network-retry-button hidden>Réessayer</button>
					</div>
				<?php endif; ?>
				<div class="form-group"><label for="customer_id">Client</label><select id="customer_id" name="customer_id" required aria-describedby="customer-error"><option value="">Choisir</option><?php foreach ($customers as $customer): ?><option value="<?= (int) $customer['id'] ?>" <?= (int) $oldValue('customer_id') === (int) $customer['id'] ? 'selected' : '' ?>><?= $e($customer['full_name']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['customer_id'])): ?><small class="field-error" id="customer-error"><?= $e($errors['customer_id']) ?></small><?php endif; ?></div>
				<div class="form-group"><label for="table_label">Table</label><input id="table_label" name="table_label" type="text" maxlength="60" value="<?= $e($oldValue('table_label')) ?>"></div>
				<div class="form-group"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="2"><?= $e($oldValue('notes')) ?></textarea></div>
				<h2>Produits commandés</h2>
				<?php if (!empty($errors['items'])): ?><p class="field-error" role="alert"><?= $e($errors['items']) ?></p><?php endif; ?>
				<?php for ($index = 0; $index < $rowCount; $index++): $line = $lines[$index] ?? []; ?>
					<div class="order-line">
						<?php $oldLine = is_array($oldItems[$index] ?? null) ? $oldItems[$index] : []; ?>
						<div class="form-group"><label for="product_<?= $index ?>">Produit</label><select id="product_<?= $index ?>" name="items[<?= $index ?>][product_id]"><option value="">Aucun</option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>" <?= (int) ($oldLine['product_id'] ?? $line['product_id'] ?? 0) === (int) $product['id'] ? 'selected' : '' ?>><?= $e($product['name']) ?> — <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar (stock <?= (int) $product['stock_quantity'] ?>)</option><?php endforeach; ?></select><?php if (!empty($errors['items_' . $index])): ?><small class="field-error"><?= $e($errors['items_' . $index]) ?></small><?php endif; ?></div>
						<div class="form-group"><label for="quantity_<?= $index ?>">Quantité</label><input id="quantity_<?= $index ?>" name="items[<?= $index ?>][quantity]" type="number" min="1" max="1000" aria-describedby="line-error-<?= $index ?>" value="<?= $e((string) ($oldLine['quantity'] ?? $line['quantity'] ?? '')) ?>"><?php if (!empty($errors['items_' . $index])): ?><small class="field-error" id="line-error-<?= $index ?>"><?= $e($errors['items_' . $index]) ?></small><?php endif; ?></div>
					</div>
				<?php endfor; ?>
				<button class="btn btn-primary" type="submit">Enregistrer la commande</button>
			</form>
		<?php endif; ?>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
