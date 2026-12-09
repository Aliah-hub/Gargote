<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$canDelete = in_array($userRole ?? '', ['gestionnaire', 'administrateur'], true);

$buildUrl = static function (array $extra) use ($search, $sort, $dir, $page): string {
	$params = array_merge([
		'q' => $search,
		'sort' => $sort,
		'dir' => $dir,
		'page' => $page,
	], $extra);
	return '/clients?' . http_build_query($params);
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Clients — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/dashboard">Accueil</a> &rsaquo; <span>Clients</span>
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
				<img class="page-banner-img" src="/assets/images/hero-dish.jpg" alt="Clients de la gargote">
				<div>
					<h1>Clients (<?= (int) $total ?>)</h1>
					<p>Gérez les clients réguliers et leurs coordonnées.</p>
				</div>
			</div>
			<a href="/clients/create" class="btn btn-primary btn-auto">+ Nouveau client</a>
		</section>

		<section class="card">
			<form method="GET" action="/clients" class="filter-bar">
				<div class="form-group">
					<label for="q">Rechercher (nom, téléphone, e-mail)</label>
					<input type="text" id="q" name="q" value="<?= $e($search) ?>" placeholder="Ex : Rakoto ou 034...">
				</div>
				<div class="form-group">
					<label for="sort">Trier par</label>
					<select id="sort" name="sort">
						<option value="full_name" <?= $sort === 'full_name' ? 'selected' : '' ?>>Nom</option>
						<option value="phone" <?= $sort === 'phone' ? 'selected' : '' ?>>Téléphone</option>
						<option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Date d'ajout</option>
					</select>
				</div>
				<div class="form-group">
					<label for="dir">Ordre</label>
					<select id="dir" name="dir">
						<option value="ASC" <?= $dir === 'ASC' ? 'selected' : '' ?>>Croissant</option>
						<option value="DESC" <?= $dir === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
					</select>
				</div>
				<button type="submit" class="btn btn-secondary">Filtrer</button>
				<?php if ($search !== ''): ?>
					<a href="/clients" class="btn btn-secondary">Réinitialiser</a>
				<?php endif; ?>
			</form>

			<?php if (empty($customers)): ?>
				<div class="empty-state">
					<p><strong>Aucun client trouvé.</strong></p>
					<p>
						<?php if ($search !== ''): ?>
							Aucun client ne correspond à « <?= $e($search) ?> ».
						<?php else: ?>
							La liste des clients est vide pour le moment.
						<?php endif; ?>
					</p>
					<a href="/clients/create" class="btn btn-primary btn-auto">Ajouter un premier client</a>
				</div>
			<?php else: ?>
				<div class="table-responsive">
					<table>
						<thead>
							<tr>
								<th>Client</th>
								<th>Téléphone</th>
								<th>E-mail</th>
								<th>Adresse</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($customers as $c): ?>
								<?php $initial = mb_strtoupper(mb_substr((string) $c['full_name'], 0, 1)); ?>
								<tr>
									<td>
										<div class="user-cell">
											<span class="avatar-circle" aria-hidden="true"><?= $e($initial) ?></span>
											<a href="/clients/<?= (int) $c['id'] ?>">
												<strong><?= $e((string) $c['full_name']) ?></strong>
											</a>
										</div>
									</td>
									<td><?= $e((string) $c['phone']) ?></td>
									<td><?= $c['email'] ? $e((string) $c['email']) : '<span class="badge badge-muted">—</span>' ?></td>
									<td><?= $c['address'] ? $e((string) $c['address']) : '<span class="badge badge-muted">—</span>' ?></td>
									<td>
										<div class="actions-row">
											<a href="/clients/<?= (int) $c['id'] ?>" class="btn btn-secondary btn-sm">Voir</a>
											<a href="/clients/<?= (int) $c['id'] ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
											<?php if ($canDelete): ?>
												<form
													method="POST"
													action="/clients/<?= (int) $c['id'] ?>/delete"
													class="inline-form"
													data-prevent-double-submit="1"
													data-confirm="Voulez-vous vraiment supprimer ce client ?"
												>
													<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
													<button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
												</form>
											<?php endif; ?>
										</div>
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
								<a href="<?= $e($buildUrl(['page' => $page - 1])) ?>" class="btn btn-secondary btn-sm">&laquo; Précédent</a>
							<?php endif; ?>
							<?php if ($page < $totalPages): ?>
								<a href="<?= $e($buildUrl(['page' => $page + 1])) ?>" class="btn btn-secondary btn-sm">Suivant &raquo;</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</main>
	<?php require __DIR__ . '/../layouts/footer.php'; ?>
