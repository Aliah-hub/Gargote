<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Gestion des comptes — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/dashboard">Accueil</a> &rsaquo; <span>Administration — Comptes</span>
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

		<section class="page-banner">
			<div class="page-banner-left">
				<img class="page-banner-img" src="/assets/images/dish-soup.jpg" alt="Administration des comptes">
				<div>
					<h1>Comptes utilisateurs (<?= (int) $total ?>)</h1>
					<p>Attribuez les rôles et activez ou désactivez les comptes de l'équipe.</p>
				</div>
			</div>
			<a href="/admin/journal" class="btn btn-secondary">Voir le journal des actions</a>
		</section>

		<section class="card">
			<form method="GET" action="/admin/users" class="filter-bar">
				<div class="form-group">
					<label for="q">Rechercher (nom ou e-mail)</label>
					<input type="text" id="q" name="q" value="<?= $e($search) ?>" placeholder="Ex : ravo">
				</div>
				<button type="submit" class="btn btn-secondary">Rechercher</button>
				<?php if ($search !== ''): ?>
					<a href="/admin/users" class="btn btn-secondary">Réinitialiser</a>
				<?php endif; ?>
			</form>

			<?php if (empty($users)): ?>
				<div class="empty-state">
					<p>Aucun compte utilisateur trouvé.</p>
				</div>
			<?php else: ?>
				<div class="table-responsive">
					<table>
						<thead>
							<tr>
								<th>Utilisateur</th>
								<th>E-mail</th>
								<th>Rôle &amp; État</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($users as $u): ?>
								<?php $initial = mb_strtoupper(mb_substr((string) $u['full_name'], 0, 1)); ?>
								<tr>
									<td>
										<div class="user-cell">
											<span class="avatar-circle" aria-hidden="true"><?= $e($initial) ?></span>
											<div>
												<strong><?= $e((string) $u['full_name']) ?></strong>
												<?php if ((int) $u['id'] === (int) $currentUserId): ?>
													<span class="badge">Vous</span>
												<?php endif; ?>
											</div>
										</div>
									</td>
									<td><?= $e((string) $u['email']) ?></td>
									<td>
										<form method="POST" action="/admin/users/<?= (int) $u['id'] ?>/role" class="actions-row" data-prevent-double-submit="1">
											<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
											<select name="role" aria-label="Rôle de <?= $e((string) $u['full_name']) ?>">
												<?php foreach ($allowedRoles as $r): ?>
													<option value="<?= $e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>>
														<?= $e($r) ?>
													</option>
												<?php endforeach; ?>
											</select>
											<select name="is_active" aria-label="Statut de <?= $e((string) $u['full_name']) ?>">
												<option value="1" <?= (int) $u['is_active'] === 1 ? 'selected' : '' ?>>Actif</option>
												<option value="0" <?= (int) $u['is_active'] === 0 ? 'selected' : '' ?>>Désactivé</option>
											</select>
											<button type="submit" class="btn btn-secondary btn-sm">Enregistrer</button>
										</form>
									</td>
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
								<a href="/admin/users?<?= $e(http_build_query(['q' => $search, 'page' => $page - 1])) ?>" class="btn btn-secondary btn-sm">&laquo; Précédent</a>
							<?php endif; ?>
							<?php if ($page < $totalPages): ?>
								<a href="/admin/users?<?= $e(http_build_query(['q' => $search, 'page' => $page + 1])) ?>" class="btn btn-secondary btn-sm">Suivant &raquo;</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</main>
	<?php require __DIR__ . '/../layouts/footer.php'; ?>
