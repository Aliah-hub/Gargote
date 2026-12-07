<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Accès refusé (403)') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<section class="card">
			<h1>403 — Accès refusé</h1>
			<p>Vous n'avez pas les droits nécessaires pour ouvrir cette page.</p>
			<a href="/dashboard" class="btn btn-primary">Retour à l'accueil</a>
		</section>
	</main>
</body>
</html>

