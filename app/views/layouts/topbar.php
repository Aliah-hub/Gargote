<?php

use app\utils\Traduction;

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$traduire = static fn(string $texte): string => Traduction::traduire($texte);
$active = $activeMenu ?? '';
$role = $userRole ?? 'utilisateur';
$manager = in_array($role, ['gestionnaire', 'administrateur'], true);
?>
<header class="topbar">
	<a class="brand" href="<?= $manager ? '/dashboard' : '/orders' ?>">
		<span class="brand-dot" aria-hidden="true">G</span>
		<span>Gargote</span>
	</a>
	<nav class="nav-links" aria-label="<?= $e($traduire('Menu principal')) ?>">
		<?php if ($manager): ?>
			<a href="/dashboard" class="<?= $active === 'dashboard' ? 'active' : '' ?>">
				<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
				<span><?= $e($traduire('Accueil')) ?></span>
			</a>
		<?php endif; ?>
		<a href="/products" class="<?= $active === 'products' ? 'active' : '' ?>">
			<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg>
			<span><?= $e($traduire('Produits')) ?></span>
		</a>
		<a href="/orders" class="<?= $active === 'orders' ? 'active' : '' ?>">
			<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
			<span><?= $e($traduire('Commandes')) ?></span>
		</a>
		<?php if ($manager): ?>
			<a href="/categories" class="<?= $active === 'categories' ? 'active' : '' ?>">
				<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
				<span><?= $e($traduire('Catégories')) ?></span>
			</a>
			<a href="/trash" class="<?= $active === 'trash' ? 'active' : '' ?>">
				<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
				<span><?= $e($traduire('Corbeille')) ?></span>
			</a>
		<?php endif; ?>
		<a href="/clients" class="<?= $active === 'clients' ? 'active' : '' ?>">
			<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
			<span><?= $e($traduire('Clients')) ?></span>
		</a>
		<a href="/profile" class="<?= $active === 'profile' ? 'active' : '' ?>">
			<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
			<span><?= $e($traduire('Profil')) ?></span>
		</a>
		<?php if ($role === 'administrateur'): ?>
			<a href="/admin/users" class="<?= $active === 'admin_users' ? 'active' : '' ?>">
				<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15l-3 5 3-2 3 2-3-5z"/><circle cx="12" cy="8" r="5"/></svg>
				<span><?= $e($traduire('Comptes')) ?></span>
			</a>
			<a href="/admin/journal" class="<?= $active === 'admin_logs' ? 'active' : '' ?>">
				<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
				<span><?= $e($traduire('Journal')) ?></span>
			</a>
		<?php endif; ?>
		<form method="POST" action="/logout" class="inline-form">
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
			<button type="submit" class="btn btn-secondary btn-sm"><?= $e($traduire('Déconnexion')) ?></button>
		</form>
	</nav>
</header>
