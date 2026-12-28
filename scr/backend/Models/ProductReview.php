<?php
namespace MotoParts\App\Models;
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class ProductReview
{
    public function __construct(private \mysqli $conn) {}

    private const PURCHASE = "SELECT 1 FROM don_hang o INNER JOIN chi_tiet_don_hang d ON d.order_id=o.id
        WHERE o.user_id=? AND d.product_id=? AND o.status='completed' AND d.quantity>0";

    private function rows(string $sql, string $types, array $values): array
    {
        $stmt=$this->conn->prepare($sql);
        try {
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            $result=$stmt->get_result();
            return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        } finally { $stmt->close(); }
    }

    public function purchased(int $user, int $product): bool
    {
        return (bool)$this->rows(self::PURCHASE.' LIMIT 1', 'ii', [$user,$product]);
    }

    public function exists(int $product): bool
    {
        // Phase 59: no review on a hidden product (its page is gone, same as a missing one).
        return (bool)$this->rows('SELECT p.id FROM san_pham p INNER JOIN danh_muc c ON c.id=p.category_id WHERE p.id=? AND p.is_hidden=0 AND c.is_hidden=0', 'i', [$product]);
    }

    public function summary(int $product): array
    {
        return $this->rows('SELECT COUNT(*) AS total, COALESCE(AVG(rating),0) AS average
            FROM danh_gia_san_pham WHERE product_id=?', 'i', [$product])[0];
    }

    public function page(int $product, int $offset): array
    {
        return $this->rows('SELECT r.id, r.rating, r.comment, r.created_at, r.updated_at, u.fullname
            FROM danh_gia_san_pham r INNER JOIN nguoi_dung u ON u.id=r.user_id
            WHERE r.product_id=? ORDER BY r.id DESC LIMIT 10 OFFSET ?', 'ii', [$product,$offset]);
    }

    public function own(int $user, int $product): ?array
    {
        return $this->rows('SELECT rating, comment FROM danh_gia_san_pham WHERE user_id=? AND product_id=?',
            'ii', [$user,$product])[0] ?? null;
    }

    public function save(int $user, int $product, int $rating, string $comment): void
    {
        // Recheck the purchase in the write itself; UNIQUE makes repeated saves idempotent.
        $this->rows('INSERT INTO danh_gia_san_pham (user_id,product_id,rating,comment)
            SELECT ?,?,?,? WHERE EXISTS ('.self::PURCHASE.')
            ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)',
            'iiisii', [$user,$product,$rating,$comment,$user,$product]);
    }

    public function remove(int $user, int $product): void
    {
        $this->rows('DELETE FROM danh_gia_san_pham WHERE user_id=? AND product_id=?', 'ii', [$user,$product]);
    }
}
