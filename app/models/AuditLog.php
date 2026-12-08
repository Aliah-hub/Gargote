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

	/**
	 * Enregistre une action dans le journal d'audit.
	 */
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

	/**
	 * Retourne une page du journal avec le nom de l'utilisateur (JOIN sans N+1).
	 */
	public function paginate(int $page, int $perPage, string $actionFilter = ''): array
	{
		$offset = ($page - 1) * $perPage;
		$where = '';
		$params = [];

		if ($actionFilter !== '') {
			$where = 'WHERE a.action LIKE :action';
			$params['action'] = '%' . $actionFilter . '%';
		}

		$sql = "SELECT a.id, a.action, a.entity_type, a.entity_id, a.details, a.ip_address, a.created_at,
					   u.full_name AS user_name, u.email AS user_email
				FROM audit_logs a
				LEFT JOIN users u ON u.id = a.user_id
				{$where}
				ORDER BY a.id DESC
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

	/**
	 * Compte le nombre total d'entrées du journal.
	 */
	public function countFiltered(string $actionFilter = ''): int
	{
		if ($actionFilter !== '') {
			$stmt = $this->db->prepare('SELECT COUNT(*) FROM audit_logs WHERE action LIKE :action');
			$stmt->execute(['action' => '%' . $actionFilter . '%']);
			return (int) $stmt->fetchColumn();
		}

		$stmt = $this->db->query('SELECT COUNT(*) FROM audit_logs');
		return (int) $stmt->fetchColumn();
	}
}

