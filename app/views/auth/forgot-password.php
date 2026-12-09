<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Mot de passe oublié — Gargote') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<div class="auth-grid">
			<section class="auth-hero">
				<img src="/assets/images/dish-soup.jpg" alt="Plat chaud de la gargote">
				<h1>Récupération</h1>
				<p class="subtitle">Recevez un lien sécurisé valable 30 minutes (à usage unique).</p>
			</section>

			<section class="auth-panel">
				<h1>Mot de passe oublié</h1>
				<p class="subtitle">Entrez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>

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

				<form method="POST" action="/forgot-password" data-prevent-double-submit="1">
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

					<button type="submit" class="btn btn-primary" data-loading-text="Envoi...">
						Envoyer le lien
					</button>
				</form>

				<p class="auth-footer">
					<a href="/login">Retour à la connexion</a>
				</p>
			</section>
		</div>
	</main>
	<footer class="site-footer">Gargote — Cuisine fraîche &amp; gestion de restaurant</footer>
	<script src="/assets/js/app.js"></script>
</body>
</html>

