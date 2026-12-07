<?php

declare(strict_types=1);

namespace app\utils;

class Flash
{
	/**
	 * Enregistre un message temporaire (success ou error) pour la prochaine page.
	 */
	public static function set(string $type, string $message): void
	{
		$_SESSION['flash'][$type] = $message;
	}

	/**
	 * Lit et supprime un message temporaire.
	 */
	public static function get(string $type): ?string
	{
		if (!isset($_SESSION['flash'][$type])) {
			return null;
		}

		$message = $_SESSION['flash'][$type];
		unset($_SESSION['flash'][$type]);
		return $message;
	}

	/**
	 * Sauvegarde les champs saisis en cas d'erreur de formulaire.
	 */
	public static function setOld(array $data): void
	{
		$_SESSION['old'] = $data;
	}

	/**
	 * Récupère une ancienne valeur saisie puis la nettoie.
	 */
	public static function old(string $key, string $default = ''): string
	{
		if (!isset($_SESSION['old'][$key])) {
			return $default;
		}

		$value = (string) $_SESSION['old'][$key];
		unset($_SESSION['old'][$key]);
		return $value;
	}

	public static function clearOld(): void
	{
		unset($_SESSION['old']);
	}
}

