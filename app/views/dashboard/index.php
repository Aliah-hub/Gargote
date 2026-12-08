<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$activeMenu = 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Tableau de bord — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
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
			<h1>Bonjour, <?= $e($userName) ?></h1>
			<p>
				Vous êtes connecté avec le rôle :
				<span class="badge"><?= $e($userRole) ?></span>
			</p>
			<div class="quick-actions">
				<a href="/clients" class="btn btn-primary btn-auto">Voir les clients</a>
				<a href="/clients/create" class="btn btn-secondary">Nouveau client</a>
				<a href="/profile" class="btn btn-secondary">Mon profil</a>
				<?php if ($userRole === 'administrateur'): ?>
					<a href="/admin/users" class="btn btn-secondary">Gérer les comptes</a>
					<a href="/admin/logs" class="btn btn-secondary">Journal des actions</a>
				<?php endif; ?>
			</div>
		</section>
	</main>
</body>
</html>
