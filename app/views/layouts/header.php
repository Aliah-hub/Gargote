<?php

use app\utils\Traduction;

?>
<!DOCTYPE html>
<html lang="<?= Traduction::codeLangue() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $e(Traduction::traduire($title ?? 'Gargote')) ?></title>
	<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
	<?php $activeMenu = $active ?? ''; require __DIR__ . '/topbar.php'; ?>
	<main class="container">
		<?php if (!empty($success)): ?>
			<div class="alert alert-success" role="status"><span aria-hidden="true">✓</span><span><?= $e($success) ?></span></div>
		<?php endif; ?>
		<?php if (!empty($error)): ?>
			<div class="alert alert-error" role="alert"><span aria-hidden="true">⚠</span><span><?= $e($error) ?></span></div>
		<?php endif; ?>
