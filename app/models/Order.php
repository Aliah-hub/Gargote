<?php

declare(strict_types=1);

namespace app\models;

use InvalidArgumentException;
use PDO;
use Throwable;

class Order
{
	public function __construct(private PDO $db)
	{
	}

	public function all(int $userId, bool $manager, string $search = '', string $status = ''): array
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
		if ($search !== '') {
			$sql .= ' AND (o.order_number LIKE :order_search OR c.full_name LIKE :customer_search)';
			$params['order_search'] = '%' . $search . '%';
			$params['customer_search'] = '%' . $search . '%';
		}
		if ($status !== '') {
			$sql .= ' AND o.status = :status';
			$params['status'] = $status;
		}
		$sql .= ' ORDER BY o.ordered_at DESC';
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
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

	public function create(int $customerId, int $userId, string $tableLabel, string $notes, array $items): int
	{
		$this->db->beginTransaction();
		try {
			$stmt = $this->db->prepare(
				'INSERT INTO orders (order_number, customer_id, user_id, table_label, notes)
				 VALUES (:number, :customer_id, :user_id, :table_label, :notes)'
			);
			$stmt->execute([
				'number' => 'CMD-' . date('Ymd-His') . '-' . random_int(100, 999),
				'customer_id' => $customerId,
				'user_id' => $userId,
				'table_label' => $tableLabel === '' ? null : $tableLabel,
				'notes' => $notes === '' ? null : $notes,
			]);
			$orderId = (int) $this->db->lastInsertId();
			$total = $this->saveLines($orderId, $items);
			$this->setTotal($orderId, $total);
			$this->db->commit();
			return $orderId;
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $error;
		}
	}

	public function update(int $id, int $customerId, string $tableLabel, string $notes, array $items): void
	{
		$this->db->beginTransaction();
		try {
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
			'SELECT price_ariary FROM products WHERE id = :id AND is_available = 1 AND deleted_at IS NULL'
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
			$price = $productQuery->fetchColumn();
			if ($price === false) {
				throw new InvalidArgumentException('Un produit choisi n’est plus disponible.');
			}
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

	public function cancel(int $id): bool
	{
		$stmt = $this->db->prepare(
			"UPDATE orders SET status = 'annulee', updated_at = datetime('now')
			 WHERE id = :id AND deleted_at IS NULL AND status NOT IN ('annulee', 'payee')"
		);
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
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

	public function availableProducts(): array
	{
		return $this->db->query(
			'SELECT id, name, price_ariary FROM products
			 WHERE deleted_at IS NULL AND is_available = 1 ORDER BY name'
		)->fetchAll();
	}
}
