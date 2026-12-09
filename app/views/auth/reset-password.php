<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Nouveau mot de passe — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<div class="auth-grid">
			<section class="auth-hero">
				<img src="/assets/images/dish-grill.jpg" alt="Grillades de la gargote">
				<h1>Nouveau mot de passe</h1>
				<p class="subtitle">Choisissez un mot de passe d'au moins 8 caractères.</p>
			</section>

			<section class="auth-panel">
				<h1>Réinitialiser</h1>
				<p class="subtitle">Saisissez votre nouveau mot de passe ci-dessous.</p>

				<?php if (!empty($error)): ?>
					<div class="alert alert-error" role="alert">
						<span aria-hidden="true">⚠</span>
						<span><?= $e($error) ?></span>
					</div>
				<?php endif; ?>

				<?php if (empty($tokenValid)): ?>
					<div class="alert alert-error" role="alert">
						<span aria-hidden="true">⚠</span>
						<span><?= $e($tokenError ?? 'Ce lien de réinitialisation est invalide.') ?></span>
					</div>
					<p class="auth-footer">
						<a href="/forgot-password">Faire une nouvelle demande</a> · <a href="/login">Connexion</a>
					</p>
				<?php else: ?>
					<form method="POST" action="/reset-password" data-prevent-double-submit="1">
						<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
						<input type="hidden" name="token" value="<?= $e($token) ?>">

						<div class="form-group">
							<label for="password">Nouveau mot de passe (8 caractères minimum)</label>
							<input
								type="password"
								id="password"
								name="password"
								required
								minlength="8"
								autocomplete="new-password"
							>
						</div>

						<div class="form-group">
							<label for="password_confirm">Confirmer le mot de passe</label>
							<input
								type="password"
								id="password_confirm"
								name="password_confirm"
								required
								minlength="8"
								autocomplete="new-password"
							>
						</div>

						<button type="submit" class="btn btn-primary" data-loading-text="Enregistrement...">
							Enregistrer le mot de passe
						</button>
					</form>
				<?php endif; ?>
			</section>
		</div>
	</main>
	<footer class="site-footer">Gargote — Cuisine fraîche &amp; gestion de restaurant</footer>
	<script src="/assets/js/app.js"></script>
</body>
</html>

