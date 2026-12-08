<?php

declare(strict_types=1);

namespace app\utils;

class Flash
{

	public static function set(string $type, string $message): void
	{
		$_SESSION['flash'][$type] = $message;
	}

	public static function get(string $type): ?string
	{
		if (!isset($_SESSION['flash'][$type])) {
			return null;
		}

		$message = $_SESSION['flash'][$type];
		unset($_SESSION['flash'][$type]);
		return $message;
	}

	public static function setOld(array $data): void
	{
		$_SESSION['old'] = $data;
	}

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

