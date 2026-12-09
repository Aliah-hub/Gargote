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
		<div class="auth-grid">
			<section class="auth-hero">
				<img src="/assets/images/hero-dish.jpg" alt="Plat frais de la gargote">
				<h1>Gargote Fraîcheur</h1>
				<p class="subtitle">Cuisine maison du jour</p>
			</section>

			<section class="auth-panel">
				<h1>Connexion</h1>
				<p class="subtitle">Connectez-vous pour accéder à votre espace.</p>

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
					<a href="/forgot-password">Mot de passe oublié ?</a> · <a href="/register">Créer un compte</a>
				</p>
				<form method="POST" action="/verify-email/resend" data-prevent-double-submit="1">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
					<input type="hidden" name="email" value="<?= $e($oldEmail ?? '') ?>">
					<button type="submit" class="btn btn-secondary btn-auto" data-loading-text="Envoi...">
						Renvoyer le lien de vérification
					</button>
				</form>
			</section>
		</div>
	</main>
	<?php include __DIR__ . '/../layouts/footer.php'; ?>
	<script src="/assets/js/app.js"></script>
</body>
</html>
