<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = $activeMenu ?? '';
$role = $userRole ?? 'utilisateur';
$manager = in_array($role, ['gestionnaire', 'administrateur'], true);
?>
<header class="topbar">
	<a class="brand" href="<?= $manager ? '/dashboard' : '/orders' ?>">
		<span class="brand-dot" aria-hidden="true">G</span>
		<span>Gargote</span>
	</a>
	<nav class="nav-links" aria-label="Menu principal">
		<?php if ($manager): ?><a href="/dashboard" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Accueil</a><?php endif; ?>
		<a href="/products" class="<?= $active === 'products' ? 'active' : '' ?>">Produits</a>
		<a href="/orders" class="<?= $active === 'orders' ? 'active' : '' ?>">Commandes</a>
		<?php if ($manager): ?>
			<a href="/categories" class="<?= $active === 'categories' ? 'active' : '' ?>">Catégories</a>
			<a href="/trash" class="<?= $active === 'trash' ? 'active' : '' ?>">Corbeille</a>
		<?php endif; ?>
		<a href="/clients" class="<?= $active === 'clients' ? 'active' : '' ?>">Clients</a>
		<a href="/profile" class="<?= $active === 'profile' ? 'active' : '' ?>">Mon profil</a>
		<?php if ($role === 'administrateur'): ?>
			<a href="/admin/users" class="<?= $active === 'admin_users' ? 'active' : '' ?>">Comptes</a>
			<a href="/admin/logs" class="<?= $active === 'admin_logs' ? 'active' : '' ?>">Journal</a>
		<?php endif; ?>
		<form method="POST" action="/logout" class="inline-form">
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
			<button type="submit" class="btn btn-secondary">Déconnexion</button>
		</form>
	</nav>
</header>
