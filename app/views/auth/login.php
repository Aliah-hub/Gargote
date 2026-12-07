<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Connexion — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<section class="card">
			<h1>Gargote — Connexion</h1>
			<p class="subtitle">Connectez-vous pour accéder à votre espace de travail.</p>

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

			<form method="POST" action="/login" data-prevent-double-submit="1">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

				<div class="form-group">
					<label for="email">Adresse e-mail</label>
					<input
						type="email"
						id="email"
						name="email"
						value="<?= $e($oldEmail ?? '') ?>"
						required
						autocomplete="email"
						placeholder="ex: ravo@gargote.mg"
					>
				</div>

				<div class="form-group">
					<label for="password">Mot de passe</label>
					<input
						type="password"
						id="password"
						name="password"
						required
						autocomplete="current-password"
						placeholder="Votre mot de passe"
					>
				</div>

				<button type="submit" class="btn btn-primary" data-loading-text="Connexion...">
					Se connecter
				</button>
			</form>

			<p class="auth-footer">
				Pas encore de compte ? <a href="/register">Créer un compte</a>
			</p>

			<div class="demo-box">
				<strong>Comptes de test</strong> (mot de passe : <code>Gargote2026!</code>)<br>
				Admin : <code>admin@gargote.mg</code><br>
				Gérant : <code>gerant@gargote.mg</code><br>
				Serveur : <code>ravo@gargote.mg</code>
			</div>
		</section>
	</main>
	<script src="/assets/js/app.js"></script>
</body>
</html>

