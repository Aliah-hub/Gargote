<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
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
	<header class="topbar">
		<a class="brand" href="/dashboard">Gargote</a>
		<nav class="nav-links" aria-label="Menu principal">
			<a href="/dashboard" class="active">Accueil</a>
			<?php if (in_array($userRole, ['gestionnaire', 'administrateur'], true)): ?>
				<span>Gestion &amp; Chiffres (à venir)</span>
			<?php endif; ?>
			<?php if ($userRole === 'administrateur'): ?>
				<span>Administration (à venir)</span>
			<?php endif; ?>
			<form method="POST" action="/logout">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
				<button type="submit" class="btn btn-secondary">Déconnexion</button>
			</form>
		</nav>
	</header>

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
			<p>
				La connexion, l'inscription, la déconnexion et la base SQLite fonctionnent.
				Les prochains modules (Clients, Plats, Commandes, Tableau de bord) seront ajoutés ensuite.
			</p>
		</section>
	</main>
</body>
</html>

