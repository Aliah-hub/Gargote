<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = 'categories';
include __DIR__ . '/../layouts/header.php';
$action = $category === null ? '/categories' : '/categories/' . (int) $category['id'];
$value = static fn(string $key): string => (string) ($old[$key] ?? $category[$key] ?? '');
?>
	<section class="card form-card">
		<h1><?= $e($title) ?></h1>
		<form method="POST" action="<?= $e($action) ?>" data-prevent-double-submit>
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
			<div class="form-group"><label for="name">Nom</label><input id="name" name="name" type="text" required maxlength="100" aria-describedby="name-error" value="<?= $e($value('name')) ?>"><?php if (!empty($errors['name'])): ?><small class="field-error" id="name-error"><?= $e($errors['name']) ?></small><?php endif; ?></div>
			<div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="3"><?= $e($value('description')) ?></textarea></div>
			<div class="form-group"><label for="sort_order">Ordre d'affichage</label><input id="sort_order" name="sort_order" type="number" min="0" aria-describedby="sort-order-error" value="<?= $e($value('sort_order') !== '' ? $value('sort_order') : '0') ?>"><?php if (!empty($errors['sort_order'])): ?><small class="field-error" id="sort-order-error"><?= $e($errors['sort_order']) ?></small><?php endif; ?></div>
			<button class="btn btn-primary" type="submit">Enregistrer</button>
		</form>
	</section>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
