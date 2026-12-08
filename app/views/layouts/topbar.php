<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$active = $activeMenu ?? '';
$role = $userRole ?? 'utilisateur';
?>
<header class="topbar">
	<a class="brand" href="/dashboard">Gargote</a>
	<nav class="nav-links" aria-label="Menu principal">
		<a href="/dashboard" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Accueil</a>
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

