<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class StorefrontOrder
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection) { $this->connection = $connection; }

    public function forCustomer(int $userId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, fullname, total, status, created_at FROM don_hang WHERE user_id = ? ORDER BY id DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function findOwned(int $id, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, fullname, phone, address, note, total, status, created_at
             FROM don_hang WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function items(int $id, int $userId): array
    {
        $stmt = $this->connection->prepare(
            // product_exists (phase 42): the row links to the product only while it is still in the shop.
            // Phase 59: a hidden product (or one of a hidden category) keeps its name but loses the link.
            'SELECT od.product_id, od.quantity, od.price, od.price * od.quantity AS line_total, p.name, p.image,
                    (p.id IS NOT NULL AND p.is_hidden = 0 AND pc.is_hidden = 0) AS product_exists
             FROM chi_tiet_don_hang od
             INNER JOIN don_hang o ON o.id = od.order_id
             LEFT JOIN san_pham p ON p.id = od.product_id
             LEFT JOIN danh_muc pc ON pc.id = p.category_id
             WHERE o.id = ? AND o.user_id = ? ORDER BY od.id ASC'
        );
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
