<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Page introuvable (404)') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<section class="card">
			<h1>404 — Page introuvable</h1>
			<p>Cette adresse n'existe pas ou a été déplacée.</p>
			<a href="/" class="btn btn-primary">Retour à l'accueil</a>
		</section>
	</main>
</body>
</html>

