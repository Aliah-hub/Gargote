<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Customer
{
	private PDO $db;

	private const ALLOWED_SORTS = [
		'full_name' => 'full_name',
		'phone' => 'phone',
		'created_at' => 'created_at',
	];

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function paginate(int $page, int $perPage, string $search = '', string $sort = 'full_name', string $dir = 'ASC'): array
	{
		$sortColumn = self::ALLOWED_SORTS[$sort] ?? 'full_name';
		$sortDir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
		$offset = ($page - 1) * $perPage;

		$where = 'WHERE deleted_at IS NULL';
		$params = [];

		if ($search !== '') {
			$where .= ' AND (full_name LIKE :q1 OR phone LIKE :q2 OR email LIKE :q3)';
			$like = '%' . $search . '%';
			$params['q1'] = $like;
			$params['q2'] = $like;
			$params['q3'] = $like;
		}

		$sql = "SELECT id, full_name, phone, email, address, created_at
				FROM customers
				{$where}
				ORDER BY {$sortColumn} {$sortDir}, id DESC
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
			$where .= ' AND (full_name LIKE :q1 OR phone LIKE :q2 OR email LIKE :q3)';
			$like = '%' . $search . '%';
			$params['q1'] = $like;
			$params['q2'] = $like;
			$params['q3'] = $like;
		}

		$stmt = $this->db->prepare("SELECT COUNT(*) FROM customers {$where}");
		$stmt->execute($params);

		return (int) $stmt->fetchColumn();
	}

	public function findById(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, full_name, phone, email, address, notes, created_at, updated_at
			 FROM customers
			 WHERE id = :id AND deleted_at IS NULL
			 LIMIT 1'
		);
		$stmt->execute(['id' => $id]);
		$row = $stmt->fetch();

		return $row !== false ? $row : null;
	}

	public function getOrdersByCustomerId(int $customerId): array
	{
		$stmt = $this->db->prepare(
			'SELECT o.id, o.order_number, o.status, o.table_label, o.total_ariary, o.ordered_at,
					u.full_name AS server_name
			 FROM orders o
			 INNER JOIN users u ON u.id = o.user_id
			 WHERE o.customer_id = :customer_id AND o.deleted_at IS NULL
			 ORDER BY o.ordered_at DESC
			 LIMIT 20'
		);
		$stmt->execute(['customer_id' => $customerId]);

		return $stmt->fetchAll();
	}

	public function phoneExists(string $phone, ?int $excludeId = null): bool
	{
		if ($excludeId !== null) {
			$stmt = $this->db->prepare('SELECT 1 FROM customers WHERE phone = :phone AND id != :id LIMIT 1');
			$stmt->execute(['phone' => $phone, 'id' => $excludeId]);
		} else {
			$stmt = $this->db->prepare('SELECT 1 FROM customers WHERE phone = :phone LIMIT 1');
			$stmt->execute(['phone' => $phone]);
		}

		return $stmt->fetchColumn() !== false;
	}

	public function create(array $data): int
	{
		$stmt = $this->db->prepare(
			'INSERT INTO customers (full_name, phone, email, address, notes)
			 VALUES (:full_name, :phone, :email, :address, :notes)'
		);
		$stmt->execute([
			'full_name' => $data['full_name'],
			'phone' => $data['phone'],
			'email' => $data['email'] !== '' ? $data['email'] : null,
			'address' => $data['address'] !== '' ? $data['address'] : null,
			'notes' => $data['notes'] !== '' ? $data['notes'] : null,
		]);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE customers
			 SET full_name = :full_name,
				 phone = :phone,
				 email = :email,
				 address = :address,
				 notes = :notes,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute([
			'id' => $id,
			'full_name' => $data['full_name'],
			'phone' => $data['phone'],
			'email' => $data['email'] !== '' ? $data['email'] : null,
			'address' => $data['address'] !== '' ? $data['address'] : null,
			'notes' => $data['notes'] !== '' ? $data['notes'] : null,
		]);
	}

	public function softDelete(int $id): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE customers
			 SET deleted_at = datetime('now'),
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL"
		);

		return $stmt->execute(['id' => $id]);
	}

	/**
	 * Liste des clients dans la corbeille.
	 */
	public function trash(): array
	{
		return $this->db->query(
			'SELECT id, full_name AS name, deleted_at
			 FROM customers
			 WHERE deleted_at IS NOT NULL
			 ORDER BY deleted_at DESC'
		)->fetchAll();
	}

	/**
	 * Restaure un client depuis la corbeille.
	 */
	public function restore(int $id): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE customers
			 SET deleted_at = NULL,
				 updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NOT NULL"
		);
		$stmt->execute(['id' => $id]);

		return $stmt->rowCount() > 0;
	}
}

