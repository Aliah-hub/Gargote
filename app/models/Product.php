<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Product
{
	public const LOW_STOCK_THRESHOLD = 5;

	public function __construct(private PDO $db)
	{
	}

	public function all(string $search = '', ?int $categoryId = null, bool $lowStockOnly = false): array
	{
		$sql = 'SELECT p.id, p.name, p.description, p.price_ariary, p.stock_quantity, p.is_available,
				c.name AS category_name, p.category_id
			FROM products p JOIN categories c ON c.id = p.category_id
			WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL';
		$params = [];
		if ($lowStockOnly) {
			$sql .= ' AND p.stock_quantity <= :low_stock_threshold';
			$params['low_stock_threshold'] = self::LOW_STOCK_THRESHOLD;
		}
		if ($search !== '') {
			$sql .= ' AND p.name LIKE :product_search';
			$params['product_search'] = '%' . $search . '%';
		}
		if ($categoryId !== null) {
			$sql .= ' AND p.category_id = :category_id';
			$params['category_id'] = $categoryId;
		}
		$sql .= ' ORDER BY c.sort_order, c.name, p.name';
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
	}

	public function lowStockCount(): int
	{
		$stmt = $this->db->prepare(
			'SELECT COUNT(*)
			 FROM products p
			 JOIN categories c ON c.id = p.category_id
			 WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
			 AND p.stock_quantity <= :low_stock_threshold'
		);
		$stmt->execute(['low_stock_threshold' => self::LOW_STOCK_THRESHOLD]);
		return (int) $stmt->fetchColumn();
	}

	public function find(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT p.*, c.name AS category_name
			 FROM products p JOIN categories c ON c.id = p.category_id
			 WHERE p.id = :id AND p.deleted_at IS NULL AND c.deleted_at IS NULL'
		);
		$stmt->execute(['id' => $id]);
		$product = $stmt->fetch();
		return $product !== false ? $product : null;
	}

	public function save(
		?int $id,
		int $categoryId,
		string $name,
		string $description,
		int $price,
		int $stockQuantity,
		bool $available
	): void
	{
		if ($id === null) {
			$stmt = $this->db->prepare(
				'INSERT INTO products (category_id, name, description, price_ariary, stock_quantity, is_available)
				 VALUES (:category_id, :name, :description, :price, :stock_quantity, :available)'
			);
		} else {
			$stmt = $this->db->prepare(
				'UPDATE products SET category_id = :category_id, name = :name, description = :description,
				 price_ariary = :price, stock_quantity = :stock_quantity, is_available = :available,
				 updated_at = datetime("now")
				 WHERE id = :id AND deleted_at IS NULL'
			);
			$stmt->bindValue(':id', $id, PDO::PARAM_INT);
		}
		$stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
		$stmt->bindValue(':name', $name);
		$stmt->bindValue(':description', $description === '' ? null : $description);
		$stmt->bindValue(':price', $price, PDO::PARAM_INT);
		$stmt->bindValue(':stock_quantity', $stockQuantity, PDO::PARAM_INT);
		$stmt->bindValue(':available', $available ? 1 : 0, PDO::PARAM_INT);
		$stmt->execute();
	}

	public function softDelete(int $id): void
	{
		$stmt = $this->db->prepare(
			'UPDATE products SET deleted_at = datetime("now") WHERE id = :id AND deleted_at IS NULL'
		);
		$stmt->execute(['id' => $id]);
	}

	public function trash(): array
	{
		return $this->db->query(
			'SELECT id, name, deleted_at FROM products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
		)->fetchAll();
	}

	public function restore(int $id): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE products SET deleted_at = NULL
			 WHERE id = :id AND deleted_at IS NOT NULL
			 AND EXISTS (SELECT 1 FROM categories WHERE categories.id = products.category_id AND categories.deleted_at IS NULL)'
		);
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}
}
