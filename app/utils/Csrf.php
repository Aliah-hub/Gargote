<?php

declare(strict_types=1);

namespace app\utils;

class Csrf
{
	/**
	 * Retourne le jeton CSRF de la session (ou en crée un nouveau).
	 */
	public static function token(): string
	{
		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	/**
	 * Vérifie que le jeton reçu correspond à celui de la session.
	 */
	public static function verify(?string $submittedToken): bool
	{
		if (empty($_SESSION['csrf_token']) || empty($submittedToken)) {
			return false;
		}

		return hash_equals($_SESSION['csrf_token'], $submittedToken);
	}
}

