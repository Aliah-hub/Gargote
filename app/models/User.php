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

	public function findByEmail(string $email): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, password_hash, role, is_active, email_verified_at,
			        pending_email, email_verification_token_hash, email_verification_expires_at
			 FROM users
			 WHERE email = :email AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['email' => $email]);
		$user = $stmt->fetch();

		return $user !== false ? $user : null;
	}

	public function findById(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, role, is_active, email_verified_at,
			        pending_email, email_verification_token_hash, email_verification_expires_at, created_at
			 FROM users
			 WHERE id = :id AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['id' => $id]);
		$user = $stmt->fetch();

		return $user !== false ? $user : null;
	}

	public function emailExists(string $email): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
		$stmt->execute(['email' => $email]);
		return $stmt->fetchColumn() !== false;
	}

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

	public function storeEmailVerificationToken(int $userId, string $tokenHash, string $expiresAt, ?string $pendingEmail = null): void
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET email_verification_token_hash = :hash,
				 email_verification_expires_at = :expires_at,
				 pending_email = :pending_email,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);
		$stmt->execute([
			'id' => $userId,
			'hash' => $tokenHash,
			'expires_at' => $expiresAt,
			'pending_email' => $pendingEmail,
		]);
	}

	public function findByEmailVerificationTokenHash(string $tokenHash): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, pending_email, email_verification_expires_at, is_active
			 FROM users
			 WHERE email_verification_token_hash = :hash AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['hash' => $tokenHash]);
		$row = $stmt->fetch();

		return $row !== false ? $row : null;
	}

	public function verifyEmail(int $userId): bool
	{
		$user = $this->findById($userId);
		if ($user === null) {
			return false;
		}

		$pendingEmail = $user['pending_email'] !== null ? (string) $user['pending_email'] : null;
		$newEmail = $pendingEmail !== null ? $pendingEmail : (string) $user['email'];

		$stmt = $this->db->prepare(
			"UPDATE users
			 SET email = :email,
				 email_verified_at = datetime('now'),
				 pending_email = NULL,
				 email_verification_token_hash = NULL,
				 email_verification_expires_at = NULL,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $userId,
			'email' => $newEmail,
		]);
	}

	public function clearEmailVerificationRequest(int $userId): void
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET email_verification_token_hash = NULL,
				 email_verification_expires_at = NULL,
				 pending_email = NULL,
				 updated_at = datetime('now')
			 WHERE id = :id"
		);
		$stmt->execute(['id' => $userId]);
	}

	public function verifyPasswordById(int $id, string $plainPassword): bool
	{
		$stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1');
		$stmt->execute(['id' => $id]);
		$hash = $stmt->fetchColumn();

		if ($hash === false) {
			return false;
		}

		return password_verify($plainPassword, (string) $hash);
	}

	public function emailExistsForOther(string $email, int $excludeId): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email AND id != :id LIMIT 1');
		$stmt->execute(['email' => $email, 'id' => $excludeId]);
		return $stmt->fetchColumn() !== false;
	}

	public function updateProfile(int $id, string $fullName, string $email): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET full_name = :full_name,
				 email = :email,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'full_name' => $fullName,
			'email' => $email,
		]);
	}

	public function updateFullName(int $id, string $fullName): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET full_name = :full_name,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'full_name' => $fullName,
		]);
	}

	public function requestPendingEmail(int $id, string $pendingEmail): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET pending_email = :pending_email,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'pending_email' => $pendingEmail,
		]);
	}

	public function updatePassword(int $id, string $newPlainPassword): bool
	{
		$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
		$hash = password_hash($newPlainPassword, $algo);

		$stmt = $this->db->prepare(
			"UPDATE users
			 SET password_hash = :password_hash,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'password_hash' => $hash,
		]);
	}

	public function paginate(int $page, int $perPage, string $search = ''): array
	{
		$offset = ($page - 1) * $perPage;
		$where = 'WHERE deleted_at IS NULL';
		$params = [];

		if ($search !== '') {
			$where .= ' AND (full_name LIKE :q1 OR email LIKE :q2)';
			$like = '%' . $search . '%';
			$params['q1'] = $like;
			$params['q2'] = $like;
		}

		$sql = "SELECT id, full_name, email, role, is_active, created_at
				FROM users
				{$where}
				ORDER BY id ASC
				LIMIT :limit OFFSET :offset";

		$stmt = $this->db->prepare($sql);
		foreach ($params as $key => $val) {
			$stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
		}
		$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
		$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		$stmt->execute();

		return $stmt->fetchAll();
	}

	public function countFiltered(string $search = ''): int
	{
		$where = 'WHERE deleted_at IS NULL';
		$params = [];

		if ($search !== '') {
			$where .= ' AND (full_name LIKE :q1 OR email LIKE :q2)';
			$like = '%' . $search . '%';
			$params['q1'] = $like;
			$params['q2'] = $like;
		}

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM users {$where}");
		$stmt->execute($params);

		return (int) $stmt->fetchColumn();
	}

	public function updateRoleAndStatus(int $id, string $role, int $isActive): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET role = :role,
				 is_active = :is_active,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'role' => $role,
			'is_active' => $isActive,
		]);
	}

	public function countRecentResetRequests(string $email, string $ipAddress, string $sinceDate): int
	{
		$stmt = $this->db->prepare(
			'SELECT COUNT(*)
			 FROM password_reset_requests
			 WHERE (email = :email OR ip_address = :ip)
			   AND requested_at >= :since'
		);
		$stmt->execute([
			'email' => $email,
			'ip' => $ipAddress,
			'since' => $sinceDate,
		]);

		return (int) $stmt->fetchColumn();
	}

	public function recordResetRequest(string $email, string $ipAddress): void
	{
		$stmt = $this->db->prepare(
			'INSERT INTO password_reset_requests (email, ip_address, requested_at)
			 VALUES (:email, :ip, :requested_at)'
		);
		$stmt->execute([
			'email' => $email,
			'ip' => $ipAddress,
			'requested_at' => date('Y-m-d H:i:s'),
		]);
	}

	public function storeResetToken(int $userId, string $tokenHash, string $expiresAt): void
	{
		$stmt = $this->db->prepare(
			"UPDATE users
			 SET reset_token_hash = :hash,
				 reset_expires_at = :expires_at,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);
		$stmt->execute([
			'id' => $userId,
			'hash' => $tokenHash,
			'expires_at' => $expiresAt,
		]);
	}

	public function findByResetTokenHash(string $tokenHash): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, email, reset_expires_at, is_active
			 FROM users
			 WHERE reset_token_hash = :hash AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['hash' => $tokenHash]);
		$row = $stmt->fetch();

		return $row !== false ? $row : null;
	}

	public function completePasswordReset(int $userId, string $newPlainPassword): void
	{
		$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
		$hash = password_hash($newPlainPassword, $algo);

		$stmt = $this->db->prepare(
			"UPDATE users
			 SET password_hash = :password_hash,
				 reset_token_hash = NULL,
				 reset_expires_at = NULL,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);
		$stmt->execute([
			'id' => $userId,
			'password_hash' => $hash,
		]);
	}
}

