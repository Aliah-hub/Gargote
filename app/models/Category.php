<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Category
{
	public function __construct(private PDO $db)
	{
	}

	public function all(): array
	{
		return $this->db->query(
			'SELECT id, name, description, sort_order
			 FROM categories
			 WHERE deleted_at IS NULL
			 ORDER BY sort_order, name'
		)->fetchAll();
	}

	public function find(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT * FROM categories WHERE id = :id AND deleted_at IS NULL');
		$stmt->execute(['id' => $id]);
		$category = $stmt->fetch();
		return $category !== false ? $category : null;
	}

	public function nameExists(string $name, ?int $exceptId = null): bool
	{
		$sql = 'SELECT 1 FROM categories WHERE name = :name';
		$params = ['name' => $name];
		if ($exceptId !== null) {
			$sql .= ' AND id != :id';
			$params['id'] = $exceptId;
		}
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchColumn() !== false;
	}

	public function save(?int $id, string $name, string $description, int $sortOrder): void
	{
		if ($id === null) {
			$stmt = $this->db->prepare(
				'INSERT INTO categories (name, description, sort_order) VALUES (:name, :description, :sort_order)'
			);
		} else {
			$stmt = $this->db->prepare(
				'UPDATE categories SET name = :name, description = :description,
				 sort_order = :sort_order, updated_at = datetime("now")
				 WHERE id = :id AND deleted_at IS NULL'
			);
			$stmt->bindValue(':id', $id, PDO::PARAM_INT);
		}
		$stmt->bindValue(':name', $name);
		$stmt->bindValue(':description', $description === '' ? null : $description);
		$stmt->bindValue(':sort_order', $sortOrder, PDO::PARAM_INT);
		$stmt->execute();
	}

	public function hasActiveProducts(int $id): bool
	{
		$stmt = $this->db->prepare(
			'SELECT 1 FROM products WHERE category_id = :id AND deleted_at IS NULL LIMIT 1'
		);
		$stmt->execute(['id' => $id]);
		return $stmt->fetchColumn() !== false;
	}

	public function softDelete(int $id): void
	{
		$stmt = $this->db->prepare(
			'UPDATE categories SET deleted_at = datetime("now") WHERE id = :id AND deleted_at IS NULL'
		);
		$stmt->execute(['id' => $id]);
	}

	public function trash(): array
	{
		return $this->db->query(
			'SELECT id, name, deleted_at FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
		)->fetchAll();
	}

	public function restore(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE categories SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL');
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}
}
