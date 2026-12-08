<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Client — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/dashboard">Accueil</a> &rsaquo;
			<a href="/clients">Clients</a> &rsaquo;
			<span><?= $isEdit ? 'Modifier' : 'Nouveau client' ?></span>
		</nav>

		<section class="card">
			<div class="page-header">
				<h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>
				<a href="/clients" class="btn btn-secondary">Annuler</a>
			</div>

			<?php if (!empty($error)): ?>
				<div class="alert alert-error" role="alert">
					<span aria-hidden="true">⚠</span>
					<span><?= $e($error) ?></span>
				</div>
			<?php endif; ?>

			<form method="POST" action="<?= $e($actionUrl) ?>" data-prevent-double-submit="1">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

				<div class="form-group">
					<label for="full_name">Nom complet *</label>
					<input
						type="text"
						id="full_name"
						name="full_name"
						value="<?= $e((string) ($customer['full_name'] ?? '')) ?>"
						required
						minlength="2"
						placeholder="Ex : Rakoto Jean"
					>
				</div>

				<div class="form-group">
					<label for="phone">Téléphone *</label>
					<input
						type="tel"
						id="phone"
						name="phone"
						value="<?= $e((string) ($customer['phone'] ?? '')) ?>"
						required
						minlength="6"
						placeholder="Ex : 034 12 345 67"
					>
				</div>

				<div class="form-group">
					<label for="email">Adresse e-mail (optionnel)</label>
					<input
						type="email"
						id="email"
						name="email"
						value="<?= $e((string) ($customer['email'] ?? '')) ?>"
						placeholder="ex: rakoto@mail.mg"
					>
				</div>

				<div class="form-group">
					<label for="address">Adresse (optionnel)</label>
					<input
						type="text"
						id="address"
						name="address"
						value="<?= $e((string) ($customer['address'] ?? '')) ?>"
						placeholder="Ex : Analakely, Antananarivo"
					>
				</div>

				<div class="form-group">
					<label for="notes">Notes / Allergies / Préférences (optionnel)</label>
					<textarea id="notes" name="notes" placeholder="Ex : Sans piment"><?= $e((string) ($customer['notes'] ?? '')) ?></textarea>
				</div>

				<div class="actions-row">
					<button type="submit" class="btn btn-primary btn-auto" data-loading-text="Enregistrement...">
						<?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?>
					</button>
					<a href="/clients" class="btn btn-secondary">Annuler</a>
				</div>
			</form>
		</section>
	</main>
	<script src="/assets/js/app.js"></script>
</body>
</html>

