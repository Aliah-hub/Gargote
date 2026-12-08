<?php

declare(strict_types=1);

namespace app\utils;

class Validator
{
	public static function clean(?string $value): string
	{
		return trim((string) $value);
	}

	public static function minLength(string $value, int $min): bool
	{
		return mb_strlen($value) >= $min;
	}

	public static function email(string $email): bool
	{
		return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
	}
}

