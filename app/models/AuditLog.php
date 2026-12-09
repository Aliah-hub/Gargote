<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class AuditLog
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function log(
		?int $userId,
		string $action,
		string $entityType,
		?int $entityId = null,
		?string $details = null,
		?string $ipAddress = null
	): void {
		$stmt = $this->db->prepare(
			'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
			 VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip_address)'
		);
		$stmt->execute([
			'user_id' => $userId,
			'action' => $action,
			'entity_type' => $entityType,
			'entity_id' => $entityId,
			'details' => $details,
			'ip_address' => $ipAddress,
		]);
	}

	public function paginate(
		int $page,
		int $perPage,
		string $actionFilter = '',
		string $userFilter = '',
		string $dateFrom = '',
		string $dateTo = ''
	): array {
		$offset = ($page - 1) * $perPage;
		[$where, $params] = $this->buildFilters($actionFilter, $userFilter, $dateFrom, $dateTo);

		$sql = "SELECT a.id, a.action, a.entity_type, a.entity_id, a.details, a.ip_address, a.created_at,
					   u.full_name AS user_name, u.email AS user_email
				FROM audit_logs a
				LEFT JOIN users u ON u.id = a.user_id
				{$where}
				ORDER BY a.id DESC
				LIMIT :limit OFFSET :offset";

		$stmt = $this->db->prepare($sql);
		foreach ($params as $key => $val) {
			$type = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
			$stmt->bindValue(':' . $key, $val, $type);
		}
		$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
		$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		$stmt->execute();

		return $stmt->fetchAll();
	}

	public function countFiltered(
		string $actionFilter = '',
		string $userFilter = '',
		string $dateFrom = '',
		string $dateTo = ''
	): int {
		[$where, $params] = $this->buildFilters($actionFilter, $userFilter, $dateFrom, $dateTo);
		$stmt = $this->db->prepare("SELECT COUNT(*) FROM audit_logs a {$where}");
		$stmt->execute($params);

		return (int) $stmt->fetchColumn();
	}

	public function getFilterUsers(): array
	{
		$stmt = $this->db->query('SELECT id, full_name, email FROM users ORDER BY full_name ASC');
		return $stmt->fetchAll();
	}

	public function getDistinctActions(): array
	{
		$stmt = $this->db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC');
		return $stmt->fetchAll(PDO::FETCH_COLUMN);
	}

	private function buildFilters(
		string $actionFilter,
		string $userFilter,
		string $dateFrom,
		string $dateTo
	): array {
		$conditions = [];
		$params = [];

		if ($actionFilter !== '') {
			$conditions[] = 'a.action LIKE :action';
			$params['action'] = '%' . $actionFilter . '%';
		}

		if ($userFilter === 'system') {
			$conditions[] = 'a.user_id IS NULL';
		} elseif ($userFilter !== '' && ctype_digit($userFilter)) {
			$conditions[] = 'a.user_id = :user_id';
			$params['user_id'] = (int) $userFilter;
		}

		if ($dateFrom !== '') {
			$conditions[] = 'DATE(a.created_at) >= :date_from';
			$params['date_from'] = $dateFrom;
		}

		if ($dateTo !== '') {
			$conditions[] = 'DATE(a.created_at) <= :date_to';
			$params['date_to'] = $dateTo;
		}

		$where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
		return [$where, $params];
	}
}

