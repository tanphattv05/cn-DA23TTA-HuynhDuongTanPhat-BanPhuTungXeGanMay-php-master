<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class CartProduct
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function find(int $id): ?array
    {
        $rows = $this->findMany([$id]);
        return $rows[0] ?? null;
    }

    public function findMany(array $ids): array
    {
        if (!$ids) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->connection->prepare(
            // Phase 59: a hidden product (or one of a hidden category) is treated like a missing one, so the
            // cart drops it and checkout refuses it.
            'SELECT p.id, p.name, p.price, p.image, p.stock FROM san_pham p INNER JOIN danh_muc c ON c.id = p.category_id AND c.is_hidden = 0'
            . ' WHERE p.is_hidden = 0 AND p.id IN (' . $placeholders . ') ORDER BY p.id'
        );
        $statement->bind_param(str_repeat('i', count($ids)), ...$ids);
        $statement->execute();
        return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
