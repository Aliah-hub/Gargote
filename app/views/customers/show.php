<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$canDelete = in_array($userRole ?? '', ['gestionnaire', 'administrateur'], true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Fiche client — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/dashboard">Accueil</a> &rsaquo;
			<a href="/clients">Clients</a> &rsaquo;
			<span><?= $e((string) $customer['full_name']) ?></span>
		</nav>

		<?php if (!empty($success)): ?>
			<div class="alert alert-success" role="status">
				<span aria-hidden="true">✓</span>
				<span><?= $e($success) ?></span>
			</div>
		<?php endif; ?>

		<?php if (!empty($error)): ?>
			<div class="alert alert-error" role="alert">
				<span aria-hidden="true">⚠</span>
				<span><?= $e($error) ?></span>
			</div>
		<?php endif; ?>

		<section class="card">
			<div class="page-header">
				<div>
					<h1><?= $e((string) $customer['full_name']) ?></h1>
					<p class="subtitle">Fiche client n°<?= (int) $customer['id'] ?></p>
				</div>
				<div class="actions-row">
					<a href="/clients" class="btn btn-secondary">Retour à la liste</a>
					<a href="/clients/<?= (int) $customer['id'] ?>/edit" class="btn btn-primary btn-auto">Modifier</a>
					<?php if ($canDelete): ?>
						<form
							method="POST"
							action="/clients/<?= (int) $customer['id'] ?>/delete"
							class="inline-form"
							data-prevent-double-submit="1"
							data-confirm="Voulez-vous vraiment supprimer ce client ?"
						>
							<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
							<button type="submit" class="btn btn-danger">Supprimer</button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<div class="detail-grid">
				<div class="detail-item">
					<strong>Téléphone</strong>
					<span><?= $e((string) $customer['phone']) ?></span>
				</div>
				<div class="detail-item">
					<strong>E-mail</strong>
					<span><?= $customer['email'] ? $e((string) $customer['email']) : 'Non renseigné' ?></span>
				</div>
				<div class="detail-item">
					<strong>Adresse</strong>
					<span><?= $customer['address'] ? $e((string) $customer['address']) : 'Non renseignée' ?></span>
				</div>
				<div class="detail-item">
					<strong>Client depuis</strong>
					<span><?= $e((string) $customer['created_at']) ?></span>
				</div>
			</div>

			<?php if (!empty($customer['notes'])): ?>
				<div class="detail-item">
					<strong>Notes / Préférences</strong>
					<p><?= nl2br($e((string) $customer['notes'])) ?></p>
				</div>
			<?php endif; ?>
		</section>

		<section class="card">
			<h2>Historique des commandes (<?= count($orders) ?>)</h2>
			<?php if (empty($orders)): ?>
				<div class="empty-state">
					<p>Ce client n'a pas encore passé de commande.</p>
				</div>
			<?php else: ?>
				<div class="table-responsive">
					<table>
						<thead>
							<tr>
								<th>Numéro</th>
								<th>Date</th>
								<th>Table</th>
								<th>Serveur</th>
								<th>Statut</th>
								<th>Total</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($orders as $o): ?>
								<tr>
									<td><strong><?= $e((string) $o['order_number']) ?></strong></td>
									<td><?= $e((string) $o['ordered_at']) ?></td>
									<td><?= $o['table_label'] ? $e((string) $o['table_label']) : '—' ?></td>
									<td><?= $e((string) $o['server_name']) ?></td>
									<td><span class="badge"><?= $e((string) $o['status']) ?></span></td>
									<td><?= number_format((int) $o['total_ariary'], 0, ',', ' ') ?> Ar</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
	</main>
	<script src="/assets/js/app.js"></script>
</body>
</html>

