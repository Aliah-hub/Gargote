<?php

declare(strict_types=1);

namespace app\models;

use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

class Order
{
	public const OVERDUE_MINUTES = 30;

	private const OVERDUE_CONDITION = "o.status IN ('en_attente', 'en_preparation', 'servie')
		AND datetime(o.ordered_at) <= datetime('now', :overdue_threshold)";

	public function __construct(private PDO $db)
	{
	}

	public function all(
		int $userId,
		bool $manager,
		string $search = '',
		string $status = '',
		string $dateFrom = '',
		string $dateTo = '',
		?int $categoryId = null,
		string $sort = 'ordered_at',
		string $direction = 'DESC',
		bool $overdueOnly = false
	): array
	{
		$sql = 'SELECT o.*, c.full_name AS customer_name, u.full_name AS user_name
			FROM orders o
			JOIN customers c ON c.id = o.customer_id
			JOIN users u ON u.id = o.user_id
			WHERE o.deleted_at IS NULL';
		$params = [];
		if (!$manager) {
			$sql .= ' AND o.user_id = :user_id';
			$params['user_id'] = $userId;
		}
		if ($overdueOnly) {
			$sql .= ' AND ' . self::OVERDUE_CONDITION;
			$params['overdue_threshold'] = '-' . self::OVERDUE_MINUTES . ' minutes';
		}
		if ($search !== '') {
			$sql .= ' AND (o.order_number LIKE :order_search OR c.full_name LIKE :customer_search)';
			$params['order_search'] = '%' . $search . '%';
			$params['customer_search'] = '%' . $search . '%';
		}
		if ($status !== '') {
			$sql .= ' AND o.status = :status';
			$params['status'] = $status;
		}
		if ($dateFrom !== '') {
			$sql .= ' AND date(o.ordered_at) >= :date_from';
			$params['date_from'] = $dateFrom;
		}
		if ($dateTo !== '') {
			$sql .= ' AND date(o.ordered_at) <= :date_to';
			$params['date_to'] = $dateTo;
		}
		if ($categoryId !== null) {
			$sql .= ' AND EXISTS (
				SELECT 1 FROM order_lines ol
				JOIN products p ON p.id = ol.product_id
				WHERE ol.order_id = o.id AND p.category_id = :category_id
			)';
			$params['category_id'] = $categoryId;
		}
		$sortColumns = [
			'order_number' => 'o.order_number',
			'customer_name' => 'c.full_name',
			'status' => 'o.status',
			'total_ariary' => 'o.total_ariary',
			'ordered_at' => 'o.ordered_at',
		];
		$sortColumn = $sortColumns[$sort] ?? $sortColumns['ordered_at'];
		$sortDirection = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
		$sql .= ' ORDER BY ' . $sortColumn . ' ' . $sortDirection;
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
	}

	public function overdueCount(): int
	{
		$stmt = $this->db->prepare(
			'SELECT COUNT(*) FROM orders o
			 WHERE o.deleted_at IS NULL AND ' . self::OVERDUE_CONDITION
		);
		$stmt->execute(['overdue_threshold' => '-' . self::OVERDUE_MINUTES . ' minutes']);
		return (int) $stmt->fetchColumn();
	}

	public function find(int $id, int $userId, bool $manager): ?array
	{
		$sql = 'SELECT o.*, c.full_name AS customer_name, u.full_name AS user_name
			FROM orders o JOIN customers c ON c.id = o.customer_id
			JOIN users u ON u.id = o.user_id
			WHERE o.id = :id AND o.deleted_at IS NULL';
		$params = ['id' => $id];
		if (!$manager) {
			$sql .= ' AND o.user_id = :user_id';
			$params['user_id'] = $userId;
		}
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		$order = $stmt->fetch();
		return $order !== false ? $order : null;
	}

	public function exists(int $id): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM orders WHERE id = :id AND deleted_at IS NULL');
		$stmt->execute(['id' => $id]);
		return $stmt->fetchColumn() !== false;
	}

	public function create(
		int $customerId,
		int $userId,
		string $tableLabel,
		string $notes,
		array $items,
		string $submissionKeyHash
	): int
	{
		$this->db->beginTransaction();
		try {
			$stmt = $this->db->prepare(
				'SELECT id FROM orders WHERE submission_key_hash = :submission_key_hash AND user_id = :user_id'
			);
			$stmt->execute(['submission_key_hash' => $submissionKeyHash, 'user_id' => $userId]);
			$existingOrderId = $stmt->fetchColumn();
			if ($existingOrderId !== false) {
				$this->db->commit();
				return (int) $existingOrderId;
			}
			$stmt = $this->db->prepare(
				'INSERT INTO orders (order_number, customer_id, user_id, table_label, notes, submission_key_hash)
				 VALUES (:number, :customer_id, :user_id, :table_label, :notes, :submission_key_hash)'
			);
			$stmt->execute([
				'number' => 'CMD-' . date('Ymd-His') . '-' . random_int(100, 999),
				'customer_id' => $customerId,
				'user_id' => $userId,
				'table_label' => $tableLabel === '' ? null : $tableLabel,
				'notes' => $notes === '' ? null : $notes,
				'submission_key_hash' => $submissionKeyHash,
			]);
			$orderId = (int) $this->db->lastInsertId();
			$total = $this->saveLines($orderId, $items);
			$this->setTotal($orderId, $total);
			$this->recordStatusChange($orderId, null, 'en_attente', $userId);
			$this->db->commit();
			return $orderId;
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			if ($error instanceof PDOException && $error->getCode() === '23000') {
				$existingOrderId = $this->findBySubmissionKey($submissionKeyHash, $userId);
				if ($existingOrderId !== null) {
					return $existingOrderId;
				}
			}
			throw $error;
		}
	}

	public function findBySubmissionKey(string $submissionKeyHash, int $userId): ?int
	{
		$stmt = $this->db->prepare(
			'SELECT id FROM orders WHERE submission_key_hash = :submission_key_hash AND user_id = :user_id'
		);
		$stmt->execute(['submission_key_hash' => $submissionKeyHash, 'user_id' => $userId]);
		$orderId = $stmt->fetchColumn();
		return $orderId !== false ? (int) $orderId : null;
	}

	public function update(int $id, int $customerId, string $tableLabel, string $notes, array $items): void
	{
		$this->db->beginTransaction();
		try {
			$this->restoreLineStock($id);
			$stmt = $this->db->prepare(
				'UPDATE orders SET customer_id = :customer_id, table_label = :table_label,
				 notes = :notes, updated_at = datetime("now")
				 WHERE id = :id AND deleted_at IS NULL'
			);
			$stmt->execute([
				'customer_id' => $customerId,
				'table_label' => $tableLabel === '' ? null : $tableLabel,
				'notes' => $notes === '' ? null : $notes,
				'id' => $id,
			]);
			$stmt = $this->db->prepare('DELETE FROM order_lines WHERE order_id = :id');
			$stmt->execute(['id' => $id]);
			$total = $this->saveLines($id, $items);
			$this->setTotal($id, $total);
			$this->db->commit();
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $error;
		}
	}

	private function saveLines(int $orderId, array $items): int
	{
		$productQuery = $this->db->prepare(
			'SELECT price_ariary, stock_quantity FROM products
			 WHERE id = :id AND is_available = 1 AND deleted_at IS NULL'
		);
		$stockUpdate = $this->db->prepare(
			'UPDATE products SET stock_quantity = stock_quantity - :quantity
			 WHERE id = :id AND stock_quantity >= :available_quantity
			 AND is_available = 1 AND deleted_at IS NULL'
		);
		$lineInsert = $this->db->prepare(
			'INSERT INTO order_lines (order_id, product_id, quantity, unit_price_ariary, line_total_ariary)
			 VALUES (:order_id, :product_id, :quantity, :price, :line_total)'
		);
		$total = 0;
		$found = false;
		foreach ($items as $item) {
			if (!is_array($item)) {
				continue;
			}
			$productId = (int) ($item['product_id'] ?? 0);
			$quantity = (int) ($item['quantity'] ?? 0);
			if ($productId <= 0 || $quantity <= 0 || $quantity > 1000) {
				continue;
			}
			$productQuery->execute(['id' => $productId]);
			$product = $productQuery->fetch();
			if ($product === false) {
				throw new InvalidArgumentException('Un produit choisi n’est plus disponible.');
			}
			$stockUpdate->execute([
				'quantity' => $quantity,
				'id' => $productId,
				'available_quantity' => $quantity,
			]);
			if ($stockUpdate->rowCount() !== 1) {
				throw new InvalidArgumentException('Le stock est insuffisant pour la quantité choisie.');
			}
			$price = (int) $product['price_ariary'];
			$lineTotal = (int) $price * $quantity;
			$lineInsert->execute([
				'order_id' => $orderId,
				'product_id' => $productId,
				'quantity' => $quantity,
				'price' => $price,
				'line_total' => $lineTotal,
			]);
			$total += $lineTotal;
			$found = true;
		}
		if (!$found) {
			throw new InvalidArgumentException('Ajoutez au moins un produit avec une quantité valide.');
		}
		return $total;
	}

	private function setTotal(int $orderId, int $total): void
	{
		$stmt = $this->db->prepare(
			'UPDATE orders SET total_ariary = :total, updated_at = datetime("now") WHERE id = :id'
		);
		$stmt->execute(['total' => $total, 'id' => $orderId]);
	}

	public function cancel(int $id, int $userId): bool
	{
		$this->db->beginTransaction();
		try {
			$stmt = $this->db->prepare(
				"SELECT status FROM orders
				 WHERE id = :id AND deleted_at IS NULL AND status NOT IN ('annulee', 'payee')"
			);
			$stmt->execute(['id' => $id]);
			$currentStatus = $stmt->fetchColumn();
			if ($currentStatus === false) {
				$this->db->commit();
				return false;
			}

			$stmt = $this->db->prepare(
				"UPDATE orders SET status = 'annulee', updated_at = datetime('now')
				 WHERE id = :id AND status = :current_status AND deleted_at IS NULL"
			);
			$stmt->execute(['id' => $id, 'current_status' => $currentStatus]);
			if ($stmt->rowCount() === 0) {
				$this->db->commit();
				return false;
			}
			$this->recordStatusChange($id, (string) $currentStatus, 'annulee', $userId);
			$this->restoreLineStock($id);
			$this->db->commit();
			return true;
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $error;
		}
	}

	public function updateStatus(int $id, string $status, int $userId): bool
	{
		$allowedTransitions = [
			'en_attente' => ['en_preparation'],
			'en_preparation' => ['servie'],
			'servie' => ['payee'],
		];
		$this->db->beginTransaction();
		try {
			$stmt = $this->db->prepare(
				'SELECT status FROM orders WHERE id = :id AND deleted_at IS NULL'
			);
			$stmt->execute(['id' => $id]);
			$currentStatus = $stmt->fetchColumn();
			if (
				$currentStatus === false
				|| !in_array($status, $allowedTransitions[$currentStatus] ?? [], true)
			) {
				$this->db->commit();
				return false;
			}

			$stmt = $this->db->prepare(
				'UPDATE orders SET status = :status, updated_at = datetime("now")
				 WHERE id = :id AND status = :current_status AND deleted_at IS NULL'
			);
			$stmt->execute([
				'status' => $status,
				'id' => $id,
				'current_status' => $currentStatus,
			]);
			if ($stmt->rowCount() === 0) {
				$this->db->commit();
				return false;
			}
			$this->recordStatusChange($id, (string) $currentStatus, $status, $userId);
			$this->db->commit();
			return true;
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $error;
		}
	}

	public function statusHistory(int $orderId): array
	{
		$stmt = $this->db->prepare(
			'SELECT h.old_status, h.new_status, h.changed_at, u.full_name AS user_name
			 FROM order_status_history h
			 LEFT JOIN users u ON u.id = h.user_id
			 WHERE h.order_id = :order_id
			 ORDER BY h.changed_at ASC, h.id ASC'
		);
		$stmt->execute(['order_id' => $orderId]);
		return $stmt->fetchAll();
	}

	private function recordStatusChange(int $orderId, ?string $oldStatus, string $newStatus, int $userId): void
	{
		$stmt = $this->db->prepare(
			'INSERT INTO order_status_history (order_id, old_status, new_status, user_id)
			 VALUES (:order_id, :old_status, :new_status, :user_id)'
		);
		$stmt->execute([
			'order_id' => $orderId,
			'old_status' => $oldStatus,
			'new_status' => $newStatus,
			'user_id' => $userId,
		]);
	}

	public function softDelete(int $id): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE orders SET deleted_at = datetime("now") WHERE id = :id AND deleted_at IS NULL'
		);
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}

	public function trash(): array
	{
		return $this->db->query(
			'SELECT id, order_number AS name, deleted_at FROM orders
			 WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
		)->fetchAll();
	}

	public function restore(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE orders SET deleted_at = NULL WHERE id = :id');
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}

	public function customers(): array
	{
		return $this->db->query(
			'SELECT id, full_name FROM customers WHERE deleted_at IS NULL ORDER BY full_name'
		)->fetchAll();
	}

	public function categories(): array
	{
		return $this->db->query(
			'SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY sort_order, name'
		)->fetchAll();
	}

	public function availableProducts(?int $orderId = null): array
	{
		if ($orderId === null) {
			return $this->db->query(
				'SELECT id, name, price_ariary, stock_quantity FROM products
				 WHERE deleted_at IS NULL AND is_available = 1 AND stock_quantity > 0 ORDER BY name'
			)->fetchAll();
		}
		$stmt = $this->db->prepare(
			'SELECT p.id, p.name, p.price_ariary,
				p.stock_quantity + COALESCE(
					(SELECT SUM(ol.quantity) FROM order_lines ol
					 WHERE ol.product_id = p.id AND ol.order_id = :order_id), 0
				) AS stock_quantity
			 FROM products p
			 WHERE p.deleted_at IS NULL AND p.is_available = 1
			 AND (p.stock_quantity > 0 OR EXISTS (
				SELECT 1 FROM order_lines ol
				WHERE ol.product_id = p.id AND ol.order_id = :order_id_exists
			 ))
			 ORDER BY p.name'
		);
		$stmt->execute(['order_id' => $orderId, 'order_id_exists' => $orderId]);
		return $stmt->fetchAll();
	}

	private function restoreLineStock(int $orderId): void
	{
		$stmt = $this->db->prepare(
			'SELECT product_id, SUM(quantity) AS quantity
			 FROM order_lines WHERE order_id = :order_id GROUP BY product_id'
		);
		$stmt->execute(['order_id' => $orderId]);
		$update = $this->db->prepare(
			'UPDATE products SET stock_quantity = stock_quantity + :quantity WHERE id = :id'
		);
		foreach ($stmt->fetchAll() as $line) {
			$update->execute(['quantity' => (int) $line['quantity'], 'id' => (int) $line['product_id']]);
		}
	}
}
