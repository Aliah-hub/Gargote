<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Journal des actions — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/dashboard">Accueil</a> &rsaquo;
			<a href="/admin/users">Administration</a> &rsaquo;
			<span>Journal des actions</span>
		</nav>

		<section class="page-banner">
			<div class="page-banner-left">
				<img class="page-banner-img" src="/assets/images/dish-drink.jpg" alt="Journal d'audit">
				<div>
					<h1>Journal des actions (<?= (int) $total ?>)</h1>
					<p>Historique des connexions, modifications et suppressions.</p>
				</div>
			</div>
			<a href="/admin/users" class="btn btn-secondary">Retour aux comptes</a>
		</section>

		<section class="card">
			<form method="GET" action="/admin/logs" class="filter-bar">
				<div class="form-group">
					<label for="action">Filtrer par action</label>
					<input type="text" id="action" name="action" value="<?= $e($actionFilter) ?>" placeholder="Ex : CUSTOMER_CREATE ou LOGIN">
				</div>
				<button type="submit" class="btn btn-secondary">Filtrer</button>
				<?php if ($actionFilter !== ''): ?>
					<a href="/admin/logs" class="btn btn-secondary">Réinitialiser</a>
				<?php endif; ?>
			</form>

			<?php if (empty($logs)): ?>
				<div class="empty-state">
					<p>Aucune entrée dans le journal pour ce filtre.</p>
				</div>
			<?php else: ?>
				<div class="table-responsive">
					<table>
						<thead>
							<tr>
								<th>Date</th>
								<th>Utilisateur</th>
								<th>Action</th>
								<th>Cible</th>
								<th>Détails</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($logs as $log): ?>
								<tr>
									<td><?= $e((string) $log['created_at']) ?></td>
									<td><?= $log['user_name'] ? $e((string) $log['user_name']) : 'Système' ?></td>
									<td><span class="badge"><?= $e((string) $log['action']) ?></span></td>
									<td><?= $e((string) $log['entity_type']) ?><?= $log['entity_id'] !== null ? ' #' . (int) $log['entity_id'] : '' ?></td>
									<td><?= $log['details'] ? $e((string) $log['details']) : '—' ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php if ($totalPages > 1): ?>
					<div class="pagination" aria-label="Pagination">
						<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
						<div class="actions-row">
							<?php if ($page > 1): ?>
								<a href="/admin/logs?<?= $e(http_build_query(['action' => $actionFilter, 'page' => $page - 1])) ?>" class="btn btn-secondary btn-sm">&laquo; Précédent</a>
							<?php endif; ?>
							<?php if ($page < $totalPages): ?>
								<a href="/admin/logs?<?= $e(http_build_query(['action' => $actionFilter, 'page' => $page + 1])) ?>" class="btn btn-secondary btn-sm">Suivant &raquo;</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</main>
	<?php require __DIR__ . '/../layouts/footer.php'; ?>
