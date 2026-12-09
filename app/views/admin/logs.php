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
			<form method="GET" action="/admin/journal" class="filter-bar">
				<div class="form-group">
					<label for="action">Action</label>
					<input type="text" id="action" name="action" list="actions-list" value="<?= $e($actionFilter) ?>" placeholder="Ex : LOGIN_FAILED">
					<datalist id="actions-list">
						<?php foreach ($actionsList as $act): ?>
							<option value="<?= $e((string) $act) ?>"></option>
						<?php endforeach; ?>
					</datalist>
				</div>
				<div class="form-group">
					<label for="user_id">Utilisateur</label>
					<select id="user_id" name="user_id">
						<option value="">Tous</option>
						<option value="system" <?= $userFilter === 'system' ? 'selected' : '' ?>>Système (non connecté)</option>
						<?php foreach ($usersList as $u): ?>
							<option value="<?= (int) $u['id'] ?>" <?= $userFilter === (string) $u['id'] ? 'selected' : '' ?>>
								<?= $e((string) $u['full_name']) ?> (<?= $e((string) $u['email']) ?>)
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="form-group">
					<label for="date_from">Du</label>
					<input type="date" id="date_from" name="date_from" value="<?= $e($dateFrom) ?>">
				</div>
				<div class="form-group">
					<label for="date_to">Au</label>
					<input type="date" id="date_to" name="date_to" value="<?= $e($dateTo) ?>">
				</div>
				<button type="submit" class="btn btn-secondary">Filtrer</button>
				<?php if ($actionFilter !== '' || $userFilter !== '' || $dateFrom !== '' || $dateTo !== ''): ?>
					<a href="/admin/journal" class="btn btn-secondary">Réinitialiser</a>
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
								<th>Adresse IP</th>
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
									<td><?= $log['ip_address'] ? $e((string) $log['ip_address']) : '—' ?></td>
									<td><?= $log['details'] ? $e((string) $log['details']) : '—' ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php if ($totalPages > 1): ?>
					<?php
					$queryBase = [
						'action' => $actionFilter,
						'user_id' => $userFilter,
						'date_from' => $dateFrom,
						'date_to' => $dateTo,
					];
					?>
					<div class="pagination" aria-label="Pagination">
						<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
						<div class="actions-row">
							<?php if ($page > 1): ?>
								<a href="/admin/journal?<?= $e(http_build_query($queryBase + ['page' => $page - 1])) ?>" class="btn btn-secondary btn-sm">&laquo; Précédent</a>
							<?php endif; ?>
							<?php if ($page < $totalPages): ?>
								<a href="/admin/journal?<?= $e(http_build_query($queryBase + ['page' => $page + 1])) ?>" class="btn btn-secondary btn-sm">Suivant &raquo;</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</main>
	<?php require __DIR__ . '/../layouts/footer.php'; ?>
