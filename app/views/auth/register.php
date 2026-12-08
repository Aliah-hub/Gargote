<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Inscription — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<div class="auth-grid">
			<section class="auth-hero">
				<img src="/assets/images/dish-salad.jpg" alt="Assiette fraîche de la gargote">
				<h1>Rejoindre Gargote</h1>
				<p class="subtitle">Créez votre compte serveur pour enregistrer les commandes en salle.</p>
			</section>

			<section class="auth-panel">
				<h1>Créer un compte</h1>
				<p class="subtitle">Inscription employé (rôle Serveur par défaut).</p>

				<?php if (!empty($error)): ?>
					<div class="alert alert-error" role="alert">
						<span aria-hidden="true">⚠</span>
						<span><?= $e($error) ?></span>
					</div>
				<?php endif; ?>

				<form method="POST" action="/register" data-prevent-double-submit="1">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

					<div class="form-group">
						<label for="full_name">Nom complet</label>
						<input
							type="text"
							id="full_name"
							name="full_name"
							value="<?= $e($oldFullName ?? '') ?>"
							required
							minlength="2"
							autocomplete="name"
							placeholder="Ex : Rabe Hery"
						>
					</div>

					<div class="form-group">
						<label for="email">Adresse e-mail</label>
						<input
							type="email"
							id="email"
							name="email"
							value="<?= $e($oldEmail ?? '') ?>"
							required
							autocomplete="email"
							placeholder="ex: hery@gargote.mg"
						>
					</div>

					<div class="form-group">
						<label for="password">Mot de passe (8 caractères minimum)</label>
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

					<button type="submit" class="btn btn-primary" data-loading-text="Création...">
						S'inscrire
					</button>
				</form>

				<p class="auth-footer">
					Déjà un compte ? <a href="/login">Se connecter</a>
				</p>
			</section>
		</div>
	</main>
	<footer class="site-footer">Gargote — Cuisine fraîche &amp; gestion de restaurant</footer>
	<script src="/assets/js/app.js"></script>
</body>
</html>
