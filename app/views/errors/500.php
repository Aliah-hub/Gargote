<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e($title ?? 'Erreur serveur (500)') ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<main class="auth-wrapper">
		<section class="card">
			<h1>500 — Erreur serveur</h1>
			<p>Une erreur est survenue. Réessayez plus tard ou retournez à l'accueil.</p>
			<a href="/dashboard" class="btn btn-primary">Retour à l'accueil</a>
		</section>
	</main>
</body>
</html>
