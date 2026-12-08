<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class OrderLine
{
	public function __construct(private PDO $db)
	{
	}

	public function forOrder(int $orderId): array
	{
		$stmt = $this->db->prepare(
			'SELECT ol.product_id, ol.quantity, ol.unit_price_ariary, ol.line_total_ariary, p.name AS product_name
			 FROM order_lines ol JOIN products p ON p.id = ol.product_id
			 WHERE ol.order_id = :order_id ORDER BY ol.id'
		);
		$stmt->execute(['order_id' => $orderId]);
		return $stmt->fetchAll();
	}
}
