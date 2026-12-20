<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

class OrderRepository
{
    public function __construct(private PDO $db) {}

    public function recent(int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT
                o.id,
                o.order_code,
                o.total_amount,
                o.created_at,
                COALESCE(SUM(oi.qty), 0) AS total_qty
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            GROUP BY o.id, o.order_code, o.total_amount, o.created_at
            ORDER BY o.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}