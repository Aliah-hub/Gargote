<?php

use app\utils\Traduction;

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$traduire = static fn(string $texte): string => Traduction::traduire($texte);
$initial = mb_strtoupper(mb_substr((string) $user['full_name'], 0, 1));
$preferences = $preferences ?? ['langue' => 'fr', 'notifications_actives' => 1];
?>
<!DOCTYPE html>
<html lang="<?= Traduction::codeLangue() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($traduire($title ?? 'Mon profil — Gargote')) ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php require __DIR__ . '/../layouts/topbar.php'; ?>

	<main class="container">
		<nav class="breadcrumb" aria-label="<?= $e($traduire("Fil d'Ariane")) ?>">
			<a href="/dashboard"><?= $e($traduire('Accueil')) ?></a> &rsaquo; <span><?= $e($traduire('Mon profil')) ?></span>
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
				<span class="avatar-circle avatar-lg" aria-hidden="true"><?= $e($initial) ?></span>
				<div>
					<h1><?= $e((string) $user['full_name']) ?></h1>
					<p>Rôle : <span class="badge"><?= $e((string) $user['role']) ?></span> (seul un administrateur peut modifier les rôles).</p>
				</div>
			</div>
		</section>

		<section class="card">
			<h2><?= $e($traduire('Préférences')) ?></h2>
			<form method="POST" action="/profile/preferences" data-prevent-double-submit="1">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
				<div class="form-group">
					<label for="langue"><?= $e($traduire('Langue')) ?></label>
					<select id="langue" name="langue" required>
						<option value="fr" <?= ($preferences['langue'] ?? 'fr') === 'fr' ? 'selected' : '' ?>><?= $e($traduire('Français')) ?></option>
						<option value="mg" <?= ($preferences['langue'] ?? 'fr') === 'mg' ? 'selected' : '' ?>><?= $e($traduire('Malagasy')) ?></option>
					</select>
				</div>
				<div class="form-group">
					<span><?= $e($traduire('Notifications')) ?></span>
					<p class="subtitle"><?= $e($traduire('Afficher les alertes de stock et de commandes sur le tableau de bord.')) ?></p>
					<label for="notifications_actives">
						<input type="hidden" name="notifications_actives" value="0">
						<input type="checkbox" id="notifications_actives" name="notifications_actives" value="1" <?= (int) ($preferences['notifications_actives'] ?? 1) === 1 ? 'checked' : '' ?>>
						<?= $e($traduire('Activer les notifications')) ?>
					</label>
				</div>
				<button type="submit" class="btn btn-primary btn-auto"><?= $e($traduire('Enregistrer les préférences')) ?></button>
			</form>
		</section>

		<section class="card">
			<h2><?= $e($traduire('Informations personnelles')) ?></h2>
			<form method="POST" action="/profile" data-prevent-double-submit="1">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

				<div class="form-group">
					<label for="full_name"><?= $e($traduire('Nom complet')) ?></label>
					<input type="text" id="full_name" name="full_name" value="<?= $e($oldFullName) ?>" required minlength="2">
				</div>

				<div class="form-group">
					<label for="email"><?= $e($traduire('Adresse e-mail')) ?></label>
					<input type="email" id="email" name="email" value="<?= $e($oldEmail) ?>" required>
				</div>

				<?php if (!empty($user['pending_email'])): ?>
					<div class="alert alert-error" role="status">
						<span aria-hidden="true">⚠</span>
						<span>
							Adresse actuelle : <?= $e((string) $user['email']) ?>.
							La nouvelle adresse <?= $e((string) $user['pending_email']) ?> reste en attente de vérification.
						</span>
					</div>
				<?php elseif ($user['email_verified_at'] === null): ?>
					<div class="alert alert-error" role="status">
						<span aria-hidden="true">⚠</span>
						<span>Cette adresse e-mail n'est pas encore vérifiée.</span>
					</div>
				<?php else: ?>
					<p class="subtitle">Adresse vérifiée.</p>
				<?php endif; ?>

				<div class="form-group">
					<label for="current_password_email"><?= $e($traduire("Mot de passe actuel (obligatoire seulement si vous changez d'e-mail)")) ?></label>
					<input type="password" id="current_password_email" name="current_password_email" autocomplete="current-password">
				</div>

				<button type="submit" class="btn btn-primary btn-auto" data-loading-text="Enregistrement...">
					<?= $e($traduire('Mettre à jour le profil')) ?>
				</button>
			</form>
			<?php if (!empty($user['pending_email']) || $user['email_verified_at'] === null): ?>
				<form method="POST" action="/profile/email/resend" data-prevent-double-submit="1">
					<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
					<button type="submit" class="btn btn-secondary btn-auto" data-loading-text="Envoi...">
						<?= $e($traduire('Renvoyer le lien de vérification')) ?>
					</button>
				</form>
			<?php endif; ?>
		</section>

		<section class="card">
			<h2><?= $e($traduire('Changer mon mot de passe')) ?></h2>
			<p class="subtitle"><?= $e($traduire('Pour votre sécurité, vous devez saisir votre mot de passe actuel.')) ?></p>

			<form method="POST" action="/profile/password" data-prevent-double-submit="1">
				<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

				<div class="form-group">
					<label for="current_password"><?= $e($traduire('Mot de passe actuel *')) ?></label>
					<input type="password" id="current_password" name="current_password" required autocomplete="current-password">
				</div>

				<div class="form-group">
					<label for="new_password"><?= $e($traduire('Nouveau mot de passe (8 caractères minimum) *')) ?></label>
					<input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
				</div>

				<div class="form-group">
					<label for="confirm_password"><?= $e($traduire('Confirmer le nouveau mot de passe *')) ?></label>
					<input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
				</div>

				<button type="submit" class="btn btn-primary btn-auto" data-loading-text="Modification...">
					<?= $e($traduire('Changer le mot de passe')) ?>
				</button>
			</form>
		</section>
	</main>
	<?php require __DIR__ . '/../layouts/footer.php'; ?>
