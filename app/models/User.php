<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class User
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	/**
	 * Recherche un utilisateur actif par son e-mail (inclut password_hash pour la connexion).
	 */
	public function findByEmail(string $email): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, password_hash, role, is_active
			 FROM users
			 WHERE email = :email AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['email' => $email]);
		$user = $stmt->fetch();

		return $user !== false ? $user : null;
	}

	/**
	 * Recherche un utilisateur par ID (sans jamais exposer password_hash).
	 */
	public function findById(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, role, is_active, created_at
			 FROM users
			 WHERE id = :id AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['id' => $id]);
		$user = $stmt->fetch();

		return $user !== false ? $user : null;
	}

	/**
	 * Vérifie si un e-mail est déjà utilisé.
	 */
	public function emailExists(string $email): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
		$stmt->execute(['email' => $email]);
		return $stmt->fetchColumn() !== false;
	}

	/**
	 * Crée un nouvel utilisateur avec mot de passe haché (Argon2id) et rôle par défaut 'utilisateur'.
	 */
	public function create(string $fullName, string $email, string $plainPassword): int
	{
		$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
		$hash = password_hash($plainPassword, $algo);

		$stmt = $this->db->prepare(
			'INSERT INTO users (full_name, email, password_hash, role, is_active)
			 VALUES (:full_name, :email, :password_hash, :role, 1)'
		);
		$stmt->execute([
			'full_name' => $fullName,
			'email' => $email,
			'password_hash' => $hash,
			'role' => 'utilisateur',
		]);

		return (int) $this->db->lastInsertId();
	}
}

