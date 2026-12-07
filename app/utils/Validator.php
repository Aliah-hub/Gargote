<?php

declare(strict_types=1);

namespace app\utils;

class Validator
{
	/**
	 * Nettoie un texte reçu d'un formulaire.
	 */
	public static function clean(?string $value): string
	{
		return trim((string) $value);
	}

	/**
	 * Vérifie qu'un texte n'est pas vide et respecte une longueur minimale.
	 */
	public static function minLength(string $value, int $min): bool
	{
		return mb_strlen($value) >= $min;
	}

	/**
	 * Vérifie le format d'une adresse e-mail.
	 */
	public static function email(string $email): bool
	{
		return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
	}
}

