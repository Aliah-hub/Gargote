<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'categories';
include __DIR__ . '/../layouts/header.php';
$action = $category === null ? '/categories' : '/categories/' . (int) $category['id'];
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<form method="POST" action="<?= $e($action) ?>">
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
			<div class="form-group"><label for="name">Nom</label><input id="name" name="name" type="text" required maxlength="100" value="<?= $e($category['name'] ?? '') ?>"></div>
			<div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3"><?= $e($category['description'] ?? '') ?></textarea></div>
			<div class="form-group"><label for="sort_order">Ordre d'affichage</label><input id="sort_order" name="sort_order" type="number" min="0" value="<?= (int) ($category['sort_order'] ?? 0) ?>"></div>
			<button class="btn btn-primary" type="submit">Enregistrer</button>
		</form>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
